<?php

namespace App\Domain\Webhooks;

use App\Jobs\DeliverWebhookJob;
use App\Models\Webhook;
use App\Models\WebhookDelivery;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;

class WebhookDispatcher
{
    /**
     * @param  array<string, mixed>  $data
     */
    public function emit(int $storeId, string $eventName, array $data, ?string $eventId = null): int
    {
        $id = $eventId ?: (string) Str::uuid();

        $webhooks = Webhook::query()
            ->where('store_id', $storeId)
            ->where('is_active', true)
            ->get()
            ->filter(fn (Webhook $w) => in_array($eventName, $w->events ?? [], true));

        $queued = 0;

        foreach ($webhooks as $webhook) {
            $delivery = WebhookDelivery::firstOrCreate(
                [
                    'webhook_id' => $webhook->id,
                    'event_id' => $id,
                ],
                [
                    'store_id' => $storeId,
                    'event_name' => $eventName,
                    'payload' => [
                        'id' => $id,
                        'event' => $eventName,
                        'occurred_at' => now()->toIso8601String(),
                        'data' => $data,
                    ],
                    'status' => 'pending',
                    'attempts' => 0,
                ],
            );

            if ($delivery->wasRecentlyCreated) {
                DeliverWebhookJob::dispatch($delivery->id);
                $queued++;
            }
        }

        return $queued;
    }

    public static function sign(string $rawBody, string $secret): string
    {
        return 'sha256='.hash_hmac('sha256', $rawBody, $secret);
    }

    public function deliver(WebhookDelivery $delivery): WebhookDelivery
    {
        $webhook = $delivery->webhook;
        if ($webhook === null || ! $webhook->is_active) {
            $delivery->update(['status' => 'failed', 'last_error' => 'Webhook inativo ou removido.']);

            return $delivery;
        }

        $rawBody = json_encode($delivery->payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
        $signature = self::sign($rawBody, (string) $webhook->secret);
        $attempts = $delivery->attempts + 1;

        try {
            $response = Http::timeout((int) config('pos.webhooks.timeout_seconds', 5))
                ->withHeaders([
                    'Content-Type' => 'application/json',
                    'User-Agent' => 'PointOfSale-Webhook/'.config('pos.version', '0.1.0'),
                    'X-POS-Event' => $delivery->event_name,
                    'X-POS-Delivery' => $delivery->event_id,
                    'X-POS-Signature' => $signature,
                ])
                ->withBody($rawBody, 'application/json')
                ->post($webhook->url);

            $ok = $response->successful();
            $maxAttempts = (int) config('pos.webhooks.max_attempts', 3);

            $delivery->update([
                'attempts' => $attempts,
                'http_status' => $response->status(),
                'response_body' => Str::limit($response->body(), 1000),
                'status' => $ok ? 'delivered' : ($attempts >= $maxAttempts ? 'failed' : 'pending'),
                'delivered_at' => $ok ? now() : null,
                'last_error' => $ok ? null : "HTTP {$response->status()}",
                'next_retry_at' => (! $ok && $attempts < $maxAttempts) ? now()->addSeconds(15 * (2 ** ($attempts - 1))) : null,
            ]);
        } catch (Throwable $e) {
            $maxAttempts = (int) config('pos.webhooks.max_attempts', 3);
            $delivery->update([
                'attempts' => $attempts,
                'status' => $attempts >= $maxAttempts ? 'failed' : 'pending',
                'last_error' => Str::limit($e->getMessage(), 500),
                'next_retry_at' => $attempts < $maxAttempts ? now()->addSeconds(15 * (2 ** ($attempts - 1))) : null,
            ]);
        }

        return $delivery->fresh();
    }
}

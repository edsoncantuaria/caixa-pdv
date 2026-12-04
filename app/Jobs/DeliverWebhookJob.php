<?php

namespace App\Jobs;

use App\Domain\Webhooks\WebhookDispatcher;
use App\Models\WebhookDelivery;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Carbon;

class DeliverWebhookJob implements ShouldQueue
{
    use Queueable;

    public function __construct(public readonly int $deliveryId) {}

    public function handle(WebhookDispatcher $dispatcher): void
    {
        $delivery = WebhookDelivery::with('webhook')->find($this->deliveryId);
        if ($delivery === null || $delivery->status === 'delivered') {
            return;
        }

        $result = $dispatcher->deliver($delivery);

        if ($result->status === 'pending' && $result->next_retry_at !== null) {
            self::dispatch($result->id)->delay(Carbon::parse($result->next_retry_at));
        }
    }
}

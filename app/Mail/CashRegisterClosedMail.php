<?php

namespace App\Mail;

use App\Domain\Support\Money;
use App\Models\CashRegister;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class CashRegisterClosedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public readonly CashRegister $cashRegister) {}

    public function envelope(): Envelope
    {
        $code = $this->cashRegister->code;
        $diff = Money::format((int) $this->cashRegister->difference_cents);

        return new Envelope(
            subject: "Caixa #{$code} fechado — Diferença {$diff}",
        );
    }

    public function content(): Content
    {
        return new Content(
            text: 'emails.cash-closed',
            with: [
                'register' => $this->cashRegister->loadMissing(['store', 'openedBy', 'closedBy']),
            ],
        );
    }
}

<?php

namespace App\Mail;

use App\Models\Payment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class PaymentConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Payment $payment)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: config('app.name', 'TravelNest') . ' Booking Confirmation',
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.payment-confirmation',
            with: [
                'payment' => $this->payment,
                'booking' => $this->payment->booking,
                'user' => $this->payment->user,
            ],
        );
    }

    public function build(): static
    {
        $this->payment->loadMissing(['booking', 'user']);

        $invoice = Pdf::loadView('payments.invoice', [
            'payment' => $this->payment,
            'booking' => $this->payment->booking,
            'user' => $this->payment->user,
        ]);

        return $this->attachData(
            $invoice->output(),
            "invoice-{$this->payment->transaction_id}.pdf",
            ['mime' => 'application/pdf']
        );
    }
}

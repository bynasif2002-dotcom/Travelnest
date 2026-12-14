<?php

namespace App\Jobs;

use App\Mail\PaymentConfirmationMail;
use App\Models\Payment;
use App\Services\RuntimeSettings;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class SendPaymentConfirmationJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $paymentId;

    /**
     * Create a new job instance.
     */
    public function __construct(int $paymentId)
    {
        $this->paymentId = $paymentId;
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        app(RuntimeSettings::class)->apply();

        $payment = Payment::query()
            ->with(['booking', 'user'])
            ->find($this->paymentId);

        if (!$payment || !$payment->user || !$payment->booking) {
            Log::warning('Payment confirmation job missing payment or user.', [
                'payment_id' => $this->paymentId,
            ]);
            return;
        }

        try {
            Mail::to($payment->user->email)
                ->send(new PaymentConfirmationMail($payment));
        } catch (\Throwable $exception) {
            Log::warning('Payment confirmation email failed', [
                'payment_id' => $payment->id,
                'error' => $exception->getMessage(),
            ]);
        }
    }
}

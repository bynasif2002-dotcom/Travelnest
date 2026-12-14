<?php

namespace Tests\Feature;

use App\Jobs\SendPaymentConfirmationJob;
use App\Mail\PaymentConfirmationMail;
use App\Models\Booking;
use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Mail;
use Tests\TestCase;

class PostBookingAutomationTest extends TestCase
{
    use RefreshDatabase;

    public function test_payment_confirmation_job_sends_booking_email_with_invoice(): void
    {
        Mail::fake();

        $customer = User::factory()->create();
        $booking = Booking::factory()->for($customer)->create([
            'booking_reference' => 'TN-AUTO-001',
            'package_name' => 'Automated Tour',
            'status' => 'confirmed',
        ]);
        $payment = Payment::query()->create([
            'user_id' => $customer->id,
            'booking_id' => $booking->id,
            'amount' => 450,
            'currency' => 'BDT',
            'payment_method' => 'card',
            'transaction_id' => 'TN-AUTO-PAY-001',
            'status' => 'paid',
            'paid_at' => now(),
        ]);

        (new SendPaymentConfirmationJob($payment->id))->handle();

        Mail::assertSent(PaymentConfirmationMail::class, function (PaymentConfirmationMail $mail) use ($customer, $payment) {
            $mail->assertHasSubject(config('app.name', 'TravelNest') . ' Booking Confirmation');
            $mail->assertSeeInHtml($payment->booking->booking_reference);
            $mail->assertSeeInHtml($payment->transaction_id);

            $this->assertTrue($mail->hasTo($customer->email));
            $this->assertCount(1, $mail->rawAttachments);
            $this->assertSame(
                "invoice-{$payment->transaction_id}.pdf",
                $mail->rawAttachments[0]['name']
            );
            $this->assertSame(
                'application/pdf',
                $mail->rawAttachments[0]['options']['mime']
            );

            return true;
        });
    }
}

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation</title>
</head>
<body style="font-family: Arial, sans-serif; color: #1f2937; line-height: 1.6;">
    <h1 style="font-size: 24px;">Booking confirmed</h1>
    <p>Hello {{ $user->name }},</p>
    <p>Your payment has been confirmed for <strong>{{ $booking->package_name }}</strong>.</p>
    <p>
        Booking reference: <strong>{{ $booking->booking_reference }}</strong><br>
        Payment reference: <strong>{{ $payment->transaction_id }}</strong><br>
        Travel date:
        <strong>{{ $booking->travel_date?->format('Y-m-d') ?? 'To be confirmed' }}</strong><br>
        Amount:
        <strong>{{ number_format($payment->amount, 2) }} {{ strtoupper($payment->currency) }}</strong>
    </p>
    <p>Your invoice is attached to this email.</p>
    <p>Thank you for booking with TravelNest.</p>
</body>
</html>

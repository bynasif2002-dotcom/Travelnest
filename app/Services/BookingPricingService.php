<?php

namespace App\Services;

use Carbon\CarbonInterface;

class BookingPricingService
{
    public function calculate(
        float $packagePrice,
        int $guestCount,
        int $childCount,
        ?CarbonInterface $travelDate = null
    ): array {
        $adultCount = max($guestCount - $childCount, 0);
        $childPricePercent = (float) config('travelnest.pricing.child_price_percent', 50);
        $baseAmount = ($adultCount * $packagePrice)
            + ($childCount * $packagePrice * ($childPricePercent / 100));

        $seasonalMultiplier = (float) config('travelnest.pricing.seasonal_multiplier', 1.20);
        $seasonalAdjustment = $this->isSeasonalDate($travelDate)
            ? $baseAmount * ($seasonalMultiplier - 1)
            : 0;
        $seasonalSubtotal = $baseAmount + $seasonalAdjustment;

        $groupDiscount = 0;
        $groupMinimum = (int) config('travelnest.pricing.group_min_guests', 5);
        if ($guestCount >= $groupMinimum) {
            $groupDiscountPercent = (float) config('travelnest.pricing.group_discount_percent', 10);
            $groupDiscount = $seasonalSubtotal * ($groupDiscountPercent / 100);
        }

        $discountedSubtotal = max($seasonalSubtotal - $groupDiscount, 0);
        $serviceFeePercent = (float) config('travelnest.pricing.service_fee_percent', 5);
        $taxPercent = (float) config('travelnest.pricing.tax_percent', 15);
        $serviceFee = $discountedSubtotal * ($serviceFeePercent / 100);
        $taxAmount = $discountedSubtotal * ($taxPercent / 100);

        return [
            'base_amount' => round($baseAmount, 2),
            'seasonal_adjustment' => round($seasonalAdjustment, 2),
            'group_discount' => round($groupDiscount, 2),
            'service_fee' => round($serviceFee, 2),
            'tax_amount' => round($taxAmount, 2),
            'amount' => round($discountedSubtotal + $serviceFee + $taxAmount, 2),
        ];
    }

    private function isSeasonalDate(?CarbonInterface $travelDate): bool
    {
        if (!$travelDate) {
            return false;
        }

        $month = (int) $travelDate->month;
        $startMonth = (int) config('travelnest.pricing.seasonal_start_month', 12);
        $endMonth = (int) config('travelnest.pricing.seasonal_end_month', 2);

        if ($startMonth <= $endMonth) {
            return $month >= $startMonth && $month <= $endMonth;
        }

        return $month >= $startMonth || $month <= $endMonth;
    }
}

<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label" for="code">Coupon Code</label>
        <input id="code" type="text" name="code" class="tn-form-control" maxlength="50"
            value="{{ old('code', $coupon->code) }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="type">Discount Type</label>
        <select id="type" name="type" class="tn-form-control" required>
            <option value="percent" @selected(old('type', $coupon->type ?: 'percent') === 'percent')>Percentage</option>
            <option value="fixed" @selected(old('type', $coupon->type) === 'fixed')>Fixed amount</option>
        </select>
    </div>
    <div class="col-md-3">
        <label class="form-label" for="value">Discount Value</label>
        <input id="value" type="number" name="value" class="tn-form-control" min="0.01" step="0.01"
            value="{{ old('value', $coupon->value) }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label" for="expires_at">Expiration (optional)</label>
        <input id="expires_at" type="datetime-local" name="expires_at" class="tn-form-control"
            value="{{ old('expires_at', $coupon->expires_at?->format('Y-m-d\TH:i')) }}">
    </div>
    <div class="col-md-6 d-flex align-items-end">
        <div class="form-check mb-2">
            <input type="hidden" name="active" value="0">
            <input id="active" type="checkbox" name="active" class="form-check-input" value="1"
                @checked(old('active', $coupon->exists ? $coupon->active : true))>
            <label class="form-check-label" for="active">Active</label>
        </div>
    </div>
    <div class="col-md-4">
        <label class="form-label" for="minimum_amount">Minimum Booking Amount</label>
        <input id="minimum_amount" type="number" name="minimum_amount" class="tn-form-control"
            min="0" step="0.01" value="{{ old('minimum_amount', $coupon->minimum_amount ?? 0) }}">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="usage_limit">Total Usage Limit</label>
        <input id="usage_limit" type="number" name="usage_limit" class="tn-form-control"
            min="1" value="{{ old('usage_limit', $coupon->usage_limit) }}"
            placeholder="Unlimited">
    </div>
    <div class="col-md-4">
        <label class="form-label" for="per_user_limit">Uses Per Customer</label>
        <input id="per_user_limit" type="number" name="per_user_limit" class="tn-form-control"
            min="1" value="{{ old('per_user_limit', $coupon->per_user_limit) }}"
            placeholder="Unlimited">
    </div>
    <div class="col-12">
        <label class="form-label">Eligible Packages</label>
        <div class="d-flex flex-wrap gap-3">
            @foreach ($packages as $package)
                <div class="form-check">
                    <input type="checkbox" class="form-check-input" name="package_ids[]"
                        value="{{ $package->id }}" id="package_{{ $package->id }}"
                        @checked(in_array($package->id, old('package_ids', $coupon->package_ids ?? []), true))>
                    <label class="form-check-label" for="package_{{ $package->id }}">
                        {{ $package->name }}
                    </label>
                </div>
            @endforeach
        </div>
        <small class="text-muted-tn">Leave unchecked to allow all packages.</small>
    </div>
</div>

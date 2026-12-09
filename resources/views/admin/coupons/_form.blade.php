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
</div>

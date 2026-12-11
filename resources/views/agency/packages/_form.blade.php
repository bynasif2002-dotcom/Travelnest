@csrf
<div class="row g-3">
    <div class="col-md-6">
        <label class="form-label">Package Name</label>
        <input type="text" name="name" class="tn-form-control" value="{{ old('name', $package->name ?? '') }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Category</label>
        <input type="text" name="category" class="tn-form-control" value="{{ old('category', $package->category ?? '') }}" required>
    </div>
    <div class="col-md-3">
        <label class="form-label">Price</label>
        <input type="number" name="price" class="tn-form-control" min="0" value="{{ old('price', $package->price ?? '') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Duration</label>
        <input type="text" name="duration" class="tn-form-control" value="{{ old('duration', $package->duration ?? '') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Location</label>
        <input type="text" name="location" class="tn-form-control" value="{{ old('location', $package->location ?? '') }}" required>
    </div>
    <div class="col-md-4">
        <label class="form-label">Capacity</label>
        <input type="number" name="capacity" class="tn-form-control" min="0" value="{{ old('capacity', $package->capacity ?? '') }}" required>
    </div>
    <div class="col-md-6">
        <label class="form-label">Upload Package Photo</label>
        <input type="file" name="image" class="tn-form-control" accept="image/*">
        <small class="form-text text-muted">PNG, JPG, or WebP up to 4 MB. Leave empty to keep the current photo.</small>
    </div>
    <div class="col-md-6">
        <label class="form-label">Or use an Image URL</label>
        <input type="text" name="image_url" class="tn-form-control" value="{{ old('image_url', $package->image_url ?? '') }}" placeholder="https://...">
    </div>
    @if (!empty($package?->image_url))
        @php
            $imagePath = $package->image_url;
            if ($imagePath && !\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://', '/'])) {
                $imagePath = \Illuminate\Support\Str::startsWith($imagePath, 'images/')
                    ? asset($imagePath)
                    : \Illuminate\Support\Facades\Storage::url($imagePath);
            }
        @endphp
        <div class="col-12">
            <label class="form-label">Current Package Photo</label>
            <div><img src="{{ $imagePath }}" alt="{{ $package->name }}" width="180" height="120"
                style="border-radius:12px;object-fit:cover;"></div>
        </div>
    @endif
    <div class="col-md-6">
        <label class="form-label">Gradient</label>
        <input type="text" name="gradient" class="tn-form-control" value="{{ old('gradient', $package->gradient ?? '') }}" placeholder="linear-gradient(...)" >
    </div>
    <div class="col-md-3">
        <label class="form-label">Status</label>
        <select name="status" class="tn-form-control" required>
            <option value="active" @selected(old('status', $package->status ?? 'draft') === 'active')>Active</option>
            <option value="draft" @selected(old('status', $package->status ?? 'draft') === 'draft')>Draft</option>
        </select>
    </div>
</div>

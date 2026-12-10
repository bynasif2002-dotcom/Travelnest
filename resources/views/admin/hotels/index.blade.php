{{-- Use the shared admin layout for consistent UI. --}}
@extends('layouts.admin')

{{-- Browser tab title. --}}
@section('title', 'Hotel Management')
{{-- Admin header title. --}}
@section('page-title', 'Hotel Management')

@section('content')
    {{-- Filter/search toolbar for the hotel list. --}}
    <form class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4" method="GET"
        action="{{ route('admin.hotels.index') }}">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="tn-search-input" style="width:320px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="tn-form-control" placeholder="Search hotels..."
                    value="{{ request('search') }}">
            </div>
            <select class="tn-form-control" name="status" style="width:160px;">
                <option value="">All Status</option>
                @foreach (['active' => 'Active', 'draft' => 'Draft', 'inactive' => 'Inactive'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            {{-- Submit filters as query params. --}}
            <button class="btn-outline-tn" type="submit">Filter</button>
            <a class="btn-outline-tn" href="{{ route('admin.hotels.index') }}">Reset</a>
        </div>
        <div class="d-flex gap-2">
            {{-- Link to the create hotel form. --}}
            <a class="btn-primary-tn btn-add-tn" href="{{ route('admin.hotels.create') }}"><i class="fas fa-plus me-1"></i>
                Create Hotel</a>
        </div>
    </form>

    {{-- Flash success message after create/update/delete. --}}
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <div class="tn-card-static">
        <div style="overflow-x:auto;">
            <table class="tn-table">
                <thead>
                    <tr>
                        <th>Name</th>
                        <th>Location</th>
                        <th>Price / Night</th>
                        <th>Rating</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Loop through hotel records from the controller. --}}
                    @forelse ($hotels as $hotel)
                        @php
                            $imagePath = $hotel->image_url;
                            if ($imagePath && !str_starts_with($imagePath, 'http')) {
                                $imagePath = Storage::url($imagePath);
                            }
                        @endphp
                        <tr data-hotel-name="{{ $hotel->name }}" data-city="{{ $hotel->city }}"
                            data-country="{{ $hotel->country }}" data-address="{{ $hotel->address }}"
                            data-price="{{ $hotel->price_per_night }}" data-rating="{{ $hotel->rating }}"
                            data-status="{{ $hotel->status }}" data-featured="{{ $hotel->is_featured ? 'Yes' : 'No' }}"
                            data-description="{{ $hotel->description }}" data-image="{{ $imagePath }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    {{-- Show image when available, otherwise show initials. --}}
                                    @if ($imagePath)
                                        <img src="{{ $imagePath }}" alt="{{ $hotel->name }}" width="40"
                                            height="40" style="border-radius:10px;object-fit:cover;">
                                    @else
                                        <div class="tn-avatar"
                                            style="background:rgba(45,138,122,0.1);color:var(--primary);">
                                            {{ strtoupper(substr($hotel->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <strong>{{ $hotel->name }}</strong>
                                </div>
                            </td>
                            <td>{{ $hotel->city }}, {{ $hotel->country }}</td>
                            <td>${{ number_format($hotel->price_per_night, 2) }}</td>
                            <td>{{ $hotel->rating ? number_format($hotel->rating, 1) : 'N/A' }}</td>
                            <td>
                                <span
                                    class="tn-badge {{ $hotel->status === 'active' ? 'tn-badge-success' : 'tn-badge-warning' }}">
                                    {{ ucfirst($hotel->status) }}
                                </span>
                            </td>
                            <td>{{ $hotel->created_at->format('M d, Y') }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="tn-action-btn" type="button" data-bs-toggle="dropdown"
                                        aria-label="Hotel actions"><i class="fas fa-ellipsis-v"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('admin.hotels.create') }}"><i
                                                        class="fas fa-plus me-2"></i>Create Hotel</a></li>
                                        <li><button class="dropdown-item" type="button" data-action="view-hotel"><i
                                                    class="fas fa-eye me-2"></i>Read</button></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.hotels.edit', $hotel) }}"><i
                                                        class="fas fa-edit me-2"></i>Update</a></li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.hotels.destroy', $hotel) }}"
                                                onsubmit="return confirm('Delete this hotel?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger"><i
                                                        class="fas fa-trash me-2"></i>Delete</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7">No hotels found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="hotelDetailsModal" tabindex="-1" aria-labelledby="hotelDetailsTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="hotelDetailsTitle">Hotel Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img id="hotelDetailsImage" class="img-fluid rounded mb-3" alt=""
                        style="width:100%;max-height:220px;object-fit:cover;display:none;">
                    <dl class="row mb-0">
                        <dt class="col-5">Location</dt>
                        <dd class="col-7" id="hotelDetailsLocation"></dd>
                        <dt class="col-5">Address</dt>
                        <dd class="col-7" id="hotelDetailsAddress"></dd>
                        <dt class="col-5">Price / Night</dt>
                        <dd class="col-7" id="hotelDetailsPrice"></dd>
                        <dt class="col-5">Rating</dt>
                        <dd class="col-7" id="hotelDetailsRating"></dd>
                        <dt class="col-5">Status</dt>
                        <dd class="col-7" id="hotelDetailsStatus"></dd>
                        <dt class="col-5">Featured</dt>
                        <dd class="col-7" id="hotelDetailsFeatured"></dd>
                        <dt class="col-5">Description</dt>
                        <dd class="col-7" id="hotelDetailsDescription"></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @if ($hotels->hasPages())
        <nav class="mt-4">
            <ul class="pagination">
                <li class="page-item {{ $hotels->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $hotels->previousPageUrl() ?? '#' }}">Previous</a>
                </li>
                <li class="page-item {{ $hotels->hasMorePages() ? '' : 'disabled' }}">
                    <a class="page-link" href="{{ $hotels->nextPageUrl() ?? '#' }}">Next</a>
                </li>
            </ul>
        </nav>
    @endif
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalElement = document.getElementById('hotelDetailsModal');

            document.querySelectorAll('[data-action="view-hotel"]').forEach((button) => {
                button.addEventListener('click', () => {
                    const row = button.closest('tr');
                    if (!row || !modalElement) return;

                    const setText = (selector, value) => {
                        modalElement.querySelector(selector).textContent = value || 'N/A';
                    };
                    const image = modalElement.querySelector('#hotelDetailsImage');

                    modalElement.querySelector('#hotelDetailsTitle').textContent = row.dataset.hotelName || 'Hotel Details';
                    image.src = row.dataset.image || '';
                    image.alt = row.dataset.hotelName || '';
                    image.style.display = row.dataset.image ? 'block' : 'none';
                    setText('#hotelDetailsLocation', [row.dataset.city, row.dataset.country].filter(Boolean).join(', '));
                    setText('#hotelDetailsAddress', row.dataset.address);
                    setText('#hotelDetailsPrice', row.dataset.price ? `$${Number(row.dataset.price).toFixed(2)}` : '');
                    setText('#hotelDetailsRating', row.dataset.rating ? `${Number(row.dataset.rating).toFixed(1)} / 5` : '');
                    setText('#hotelDetailsStatus', row.dataset.status);
                    setText('#hotelDetailsFeatured', row.dataset.featured);
                    setText('#hotelDetailsDescription', row.dataset.description);

                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                });
            });
        });
    </script>
@endsection

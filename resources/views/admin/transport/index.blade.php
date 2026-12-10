{{-- Use the shared admin layout for sidebar/header. --}}
@extends('layouts.admin')

{{-- Browser tab title. --}}
@section('title', 'Transport Management')
{{-- Admin header title. --}}
@section('page-title', 'Transport Management')

@section('content')
    {{-- Filter/search toolbar for transport listing. --}}
    <form class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4" method="GET"
        action="{{ route('admin.transport.index') }}">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="tn-search-input" style="width:320px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="tn-form-control" placeholder="Search transport..."
                    value="{{ request('search') }}">
            </div>
            <select class="tn-form-control" name="type" style="width:160px;">
                <option value="">All Types</option>
                @foreach (['Bus', 'Van', 'Car', 'Boat', 'Flight'] as $label)
                    <option value="{{ $label }}" @selected(request('type') === $label)>{{ $label }}</option>
                @endforeach
            </select>
            <select class="tn-form-control" name="status" style="width:160px;">
                <option value="">All Status</option>
                @foreach (['active' => 'Active', 'draft' => 'Draft', 'inactive' => 'Inactive'] as $value => $label)
                    <option value="{{ $value }}" @selected(request('status') === $value)>{{ $label }}</option>
                @endforeach
            </select>
            {{-- Submit filter criteria as query params. --}}
            <button class="btn-outline-tn" type="submit">Filter</button>
            <a class="btn-outline-tn" href="{{ route('admin.transport.index') }}">Reset</a>
        </div>
        <div class="d-flex gap-2">
            {{-- Link to the create form for new transport items. --}}
            <a class="btn-primary-tn btn-add-tn" href="{{ route('admin.transport.create') }}"><i class="fas fa-plus me-1"></i>
                Create Transport</a>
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
                        <th>Type</th>
                        <th>Provider</th>
                        <th>Price / Trip</th>
                        <th>Capacity</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    {{-- Loop through transport records passed from the controller. --}}
                    @forelse ($transports as $transport)
                        @php
                            $imagePath = $transport->image_url;
                            if ($imagePath && !str_starts_with($imagePath, 'http')) {
                                $imagePath = Storage::url($imagePath);
                            }
                        @endphp
                        <tr data-name="{{ $transport->name }}" data-type="{{ $transport->type }}"
                            data-provider="{{ $transport->provider }}" data-price="{{ $transport->price_per_trip }}"
                            data-capacity="{{ $transport->capacity }}" data-status="{{ $transport->status }}"
                            data-description="{{ $transport->description }}" data-image="{{ $imagePath }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    {{-- Show image when available, otherwise show initials. --}}
                                    @if ($imagePath)
                                        <img src="{{ $imagePath }}" alt="{{ $transport->name }}" width="40"
                                            height="40" style="border-radius:10px;object-fit:cover;">
                                    @else
                                        <div class="tn-avatar"
                                            style="background:rgba(212,160,48,0.1);color:var(--secondary);">
                                            {{ strtoupper(substr($transport->name, 0, 2)) }}
                                        </div>
                                    @endif
                                    <strong>{{ $transport->name }}</strong>
                                </div>
                            </td>
                            <td>{{ $transport->type }}</td>
                            <td>{{ $transport->provider ?? 'N/A' }}</td>
                            <td>${{ number_format($transport->price_per_trip, 2) }}</td>
                            <td>{{ $transport->capacity ?? 'N/A' }}</td>
                            <td>
                                <span
                                    class="tn-badge {{ $transport->status === 'active' ? 'tn-badge-success' : 'tn-badge-warning' }}">
                                    {{ ucfirst($transport->status) }}
                                </span>
                            </td>
                            <td>
                                <div class="dropdown">
                                    <button class="tn-action-btn" type="button" data-bs-toggle="dropdown"
                                        aria-label="Transport actions"><i
                                            class="fas fa-ellipsis-v"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item"
                                                href="{{ route('admin.transport.create') }}"><i
                                                    class="fas fa-plus me-2"></i>Create Transport</a></li>
                                        <li><button class="dropdown-item" type="button"
                                                data-action="view-transport"><i
                                                    class="fas fa-eye me-2"></i>Read</button></li>
                                        <li><a class="dropdown-item"
                                                href="{{ route('admin.transport.edit', $transport) }}"><i
                                                    class="fas fa-edit me-2"></i>Update</a></li>
                                        <li>
                                            <form method="POST"
                                                action="{{ route('admin.transport.destroy', $transport) }}"
                                                onsubmit="return confirm('Delete this transport option?');">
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
                            <td colspan="7">No transport options found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="modal fade" id="transportDetailsModal" tabindex="-1" aria-labelledby="transportDetailsTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="transportDetailsTitle">Transport Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img id="transportDetailsImage" class="img-fluid rounded mb-3" alt=""
                        style="width:100%;max-height:220px;object-fit:cover;display:none;">
                    <dl class="row mb-0">
                        <dt class="col-5">Type</dt>
                        <dd class="col-7" id="transportDetailsType"></dd>
                        <dt class="col-5">Provider</dt>
                        <dd class="col-7" id="transportDetailsProvider"></dd>
                        <dt class="col-5">Price / Trip</dt>
                        <dd class="col-7" id="transportDetailsPrice"></dd>
                        <dt class="col-5">Capacity</dt>
                        <dd class="col-7" id="transportDetailsCapacity"></dd>
                        <dt class="col-5">Status</dt>
                        <dd class="col-7" id="transportDetailsStatus"></dd>
                        <dt class="col-5">Description</dt>
                        <dd class="col-7" id="transportDetailsDescription"></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>

    @if ($transports->hasPages())
        <nav class="mt-4">
            <ul class="pagination">
                <li class="page-item {{ $transports->onFirstPage() ? 'disabled' : '' }}">
                    <a class="page-link" href="{{ $transports->previousPageUrl() ?? '#' }}">Previous</a>
                </li>
                <li class="page-item {{ $transports->hasMorePages() ? '' : 'disabled' }}">
                    <a class="page-link" href="{{ $transports->nextPageUrl() ?? '#' }}">Next</a>
                </li>
            </ul>
        </nav>
    @endif
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalElement = document.getElementById('transportDetailsModal');

            document.querySelectorAll('[data-action="view-transport"]').forEach((button) => {
                button.addEventListener('click', () => {
                    const row = button.closest('tr');
                    if (!row || !modalElement) return;

                    const setText = (selector, value) => {
                        modalElement.querySelector(selector).textContent = value || 'N/A';
                    };
                    const image = modalElement.querySelector('#transportDetailsImage');

                    modalElement.querySelector('#transportDetailsTitle').textContent = row.dataset.name || 'Transport Details';
                    image.src = row.dataset.image || '';
                    image.alt = row.dataset.name || '';
                    image.style.display = row.dataset.image ? 'block' : 'none';
                    setText('#transportDetailsType', row.dataset.type);
                    setText('#transportDetailsProvider', row.dataset.provider);
                    setText('#transportDetailsPrice', row.dataset.price ? `$${Number(row.dataset.price).toFixed(2)}` : '');
                    setText('#transportDetailsCapacity', row.dataset.capacity);
                    setText('#transportDetailsStatus', row.dataset.status);
                    setText('#transportDetailsDescription', row.dataset.description);

                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                });
            });
        });
    </script>
@endsection

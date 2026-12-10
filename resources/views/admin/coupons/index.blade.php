@extends('layouts.admin')

@section('title', 'Coupons')
@section('page-title', 'Coupons')

@section('content')
    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    <form class="d-flex flex-wrap align-items-center justify-content-between gap-3 mb-4" method="GET"
        action="{{ route('admin.coupons.index') }}">
        <div class="d-flex flex-wrap align-items-center gap-3">
            <div class="tn-search-input" style="width:320px;">
                <i class="fas fa-search"></i>
                <input type="text" name="search" class="tn-form-control" placeholder="Search coupons..."
                    value="{{ $search }}">
            </div>
            <button class="btn-outline-tn" type="submit">Search</button>
            <a class="btn-outline-tn" href="{{ route('admin.coupons.index') }}">Reset</a>
        </div>
        <a class="btn-primary-tn btn-add-tn" href="{{ route('admin.coupons.create') }}">
            <i class="fas fa-plus me-1"></i> Create Coupon
        </a>
    </form>

    <div class="tn-card-static">
        <div style="overflow-x:auto;">
            <table class="tn-table">
                <thead>
                    <tr>
                        <th>Code</th>
                        <th>Discount</th>
                        <th>Status</th>
                        <th>Expires</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($coupons as $coupon)
                        @php
                            $isActive = $coupon->active && (!$coupon->expires_at || $coupon->expires_at->isFuture());
                        @endphp
                        <tr data-code="{{ $coupon->code }}" data-type="{{ $coupon->type }}"
                            data-value="{{ $coupon->value }}"
                            data-status="{{ $isActive ? 'Active' : ($coupon->active ? 'Expired' : 'Inactive') }}"
                            data-expires="{{ $coupon->expires_at?->format('M d, Y H:i') ?? 'Never' }}">
                            <td><strong>{{ $coupon->code }}</strong></td>
                            <td>
                                @if ($coupon->type === 'percent')
                                    {{ number_format((float) $coupon->value, 2) }}%
                                @else
                                    ${{ number_format((float) $coupon->value, 2) }}
                                @endif
                            </td>
                            <td>
                                <span class="tn-badge {{ $isActive ? 'tn-badge-success' : 'tn-badge-muted' }}">
                                    {{ $isActive ? 'Active' : ($coupon->active ? 'Expired' : 'Inactive') }}
                                </span>
                            </td>
                            <td>{{ $coupon->expires_at?->format('M d, Y H:i') ?? 'Never' }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="tn-action-btn" type="button" data-bs-toggle="dropdown"
                                        aria-label="Coupon actions"><i class="fas fa-ellipsis-v"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('admin.coupons.create') }}">
                                                <i class="fas fa-plus me-2"></i>Create Coupon
                                            </a></li>
                                        <li><button class="dropdown-item" type="button" data-action="view-coupon">
                                                <i class="fas fa-eye me-2"></i>Read
                                            </button></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.coupons.edit', $coupon) }}">
                                                <i class="fas fa-edit me-2"></i>Update
                                            </a></li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.coupons.destroy', $coupon) }}"
                                                onsubmit="return confirm('Delete this coupon?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="dropdown-item text-danger" type="submit">
                                                    <i class="fas fa-trash me-2"></i>Delete
                                                </button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">No coupons found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <div class="d-flex justify-content-end mt-4">
        {{ $coupons->links('pagination::bootstrap-5') }}
    </div>

    <div class="modal fade" id="couponDetailsModal" tabindex="-1" aria-labelledby="couponDetailsTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="couponDetailsTitle">Coupon Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <dl class="row mb-0">
                        <dt class="col-5">Discount Type</dt>
                        <dd class="col-7" id="couponDetailsType"></dd>
                        <dt class="col-5">Discount Value</dt>
                        <dd class="col-7" id="couponDetailsValue"></dd>
                        <dt class="col-5">Status</dt>
                        <dd class="col-7" id="couponDetailsStatus"></dd>
                        <dt class="col-5">Expires</dt>
                        <dd class="col-7" id="couponDetailsExpires"></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalElement = document.getElementById('couponDetailsModal');

            document.querySelectorAll('[data-action="view-coupon"]').forEach((button) => {
                button.addEventListener('click', () => {
                    const row = button.closest('tr');
                    if (!row || !modalElement) return;

                    modalElement.querySelector('#couponDetailsTitle').textContent = row.dataset.code || 'Coupon Details';
                    modalElement.querySelector('#couponDetailsType').textContent =
                        row.dataset.type === 'percent' ? 'Percentage' : 'Fixed amount';
                    modalElement.querySelector('#couponDetailsValue').textContent =
                        row.dataset.type === 'percent'
                            ? `${Number(row.dataset.value || 0).toFixed(2)}%`
                            : `$${Number(row.dataset.value || 0).toFixed(2)}`;
                    modalElement.querySelector('#couponDetailsStatus').textContent = row.dataset.status || 'N/A';
                    modalElement.querySelector('#couponDetailsExpires').textContent = row.dataset.expires || 'Never';

                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                });
            });
        });
    </script>
@endsection

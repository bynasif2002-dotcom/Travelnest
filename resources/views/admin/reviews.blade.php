@extends('layouts.admin')

@section('title', 'Package Reviews')
@section('page-title', 'Package Reviews')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h3 class="mb-1">Package reviews</h3>
            <p class="text-muted-tn mb-0">Moderate ratings and comments submitted by verified customers.</p>
        </div>
        <form method="GET" action="{{ route('admin.reviews') }}" class="d-flex gap-2">
            <select name="status" class="tn-form-control">
                @foreach (['all' => 'All', 'pending' => 'Pending', 'approved' => 'Approved', 'rejected' => 'Rejected'] as $value => $label)
                    <option value="{{ $value }}" @selected($statusFilter === $value)>{{ $label }}</option>
                @endforeach
            </select>
            <button type="submit" class="btn-outline-tn">Filter</button>
        </form>
    </div>

    @if (session('success'))
        <div class="payment-alert success">{{ session('success') }}</div>
    @endif

    <div class="tn-card-static">
        <div style="overflow-x:auto;">
            <table class="tn-table">
                <thead>
                    <tr>
                        <th>Package</th>
                        <th>Customer</th>
                        <th>Rating</th>
                        <th>Comment</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($reviews as $review)
                        <tr>
                            <td>{{ $review->package?->name ?? '-' }}</td>
                            <td>
                                {{ $review->user?->name ?? '-' }}
                                @if ($review->verified_purchase)
                                    <span class="tn-badge tn-badge-success">Verified</span>
                                @endif
                            </td>
                            <td>{{ $review->rating }}/5</td>
                            <td>
                                @if ($review->title)<strong>{{ $review->title }}</strong><br>@endif
                                {{ $review->comment }}
                            </td>
                            <td>{{ ucfirst($review->status) }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.reviews.update', $review) }}"
                                    class="d-flex gap-2">
                                    @csrf
                                    @method('PUT')
                                    <select name="status" class="tn-form-control" style="width:110px;">
                                        @foreach (['pending', 'approved', 'rejected'] as $status)
                                            <option value="{{ $status }}" @selected($review->status === $status)>
                                                {{ ucfirst($status) }}
                                            </option>
                                        @endforeach
                                    </select>
                                    <button type="submit" class="btn-outline-tn">Update</button>
                                </form>
                                <form method="POST" action="{{ route('admin.reviews.destroy', $review) }}" class="mt-2">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn-outline-tn text-danger"
                                        onclick="return confirm('Delete this review?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="text-center text-muted-tn py-4">No package reviews found.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-3">{{ $reviews->links() }}</div>
@endsection

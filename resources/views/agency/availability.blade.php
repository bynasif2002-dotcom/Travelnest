@extends('layouts.agency')

@section('title', 'Package Availability')
@section('page-title', 'Package Availability')

@section('content')
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-3 mb-4">
        <div>
            <h2 class="mb-1">Date availability</h2>
            <p class="text-muted-tn mb-0">Set date-specific capacity or block travel dates.</p>
        </div>
        <a href="{{ route('agency.dashboard') }}" class="btn-outline-tn">
            <i class="fas fa-arrow-left me-1"></i>Dashboard
        </a>
    </div>

    @if (session('success'))
        <div class="alert alert-success">{{ session('success') }}</div>
    @endif

    @if ($packages->isEmpty())
        <div class="card-tn p-4 text-muted-tn">Create a package before configuring availability.</div>
    @else
        <form method="GET" action="{{ route('agency.availability') }}" class="mb-4">
            <label class="form-label">Package</label>
            <div class="d-flex gap-2">
                <select name="package" class="tn-form-control" style="max-width:360px;" onchange="this.form.submit()">
                    @foreach ($packages as $item)
                        <option value="{{ $item->id }}" @selected($package?->id === $item->id)>
                            {{ $item->name }}
                        </option>
                    @endforeach
                </select>
            </div>
        </form>

        <div class="card-tn p-4 mb-4">
            <h3 class="mb-3">Add or update a date</h3>
            <form method="POST" action="{{ route('agency.availability.store') }}" class="row g-3">
                @csrf
                <input type="hidden" name="package_id" value="{{ $package->id }}">
                <div class="col-md-4">
                    <label class="form-label">Date</label>
                    <input type="date" name="date" class="tn-form-control"
                        min="{{ today()->format('Y-m-d') }}" required>
                </div>
                <div class="col-md-3">
                    <label class="form-label">Capacity</label>
                    <input type="number" name="capacity" class="tn-form-control"
                        min="0" value="{{ $package->capacity }}" required>
                </div>
                <div class="col-md-3 d-flex align-items-end">
                    <div class="form-check mb-2">
                        <input type="hidden" name="is_blocked" value="0">
                        <input type="checkbox" name="is_blocked" value="1"
                            class="form-check-input" id="is_blocked">
                        <label class="form-check-label" for="is_blocked">Block this date</label>
                    </div>
                </div>
                <div class="col-md-2 d-flex align-items-end">
                    <button type="submit" class="btn-primary-tn btn-orange-tn mb-2">Save</button>
                </div>
            </form>
        </div>

        <div class="card-tn">
            <div class="tn-table-wrap">
                <table class="tn-table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Capacity</th>
                            <th>Booked</th>
                            <th>Available</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($availabilities as $availability)
                            <tr>
                                <td>{{ $availability->date->format('M d, Y') }}</td>
                                <td>{{ $availability->capacity }}</td>
                                <td>{{ $availability->booked }}</td>
                                <td>{{ max($availability->capacity - $availability->booked, 0) }}</td>
                                <td>
                                    @if ($availability->is_blocked)
                                        <span class="tn-badge tn-badge-danger">Blocked</span>
                                    @elseif ($availability->booked >= $availability->capacity)
                                        <span class="tn-badge tn-badge-danger">Sold out</span>
                                    @else
                                        <span class="tn-badge tn-badge-success">Available</span>
                                    @endif
                                </td>
                                <td>
                                    <form method="POST"
                                        action="{{ route('agency.availability.destroy', $availability) }}">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn-outline-tn btn-sm-tn"
                                            onclick="return confirm('Remove this availability rule?')">Remove</button>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="6" class="text-center text-muted-tn py-4">
                                    No date-specific availability rules yet.
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endsection

@extends('layouts.admin')

@section('title', 'Edit Coupon')
@section('page-title', 'Edit Coupon')

@section('content')
    @if ($errors->any())
        <div class="alert alert-danger">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ route('admin.coupons.update', $coupon) }}" class="tn-card-static p-4">
        @csrf
        @method('PUT')
        @include('admin.coupons._form')
        <div class="mt-4 d-flex gap-2">
            <button class="btn-primary-tn" type="submit">Save Coupon</button>
            <a class="btn-outline-tn" href="{{ route('admin.coupons.index') }}">Cancel</a>
        </div>
    </form>
@endsection

@extends('layouts.admin')

@section('title', 'Add Coupon')
@section('page-title', 'Add Coupon')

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

    <form method="POST" action="{{ route('admin.coupons.store') }}" class="tn-card-static p-4">
        @csrf
        @include('admin.coupons._form')
        <div class="mt-4 d-flex gap-2">
            <button class="btn-primary-tn btn-add-tn" type="submit">Create Coupon</button>
            <a class="btn-outline-tn" href="{{ route('admin.coupons.index') }}">Cancel</a>
        </div>
    </form>
@endsection

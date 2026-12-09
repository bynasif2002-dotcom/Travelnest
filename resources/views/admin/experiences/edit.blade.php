@extends('layouts.admin')

@section('title', 'Edit Experience')
@section('page-title', 'Edit Experience')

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

    <form method="POST" action="{{ route('admin.experiences.update', $experience) }}" class="tn-card-static p-4 admin-content-form"
        enctype="multipart/form-data">
        @method('PUT')
        <div class="admin-content-form-intro">
            <span class="admin-content-eyebrow">EXPERIENCE DETAILS</span>
            <p>Update the experience information and how it appears on the public site.</p>
        </div>
        @include('admin.experiences._form', ['experience' => $experience])
        <div class="admin-content-form-actions">
            <button class="btn-primary-tn btn-orange-tn" type="submit">Update</button>
            <a class="btn-outline-tn" href="{{ route('admin.experiences.index') }}">Cancel</a>
        </div>
    </form>
@endsection

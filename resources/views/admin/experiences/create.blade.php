@extends('layouts.admin')

@section('title', 'Add Experience')
@section('page-title', 'Add Experience')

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

    <form method="POST" action="{{ route('admin.experiences.store') }}" class="tn-card-static p-4 admin-content-form"
        enctype="multipart/form-data">
        <div class="admin-content-form-intro">
            <span class="admin-content-eyebrow">EXPERIENCE DETAILS</span>
            <p>Add the title, imagery, and details visitors need to discover this experience.</p>
        </div>
        @include('admin.experiences._form')
        <div class="admin-content-form-actions">
            <button class="btn-primary-tn btn-add-tn" type="submit">Create Experience</button>
            <a class="btn-outline-tn" href="{{ route('admin.experiences.index') }}">Cancel</a>
        </div>
    </form>
@endsection

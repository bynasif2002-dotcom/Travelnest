@extends('layouts.admin')

@section('title', 'Add Story')
@section('page-title', 'Add Story')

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

    <form method="POST" action="{{ route('admin.stories.store') }}" class="tn-card-static p-4 admin-content-form"
        enctype="multipart/form-data">
        <div class="admin-content-form-intro">
            <span class="admin-content-eyebrow">STORY DETAILS</span>
            <p>Prepare the story text, image, and link for your editorial library.</p>
        </div>
        @include('admin.stories._form')
        <div class="admin-content-form-actions">
            <button class="btn-primary-tn btn-add-tn" type="submit">Create Story</button>
            <a class="btn-outline-tn" href="{{ route('admin.stories.index') }}">Cancel</a>
        </div>
    </form>
@endsection

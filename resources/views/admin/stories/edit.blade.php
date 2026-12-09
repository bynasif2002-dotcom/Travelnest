@extends('layouts.admin')

@section('title', 'Edit Story')
@section('page-title', 'Edit Story')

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

    <form method="POST" action="{{ route('admin.stories.update', $story) }}" class="tn-card-static p-4 admin-content-form"
        enctype="multipart/form-data">
        @method('PUT')
        <div class="admin-content-form-intro">
            <span class="admin-content-eyebrow">STORY DETAILS</span>
            <p>Update the story content and its public presentation.</p>
        </div>
        @include('admin.stories._form', ['story' => $story])
        <div class="admin-content-form-actions">
            <button class="btn-primary-tn btn-orange-tn" type="submit">Update</button>
            <a class="btn-outline-tn" href="{{ route('admin.stories.index') }}">Cancel</a>
        </div>
    </form>
@endsection

@extends('layouts.admin')

@section('title', 'Add Page Hero')
@section('page-title', 'Add Page Hero')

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

    <form method="POST" action="{{ route('admin.page-heroes.store') }}" class="tn-card-static p-4 admin-content-form"
        enctype="multipart/form-data">
        @csrf
        <div class="admin-content-form-intro">
            <span class="admin-content-eyebrow">PAGE HERO DETAILS</span>
            <p>Configure the banner, supporting copy, and call to action for a public page.</p>
        </div>
        <div class="row g-3">
            <div class="col-md-4">
                <label class="form-label" for="slug">Page Slug</label>
                <input id="slug" type="text" name="slug" class="tn-form-control" maxlength="255"
                    value="{{ old('slug') }}" required>
            </div>
            <div class="col-md-4">
                <label class="form-label" for="badge">Badge</label>
                <input id="badge" type="text" name="badge" class="tn-form-control" maxlength="120"
                    value="{{ old('badge') }}">
            </div>
            <div class="col-md-8">
                <label class="form-label" for="title">Title</label>
                <input id="title" type="text" name="title" class="tn-form-control" maxlength="255"
                    value="{{ old('title') }}" required>
            </div>
            <div class="col-12">
                <label class="form-label" for="subtitle">Subtitle</label>
                <textarea id="subtitle" name="subtitle" class="tn-form-control" rows="3">{{ old('subtitle') }}</textarea>
            </div>
            <div class="col-md-6">
                <label class="form-label" for="background_image">Background Image Upload</label>
                <input id="background_image" type="file" name="background_image" class="tn-form-control"
                    accept="image/*">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="background_image_url">Background Image URL (optional)</label>
                <input id="background_image_url" type="text" name="background_image_url" class="tn-form-control"
                    maxlength="255" value="{{ old('background_image_url') }}" placeholder="https://...">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="cta_text">CTA Text</label>
                <input id="cta_text" type="text" name="cta_text" class="tn-form-control" maxlength="120"
                    value="{{ old('cta_text') }}">
            </div>
            <div class="col-md-6">
                <label class="form-label" for="cta_url">CTA URL</label>
                <input id="cta_url" type="text" name="cta_url" class="tn-form-control" maxlength="255"
                    value="{{ old('cta_url') }}">
            </div>
        </div>

        <div class="admin-content-form-actions">
            <button class="btn-primary-tn btn-add-tn" type="submit">Create Page Hero</button>
            <a class="btn-outline-tn" href="{{ route('admin.page-heroes.index') }}">Cancel</a>
        </div>
    </form>
@endsection

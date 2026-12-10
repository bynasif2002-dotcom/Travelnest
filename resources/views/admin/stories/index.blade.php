@extends('layouts.admin')

@section('title', 'Stories')
@section('page-title', 'Stories')

@section('content')
    <div class="admin-content-page">
        <div class="admin-content-page-header">
            <div>
                <span class="admin-content-eyebrow">EDITORIAL</span>
                <p class="admin-content-description">Keep travel inspiration and destination stories fresh.</p>
            </div>
            <span class="admin-content-count">{{ $stories->total() }} {{ \Illuminate\Support\Str::plural('story', $stories->total()) }}</span>
        </div>

        <form class="admin-content-toolbar" method="GET" action="{{ route('admin.stories.index') }}">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="tn-search-input admin-content-search">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="tn-form-control" placeholder="Search stories..."
                        value="{{ $search }}">
                </div>
                <button class="btn-outline-tn" type="submit">Filter</button>
                <a class="btn-outline-tn" href="{{ route('admin.stories.index') }}">Reset</a>
            </div>
            <a class="btn-primary-tn btn-add-tn" href="{{ route('admin.stories.create') }}"><i class="fas fa-plus me-1"></i>
                Create Story</a>
        </form>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="tn-card-static admin-content-table-card">
            <div class="admin-content-table-header">
                <div>
                    <h2>Story library</h2>
                    <p>Manage article details, images, and publishing status.</p>
                </div>
                <i class="fas fa-book-open" aria-hidden="true"></i>
            </div>
            <div class="admin-content-table-scroll">
                <table class="tn-table">
                <thead>
                    <tr>
                        <th>Story</th>
                        <th>Status</th>
                        <th>Sort</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($stories as $story)
                        @php
                            $imagePath = $story->image_url;
                            if ($imagePath && !str_starts_with($imagePath, 'http')) {
                                $imagePath = Storage::url($imagePath);
                            }
                        @endphp
                        <tr data-title="{{ $story->title }}" data-category="{{ $story->category }}"
                            data-read-time="{{ $story->read_time }}" data-excerpt="{{ $story->excerpt }}"
                            data-link-url="{{ $story->link_url }}"
                            data-status="{{ $story->is_active ? 'Active' : 'Inactive' }}"
                            data-sort-order="{{ $story->sort_order }}" data-image="{{ $imagePath }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($imagePath)
                                        <img class="admin-content-thumbnail" src="{{ $imagePath }}"
                                            alt="{{ $story->title }}">
                                    @else
                                        <div class="tn-avatar admin-content-placeholder">
                                            {{ strtoupper(substr($story->title, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <strong>{{ $story->title }}</strong>
                                        <div class="text-muted-tn" style="font-size:0.85rem;">
                                            {{ $story->category ?: 'Uncategorized' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span class="tn-badge {{ $story->is_active ? 'tn-badge-success' : 'tn-badge-muted' }}">
                                    {{ $story->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>{{ $story->sort_order }}</td>
                            <td>{{ $story->updated_at->format('M d, Y') }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="tn-action-btn" data-bs-toggle="dropdown"><i
                                            class="fas fa-ellipsis-v"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('admin.stories.create') }}"><i
                                                    class="fas fa-plus me-2"></i>Create Story</a></li>
                                        <li><button class="dropdown-item" type="button" data-action="view-story"><i
                                                    class="fas fa-eye me-2"></i>Read</button></li>
                                        <li><a class="dropdown-item" href="{{ route('admin.stories.edit', $story) }}"><i
                                                    class="fas fa-edit me-2"></i>Update</a></li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.stories.destroy', $story) }}"
                                                onsubmit="return confirm('Delete this story?');">
                                                @csrf
                                                @method('DELETE')
                                                <button type="submit" class="dropdown-item text-danger"><i
                                                        class="fas fa-trash me-2"></i>Delete</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5">No stories found.</td>
                        </tr>
                    @endforelse
                </tbody>
                </table>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-3">
            {{ $stories->links('pagination::bootstrap-5') }}
        </div>

    <div class="modal fade" id="storyDetailsModal" tabindex="-1" aria-labelledby="storyDetailsTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="storyDetailsTitle">Story Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img id="storyDetailsImage" class="img-fluid rounded mb-3" alt=""
                        style="width:100%;max-height:220px;object-fit:cover;display:none;">
                    <dl class="row mb-0">
                        <dt class="col-5">Category</dt>
                        <dd class="col-7" id="storyDetailsCategory"></dd>
                        <dt class="col-5">Read Time</dt>
                        <dd class="col-7" id="storyDetailsReadTime"></dd>
                        <dt class="col-5">Status</dt>
                        <dd class="col-7" id="storyDetailsStatus"></dd>
                        <dt class="col-5">Sort Order</dt>
                        <dd class="col-7" id="storyDetailsSortOrder"></dd>
                        <dt class="col-5">Link</dt>
                        <dd class="col-7 text-break" id="storyDetailsLink"></dd>
                        <dt class="col-5">Excerpt</dt>
                        <dd class="col-7" id="storyDetailsExcerpt"></dd>
                    </dl>
                </div>
            </div>
        </div>
    </div>
    </div>
@endsection

@section('scripts')
    <script>
        document.addEventListener('DOMContentLoaded', () => {
            const modalElement = document.getElementById('storyDetailsModal');

            document.querySelectorAll('[data-action="view-story"]').forEach((button) => {
                button.addEventListener('click', () => {
                    const row = button.closest('tr');
                    if (!row || !modalElement) return;

                    const setText = (selector, value) => {
                        modalElement.querySelector(selector).textContent = value || 'N/A';
                    };
                    const image = modalElement.querySelector('#storyDetailsImage');

                    modalElement.querySelector('#storyDetailsTitle').textContent = row.dataset.title || 'Story Details';
                    image.src = row.dataset.image || '';
                    image.alt = row.dataset.title || '';
                    image.style.display = row.dataset.image ? 'block' : 'none';
                    setText('#storyDetailsCategory', row.dataset.category);
                    setText('#storyDetailsReadTime', row.dataset.readTime);
                    setText('#storyDetailsStatus', row.dataset.status);
                    setText('#storyDetailsSortOrder', row.dataset.sortOrder);
                    setText('#storyDetailsLink', row.dataset.linkUrl);
                    setText('#storyDetailsExcerpt', row.dataset.excerpt);

                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                });
            });
        });
    </script>
@endsection

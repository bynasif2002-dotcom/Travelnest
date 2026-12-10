@extends('layouts.admin')

@section('title', 'Experiences')
@section('page-title', 'Experiences')

@section('content')
    <div class="admin-content-page">
        <div class="admin-content-page-header">
            <div>
                <span class="admin-content-eyebrow">CONTENT LIBRARY</span>
                <p class="admin-content-description">Curate the experiences visitors can discover on your site.</p>
            </div>
            <span class="admin-content-count">{{ $experiences->total() }} {{ \Illuminate\Support\Str::plural('experience', $experiences->total()) }}</span>
        </div>

        <form class="admin-content-toolbar" method="GET" action="{{ route('admin.experiences.index') }}">
            <div class="d-flex flex-wrap align-items-center gap-2">
                <div class="tn-search-input admin-content-search">
                    <i class="fas fa-search"></i>
                    <input type="text" name="search" class="tn-form-control" placeholder="Search experiences..."
                        value="{{ $search }}">
                </div>
                <button class="btn-outline-tn" type="submit">Filter</button>
                <a class="btn-outline-tn" href="{{ route('admin.experiences.index') }}">Reset</a>
            </div>
            <a class="btn-primary-tn btn-add-tn" href="{{ route('admin.experiences.create') }}">
                <i class="fas fa-plus me-1"></i> Create Experience
            </a>
        </form>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="tn-card-static admin-content-table-card">
            <div class="admin-content-table-header">
                <div>
                    <h2>Experience library</h2>
                    <p>Manage titles, images, and publishing status.</p>
                </div>
                <i class="fas fa-compass" aria-hidden="true"></i>
            </div>
            <div class="admin-content-table-scroll">
                <table class="tn-table">
                <thead>
                    <tr>
                        <th>Experience</th>
                        <th>Status</th>
                        <th>Sort</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($experiences as $experience)
                        @php
                            $imagePath = $experience->image_url;
                            if ($imagePath && !str_starts_with($imagePath, 'http')) {
                                $imagePath = Storage::url($imagePath);
                            }
                        @endphp
                        <tr data-title="{{ $experience->title }}" data-icon="{{ $experience->icon }}"
                            data-description="{{ $experience->description }}"
                            data-status="{{ $experience->is_active ? 'Active' : 'Inactive' }}"
                            data-sort-order="{{ $experience->sort_order }}" data-image="{{ $imagePath }}">
                            <td>
                                <div class="d-flex align-items-center gap-2">
                                    @if ($imagePath)
                                        <img class="admin-content-thumbnail" src="{{ $imagePath }}"
                                            alt="{{ $experience->title }}">
                                    @else
                                        <div class="tn-avatar admin-content-placeholder">
                                            {{ strtoupper(substr($experience->title, 0, 2)) }}
                                        </div>
                                    @endif
                                    <div>
                                        <strong>{{ $experience->title }}</strong>
                                        <div class="text-muted-tn" style="font-size:0.85rem;">
                                            {{ $experience->icon ?: 'No icon' }}
                                        </div>
                                    </div>
                                </div>
                            </td>
                            <td>
                                <span
                                    class="tn-badge {{ $experience->is_active ? 'tn-badge-success' : 'tn-badge-muted' }}">
                                    {{ $experience->is_active ? 'Active' : 'Inactive' }}
                                </span>
                            </td>
                            <td>{{ $experience->sort_order }}</td>
                            <td>{{ $experience->updated_at->format('M d, Y') }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="tn-action-btn" data-bs-toggle="dropdown"><i
                                            class="fas fa-ellipsis-v"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item"
                                                href="{{ route('admin.experiences.create') }}"><i
                                                    class="fas fa-plus me-2"></i>Create Experience</a></li>
                                        <li><button class="dropdown-item" type="button"
                                                data-action="view-experience"><i
                                                    class="fas fa-eye me-2"></i>Read</button></li>
                                        <li><a class="dropdown-item"
                                                href="{{ route('admin.experiences.edit', $experience) }}"><i
                                                    class="fas fa-edit me-2"></i>Update</a></li>
                                        <li>
                                            <form method="POST" action="{{ route('admin.experiences.destroy', $experience) }}"
                                                onsubmit="return confirm('Delete this experience?');">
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
                            <td colspan="5">No experiences found.</td>
                        </tr>
                    @endforelse
                </tbody>
                </table>
            </div>
        </div>

        <div class="d-flex justify-content-end mt-3">
            {{ $experiences->links('pagination::bootstrap-5') }}
        </div>

    <div class="modal fade" id="experienceDetailsModal" tabindex="-1" aria-labelledby="experienceDetailsTitle"
        aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered">
            <div class="modal-content">
                <div class="modal-header">
                    <h5 class="modal-title" id="experienceDetailsTitle">Experience Details</h5>
                    <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                </div>
                <div class="modal-body">
                    <img id="experienceDetailsImage" class="img-fluid rounded mb-3" alt=""
                        style="width:100%;max-height:220px;object-fit:cover;display:none;">
                    <dl class="row mb-0">
                        <dt class="col-5">Icon</dt>
                        <dd class="col-7" id="experienceDetailsIcon"></dd>
                        <dt class="col-5">Status</dt>
                        <dd class="col-7" id="experienceDetailsStatus"></dd>
                        <dt class="col-5">Sort Order</dt>
                        <dd class="col-7" id="experienceDetailsSortOrder"></dd>
                        <dt class="col-5">Description</dt>
                        <dd class="col-7" id="experienceDetailsDescription"></dd>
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
            const modalElement = document.getElementById('experienceDetailsModal');

            document.querySelectorAll('[data-action="view-experience"]').forEach((button) => {
                button.addEventListener('click', () => {
                    const row = button.closest('tr');
                    if (!row || !modalElement) return;

                    const setText = (selector, value) => {
                        modalElement.querySelector(selector).textContent = value || 'N/A';
                    };
                    const image = modalElement.querySelector('#experienceDetailsImage');

                    modalElement.querySelector('#experienceDetailsTitle').textContent = row.dataset.title || 'Experience Details';
                    image.src = row.dataset.image || '';
                    image.alt = row.dataset.title || '';
                    image.style.display = row.dataset.image ? 'block' : 'none';
                    setText('#experienceDetailsIcon', row.dataset.icon);
                    setText('#experienceDetailsStatus', row.dataset.status);
                    setText('#experienceDetailsSortOrder', row.dataset.sortOrder);
                    setText('#experienceDetailsDescription', row.dataset.description);

                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                });
            });
        });
    </script>
@endsection

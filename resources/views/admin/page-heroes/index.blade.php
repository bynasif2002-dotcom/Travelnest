@extends('layouts.admin')

@section('title', 'Page Heroes')
@section('page-title', 'Page Heroes')

@section('content')
    <div class="admin-content-page">
        <div class="admin-content-page-header">
            <div>
                <span class="admin-content-eyebrow">SITE PRESENTATION</span>
                <p class="admin-content-description">Manage hero banners and calls to action across public pages.</p>
            </div>
            <span class="admin-content-count">{{ $pageHeroes->count() }} {{ \Illuminate\Support\Str::plural('page', $pageHeroes->count()) }}</span>
        </div>

        @if (session('success'))
            <div class="alert alert-success">{{ session('success') }}</div>
        @endif

        <div class="d-flex justify-content-end">
            <a class="btn-primary-tn btn-add-tn" href="{{ route('admin.page-heroes.create') }}">
                <i class="fas fa-plus me-1"></i> Create Page Hero
            </a>
        </div>

        <div class="tn-card-static admin-content-table-card">
            <div class="admin-content-table-header">
                <div>
                    <h2>Page hero library</h2>
                    <p>Review and update the imagery and messaging shown on key pages.</p>
                </div>
                <i class="fas fa-image" aria-hidden="true"></i>
            </div>
            <div class="admin-content-table-scroll">
                <table class="tn-table">
                <thead>
                    <tr>
                        <th>Page</th>
                        <th>Title</th>
                        <th>Updated</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($pageHeroes as $pageHero)
                        @php
                            $imagePath = $pageHero->background_image_url;
                            if ($imagePath && !\Illuminate\Support\Str::startsWith($imagePath, ['http://', 'https://', '/'])) {
                                $imagePath = \Illuminate\Support\Str::startsWith($imagePath, 'images/')
                                    ? asset($imagePath)
                                    : Storage::url($imagePath);
                            }
                        @endphp
                        <tr data-slug="{{ $pageHero->slug }}" data-badge="{{ $pageHero->badge }}"
                            data-title="{{ $pageHero->title }}" data-subtitle="{{ $pageHero->subtitle }}"
                            data-image="{{ $imagePath }}" data-cta-text="{{ $pageHero->cta_text }}"
                            data-cta-url="{{ $pageHero->cta_url }}">
                            <td><span class="admin-content-slug">{{ ucfirst(str_replace('-', ' ', $pageHero->slug)) }}</span></td>
                            <td>
                                <div class="admin-content-record">
                                    @if ($imagePath)
                                        <img class="admin-content-thumbnail" src="{{ $imagePath }}"
                                            alt="{{ $pageHero->title }}">
                                    @else
                                        <span class="admin-content-thumbnail-placeholder"><i class="fas fa-image"></i></span>
                                    @endif
                                    <div>
                                        <strong>{{ $pageHero->title }}</strong>
                                        <span>{{ $pageHero->subtitle ?: 'No subtitle added' }}</span>
                                    </div>
                                </div>
                            </td>
                            <td>{{ $pageHero->updated_at?->format('M d, Y') }}</td>
                            <td>
                                <div class="dropdown">
                                    <button class="tn-action-btn" type="button" data-bs-toggle="dropdown"
                                        aria-label="Page hero actions"><i class="fas fa-ellipsis-v"></i></button>
                                    <ul class="dropdown-menu dropdown-menu-end">
                                        <li><a class="dropdown-item" href="{{ route('admin.page-heroes.create') }}">
                                                <i class="fas fa-plus me-2"></i>Create Page Hero
                                            </a></li>
                                        <li><button class="dropdown-item" type="button" data-action="view-page-hero">
                                                <i class="fas fa-eye me-2"></i>Read
                                            </button></li>
                                        <li><a class="dropdown-item"
                                                href="{{ route('admin.page-heroes.edit', $pageHero) }}"><i
                                                    class="fas fa-edit me-2"></i>Update</a></li>
                                        <li>
                                            <form method="POST"
                                                action="{{ route('admin.page-heroes.destroy', $pageHero) }}"
                                                onsubmit="return confirm('Delete this page hero?');">
                                                @csrf
                                                @method('DELETE')
                                                <button class="dropdown-item text-danger" type="submit"><i
                                                        class="fas fa-trash me-2"></i>Delete</button>
                                            </form>
                                        </li>
                                    </ul>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4">No page heroes found.</td>
                        </tr>
                    @endforelse
                </tbody>
                </table>
            </div>
        </div>

        <div class="modal fade" id="pageHeroDetailsModal" tabindex="-1" aria-labelledby="pageHeroDetailsTitle"
            aria-hidden="true">
            <div class="modal-dialog modal-dialog-centered">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="pageHeroDetailsTitle">Page Hero Details</h5>
                        <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                    </div>
                    <div class="modal-body">
                        <img id="pageHeroDetailsImage" class="img-fluid rounded mb-3" alt=""
                            style="width:100%;max-height:220px;object-fit:cover;display:none;">
                        <dl class="row mb-0">
                            <dt class="col-5">Page</dt>
                            <dd class="col-7" id="pageHeroDetailsSlug"></dd>
                            <dt class="col-5">Badge</dt>
                            <dd class="col-7" id="pageHeroDetailsBadge"></dd>
                            <dt class="col-5">Subtitle</dt>
                            <dd class="col-7" id="pageHeroDetailsSubtitle"></dd>
                            <dt class="col-5">CTA</dt>
                            <dd class="col-7" id="pageHeroDetailsCta"></dd>
                            <dt class="col-5">CTA URL</dt>
                            <dd class="col-7 text-break" id="pageHeroDetailsCtaUrl"></dd>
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
            const modalElement = document.getElementById('pageHeroDetailsModal');

            document.querySelectorAll('[data-action="view-page-hero"]').forEach((button) => {
                button.addEventListener('click', () => {
                    const row = button.closest('tr');
                    if (!row || !modalElement) return;

                    const setText = (selector, value) => {
                        modalElement.querySelector(selector).textContent = value || 'N/A';
                    };
                    const image = modalElement.querySelector('#pageHeroDetailsImage');

                    modalElement.querySelector('#pageHeroDetailsTitle').textContent = row.dataset.title || 'Page Hero Details';
                    image.src = row.dataset.image || '';
                    image.alt = row.dataset.title || '';
                    image.style.display = row.dataset.image ? 'block' : 'none';
                    setText('#pageHeroDetailsSlug', row.dataset.slug);
                    setText('#pageHeroDetailsBadge', row.dataset.badge);
                    setText('#pageHeroDetailsSubtitle', row.dataset.subtitle);
                    setText('#pageHeroDetailsCta', row.dataset.ctaText);
                    setText('#pageHeroDetailsCtaUrl', row.dataset.ctaUrl);

                    bootstrap.Modal.getOrCreateInstance(modalElement).show();
                });
            });
        });
    </script>
@endsection

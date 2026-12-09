<?php

namespace App\Http\Controllers;

use App\Http\Requests\UpdatePageHeroRequest;
use App\Models\PageHero;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class AdminPageHeroController extends Controller
{
    public function index()
    {
        $pageHeroes = PageHero::query()->orderBy('slug')->get();

        return view('admin.page-heroes.index', compact('pageHeroes'));
    }

    public function create()
    {
        return view('admin.page-heroes.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'slug' => ['required', 'string', 'max:255', 'alpha_dash', 'unique:page_heroes,slug'],
            'badge' => ['nullable', 'string', 'max:120'],
            'title' => ['required', 'string', 'max:255'],
            'subtitle' => ['nullable', 'string'],
            'background_image' => ['nullable', 'image', 'max:4096'],
            'background_image_url' => ['nullable', 'string', 'max:255'],
            'cta_text' => ['nullable', 'string', 'max:120'],
            'cta_url' => ['nullable', 'string', 'max:255'],
        ]);
        $data['background_image_url'] = $this->resolveImageUrl(
            $request,
            $data['background_image_url'] ?? null
        );
        unset($data['background_image']);

        PageHero::query()->create($data);

        return redirect()
            ->route('admin.page-heroes.index')
            ->with('success', 'Page hero created successfully.');
    }

    public function edit(PageHero $pageHero)
    {
        return view('admin.page-heroes.edit', compact('pageHero'));
    }

    public function update(UpdatePageHeroRequest $request, PageHero $pageHero)
    {
        $data = $request->validated();
        $data['background_image_url'] = $this->resolveImageUrl(
            $request,
            $data['background_image_url'] ?? null,
            $pageHero->background_image_url
        );

        $pageHero->update($data);

        return redirect()
            ->route('admin.page-heroes.index')
            ->with('success', 'Page hero updated successfully.');
    }

    public function destroy(PageHero $pageHero)
    {
        $this->deleteImageIfLocal($pageHero->background_image_url);
        $pageHero->delete();

        return redirect()
            ->route('admin.page-heroes.index')
            ->with('success', 'Page hero deleted successfully.');
    }

    private function resolveImageUrl(Request $request, ?string $imageUrl, ?string $existing = null): ?string
    {
        if ($request->hasFile('background_image')) {
            $this->deleteImageIfLocal($existing);
            return $request->file('background_image')->store('page-heroes', 'public');
        }

        if ($imageUrl !== null && $imageUrl !== '') {
            return $imageUrl;
        }

        return $existing;
    }

    private function deleteImageIfLocal(?string $path): void
    {
        if (!$path) {
            return;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}

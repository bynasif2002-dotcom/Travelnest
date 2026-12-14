<?php

namespace App\Http\Controllers;

use App\Models\Agency;
use App\Models\Package;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class AdminPackageController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'search' => ['nullable', 'string', 'max:255'],
            'category' => ['nullable', 'in:all,beach,mountain,city,adventure'],
        ]);
        $search = trim($data['search'] ?? '');
        $category = $data['category'] ?? '';

        $packages = Package::with('agency')
            ->when($search, function ($query) use ($search) {
                $query->where(function ($sub) use ($search) {
                    $sub->where('name', 'like', "%{$search}%")
                        ->orWhere('location', 'like', "%{$search}%");
                });
            })
            ->when($category && $category !== 'all', function ($query) use ($category) {
                $query->where('category', $category);
            })
            ->orderBy('created_at', 'desc')
            ->paginate(9)
            ->withQueryString();

        $agencies = Agency::orderBy('name')->get();

        return view('admin.packages', [
            'packages' => $packages,
            'agencies' => $agencies,
            'search' => $search,
            'categoryFilter' => $category ?: 'all',
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'agency_id' => ['required', 'exists:agencies,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50', 'in:beach,mountain,city,adventure'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'string', 'max:50'],
            'location' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:active,draft,sold-out'],
            'is_featured' => ['nullable', 'boolean'],
            'featured_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'gradient' => ['nullable', 'string', 'max:255'],
        ]);
        unset($data['image']);

        $data['is_featured'] = $request->boolean('is_featured');
        if (($data['featured_order'] ?? null) === '') {
            $data['featured_order'] = null;
        }
        $imagePath = $this->storeImage($request);
        if ($imagePath) {
            $data['image_url'] = $imagePath;
        }
        $data['booked'] = 0;
        Package::create($data);

        return redirect()->route('admin.packages')->with('success', 'Package created.');
    }

    public function update(Request $request, Package $package)
    {
        $data = $request->validate([
            'agency_id' => ['required', 'exists:agencies,id'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:50', 'in:beach,mountain,city,adventure'],
            'price' => ['required', 'numeric', 'min:0'],
            'duration' => ['required', 'string', 'max:50'],
            'location' => ['required', 'string', 'max:255'],
            'capacity' => ['required', 'integer', 'min:0'],
            'status' => ['required', 'in:active,draft,sold-out'],
            'is_featured' => ['nullable', 'boolean'],
            'featured_order' => ['nullable', 'integer', 'min:0'],
            'image' => ['nullable', 'image', 'max:4096'],
            'image_url' => ['nullable', 'string', 'max:255'],
            'gradient' => ['nullable', 'string', 'max:255'],
        ]);
        unset($data['image']);

        $data['is_featured'] = $request->boolean('is_featured');
        if (($data['featured_order'] ?? null) === '') {
            $data['featured_order'] = null;
        }
        $imagePath = $this->storeImage($request);
        if ($imagePath) {
            $this->deleteImageIfLocal($package->image_url);
            $data['image_url'] = $imagePath;
        }
        DB::transaction(function () use ($package, $data) {
            $lockedPackage = Package::query()
                ->lockForUpdate()
                ->findOrFail($package->id);

            if ($data['capacity'] < $lockedPackage->booked) {
                throw ValidationException::withMessages([
                    'capacity' => 'Capacity cannot be lower than the number of reserved bookings.',
                ]);
            }

            $lockedPackage->update($data);
        });

        return redirect()->route('admin.packages')->with('success', 'Package updated.');
    }

    public function destroy(Package $package)
    {
        $this->deleteImageIfLocal($package->image_url);
        $package->delete();

        return redirect()->route('admin.packages')->with('success', 'Package deleted.');
    }

    private function storeImage(Request $request): ?string
    {
        if (!$request->hasFile('image')) {
            return null;
        }

        return $request->file('image')->store('packages', 'public');
    }

    private function deleteImageIfLocal(?string $path): void
    {
        if (!$path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        Storage::disk('public')->delete($path);
    }
}

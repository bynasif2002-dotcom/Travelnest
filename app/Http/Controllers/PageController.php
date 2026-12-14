<?php

namespace App\Http\Controllers;

use App\Models\Experience;
use App\Models\HomeContent;
use App\Models\Hotel;
use App\Models\Package;
use App\Models\PackageReview;
use App\Models\PageHero;
use App\Models\Story;
use Illuminate\Http\Request;

class PageController extends Controller
{
    public function home()
    {
        $homeContent = HomeContent::query()->first();

        $featuredHotels = Hotel::query()
            ->where('status', 'active')
            ->where('is_featured', true)
            ->orderByRaw('featured_order is null, featured_order asc')
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        if ($featuredHotels->isEmpty()) {
            $featuredHotels = Hotel::query()
                ->where('status', 'active')
                ->orderByDesc('created_at')
                ->take(3)
                ->get();
        }

        $featuredPackages = Package::with('agency')
            ->where('status', '!=', 'draft')
            ->where('is_featured', true)
            ->orderByRaw('featured_order is null, featured_order asc')
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        if ($featuredPackages->isEmpty()) {
            $featuredPackages = Package::with('agency')
                ->where('status', '!=', 'draft')
                ->orderByDesc('created_at')
                ->take(3)
                ->get();
        }

        $experiences = Experience::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        $stories = Story::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->take(3)
            ->get();

        return view('home', compact('homeContent', 'featuredHotels', 'featuredPackages', 'experiences', 'stories'));
    }

    public function destinations()
    {
        $hotels = Hotel::where('status', 'active')
            ->orderByDesc('created_at')
            ->paginate(9);

        return view('destinations', [
            'hotels' => $hotels,
            'pageHero' => $this->getPageHero('destinations'),
        ]);
    }

    public function packages(Request $request)
    {
        $data = $request->validate([
            'destination' => ['nullable', 'string', 'max:255'],
            'date_from' => ['nullable', 'date'],
            'date_to' => ['nullable', 'date', 'after_or_equal:date_from'],
            'guests' => ['nullable', 'integer', 'min:1', 'max:20'],
            'price_tier' => ['nullable', 'in:all,budget,mid,premium'],
        ]);

        $destination = trim($data['destination'] ?? '');
        $dateFrom = $data['date_from'] ?? null;
        $dateTo = $data['date_to'] ?? $dateFrom;
        $guests = isset($data['guests']) ? (int) $data['guests'] : null;
        $priceTier = $data['price_tier'] ?? 'all';

        $packages = Package::with('agency')
            ->with('availabilities')
            ->with(['reviews' => function ($query) {
                $query->where('status', 'approved')
                    ->with('user')
                    ->latest();
            }])
            ->when($destination, function ($query) use ($destination) {
                $query->where(function ($sub) use ($destination) {
                    $sub->where('name', 'like', "%{$destination}%")
                        ->orWhere('location', 'like', "%{$destination}%")
                        ->orWhere('category', 'like', "%{$destination}%");
                });
            })
            ->when($dateFrom, function ($query) use ($dateFrom, $dateTo) {
                $query->whereDoesntHave('availabilities', function ($availabilityQuery) use ($dateFrom, $dateTo) {
                    $availabilityQuery
                        ->whereBetween('date', [$dateFrom, $dateTo])
                        ->where(function ($availabilityStatusQuery) {
                            $availabilityStatusQuery
                                ->where('is_blocked', true)
                                ->orWhereColumn('booked', '>=', 'capacity');
                        });
                });
            })
            ->when($guests, function ($query) use ($guests) {
                $query->where(function ($capacityQuery) use ($guests) {
                    $capacityQuery
                        ->where('capacity', 0)
                        ->orWhereRaw('(capacity - booked) >= ?', [$guests]);
                });
            })
            ->when($priceTier !== 'all', function ($query) use ($priceTier) {
                $tier = config("travelnest.search.price_tiers.{$priceTier}");
                if ($tier) {
                    $query->where('price', '>=', $tier['min']);
                    if ($tier['max'] !== null) {
                        $query->where('price', '<=', $tier['max']);
                    }
                }
            })
            ->where('status', '!=', 'draft')
            ->orderByDesc('created_at')
            ->get();

        return view('packages', [
            'packages' => $packages,
            'destination' => $destination,
            'date_from' => $dateFrom,
            'date_to' => $dateTo,
            'guests' => $guests,
            'price_tier' => $priceTier,
            'pageHero' => $this->getPageHero('packages'),
        ]);
    }

    public function storeReview(Request $request, Package $package)
    {
        $data = $request->validate([
            'rating' => ['required', 'integer', 'min:1', 'max:5'],
            'title' => ['nullable', 'string', 'max:150'],
            'comment' => ['required', 'string', 'min:10', 'max:2000'],
        ]);

        $booking = \App\Models\Booking::query()
            ->where('user_id', $request->user()->id)
            ->where('package_id', $package->id)
            ->whereHas('payments', function ($query) {
                $query->whereIn('status', ['paid', 'success']);
            })
            ->latest()
            ->first();

        if (!$booking) {
            return back()->withErrors([
                'review' => 'Only customers with a paid booking can review this package.',
            ]);
        }

        PackageReview::updateOrCreate(
            [
                'package_id' => $package->id,
                'user_id' => $request->user()->id,
            ],
            [
                'booking_id' => $booking->id,
                'rating' => $data['rating'],
                'title' => $data['title'] ?? null,
                'comment' => trim($data['comment']),
                'status' => 'pending',
                'verified_purchase' => true,
            ]
        );

        return back()->with('review_success', 'Review submitted for moderation.');
    }

    public function experiences()
    {
        $experiences = Experience::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();

        return view('experiences', [
            'experiences' => $experiences,
            'pageHero' => $this->getPageHero('experiences'),
        ]);
    }

    public function stories()
    {
        $stories = Story::query()
            ->where('is_active', true)
            ->orderBy('sort_order')
            ->orderByDesc('created_at')
            ->get();

        return view('stories', [
            'stories' => $stories,
            'pageHero' => $this->getPageHero('stories'),
        ]);
    }

    public function contact()
    {
        return view('contact', [
            'pageHero' => $this->getPageHero('contact'),
        ]);
    }

    private function getPageHero(string $slug): ?PageHero
    {
        return PageHero::query()->where('slug', $slug)->first();
    }
}

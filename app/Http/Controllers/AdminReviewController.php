<?php

namespace App\Http\Controllers;

use App\Models\PackageReview;
use Illuminate\Http\Request;

class AdminReviewController extends Controller
{
    public function index(Request $request)
    {
        $data = $request->validate([
            'status' => ['nullable', 'in:all,pending,approved,rejected'],
        ]);
        $status = $data['status'] ?? '';

        $reviews = PackageReview::with(['package', 'user', 'booking'])
            ->when($status && $status !== 'all', fn ($query) => $query->where('status', $status))
            ->latest()
            ->paginate(15)
            ->withQueryString();

        return view('admin.reviews', [
            'reviews' => $reviews,
            'statusFilter' => $status ?: 'all',
        ]);
    }

    public function update(Request $request, PackageReview $review)
    {
        $data = $request->validate([
            'status' => ['required', 'in:pending,approved,rejected'],
        ]);

        $review->update(['status' => $data['status']]);

        return back()->with('success', 'Review status updated.');
    }

    public function destroy(PackageReview $review)
    {
        $review->delete();

        return back()->with('success', 'Review deleted.');
    }
}

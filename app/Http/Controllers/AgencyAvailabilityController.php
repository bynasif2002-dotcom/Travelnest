<?php

namespace App\Http\Controllers;

use App\Models\Package;
use App\Models\PackageAvailability;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class AgencyAvailabilityController extends Controller
{
    public function index(Request $request)
    {
        $agency = $request->user('agency');
        $packages = Package::query()
            ->where('agency_id', $agency->id)
            ->orderBy('name')
            ->get();

        $packageId = $request->integer('package');
        $package = $packageId
            ? $packages->firstWhere('id', $packageId)
            : $packages->first();

        $availabilities = $package
            ? PackageAvailability::query()
                ->where('package_id', $package->id)
                ->whereDate('date', '>=', today())
                ->orderBy('date')
                ->get()
            : collect();

        return view('agency.availability', [
            'packages' => $packages,
            'package' => $package,
            'availabilities' => $availabilities,
        ]);
    }

    public function store(Request $request)
    {
        $agency = $request->user('agency');
        $data = $request->validate([
            'package_id' => ['required', 'integer'],
            'date' => ['required', 'date', 'after_or_equal:today'],
            'capacity' => ['required', 'integer', 'min:0'],
            'is_blocked' => ['nullable', 'boolean'],
        ]);

        $package = Package::query()
            ->where('agency_id', $agency->id)
            ->findOrFail($data['package_id']);

        DB::transaction(function () use ($package, $data, $request) {
            $availability = PackageAvailability::query()
                ->where('package_id', $package->id)
                ->whereDate('date', $data['date'])
                ->lockForUpdate()
                ->first();

            if ($availability && (int) $data['capacity'] < $availability->booked) {
                throw ValidationException::withMessages([
                    'capacity' => 'Capacity cannot be lower than the number of reserved bookings.',
                ]);
            }

            PackageAvailability::query()->updateOrCreate(
                [
                    'package_id' => $package->id,
                    'date' => $data['date'],
                ],
                [
                    'capacity' => (int) $data['capacity'],
                    'is_blocked' => $request->boolean('is_blocked'),
                ]
            );
        });

        return redirect()
            ->route('agency.availability', ['package' => $package->id])
            ->with('success', 'Package availability updated.');
    }

    public function destroy(Request $request, PackageAvailability $availability)
    {
        $agency = $request->user('agency');
        if ($availability->package?->agency_id !== $agency->id) {
            abort(403);
        }

        $availability->delete();

        return back()->with('success', 'Availability rule removed.');
    }
}

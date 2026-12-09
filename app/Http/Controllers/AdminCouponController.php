<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class AdminCouponController extends Controller
{
    public function index(Request $request)
    {
        $search = trim((string) $request->query('search', ''));
        $coupons = Coupon::query()
            ->when($search !== '', fn ($query) => $query->where('code', 'like', '%' . $search . '%'))
            ->orderBy('code')
            ->paginate(15)
            ->withQueryString();

        return view('admin.coupons.index', compact('coupons', 'search'));
    }

    public function create()
    {
        return view('admin.coupons.create', ['coupon' => new Coupon()]);
    }

    public function store(Request $request)
    {
        $coupon = new Coupon();
        $coupon->fill($this->validatedData($request));
        $coupon->save();

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Coupon created successfully.');
    }

    public function edit(Coupon $coupon)
    {
        return view('admin.coupons.edit', compact('coupon'));
    }

    public function update(Request $request, Coupon $coupon)
    {
        $coupon->update($this->validatedData($request, $coupon));

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Coupon updated successfully.');
    }

    public function destroy(Coupon $coupon)
    {
        $coupon->delete();

        return redirect()
            ->route('admin.coupons.index')
            ->with('success', 'Coupon deleted successfully.');
    }

    private function validatedData(Request $request, ?Coupon $coupon = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'string', 'max:50'],
            'type' => ['required', 'in:percent,fixed'],
            'value' => ['required', 'numeric', 'gt:0'],
            'active' => ['nullable', 'boolean'],
            'expires_at' => ['nullable', 'date'],
        ]);
        $data['code'] = strtoupper(trim($data['code']));

        $duplicateCode = Coupon::query()
            ->whereRaw('UPPER(code) = ?', [$data['code']])
            ->when($coupon, function ($query) use ($coupon) {
                $query->where('id', '!=', $coupon->id);
            })
            ->exists();

        if ($duplicateCode) {
            throw ValidationException::withMessages([
                'code' => 'A coupon with this code already exists.',
            ]);
        }

        if ($data['type'] === 'percent' && (float) $data['value'] > 100) {
            throw ValidationException::withMessages([
                'value' => 'Percentage discounts cannot exceed 100.',
            ]);
        }

        $data['active'] = $request->boolean('active');

        return $data;
    }
}

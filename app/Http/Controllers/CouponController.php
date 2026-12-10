<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

class CouponController extends Controller
{
    public function index()
    {
        $coupons = Coupon::orderBy('created_at', 'desc')->get();
        return response()->json(['success' => true, 'data' => $coupons]);
    }

    private function rules(?int $ignoreId = null, bool $partial = false): array
    {
        $req = $partial ? 'sometimes|required' : 'required';
        $unique = 'unique:coupons,code' . ($ignoreId ? ',' . $ignoreId : '');

        return [
            'code'             => "$req|string|max:50|$unique",
            'type'             => "$req|in:percentage,fixed",
            'value'            => "$req|numeric|min:0",
            'min_order_amount' => 'nullable|numeric|min:0',
            'usage_limit'      => 'nullable|integer|min:1',
            'valid_from'       => 'nullable|date',
            'valid_until'      => 'nullable|date|after_or_equal:valid_from',
            'is_active'        => 'sometimes|boolean',
        ];
    }

    /** A percentage coupon can never take off more than 100%. */
    private function checkPercentage(Request $request, array $validated, ?Coupon $existing = null): void
    {
        $type = $validated['type'] ?? $existing?->type;
        $value = $validated['value'] ?? $existing?->value;

        if ($type === 'percentage' && $value !== null && (float) $value > 100) {
            throw ValidationException::withMessages(['value' => 'A percentage discount cannot be more than 100.']);
        }
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->rules());
        $this->checkPercentage($request, $validated);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }
        $validated['is_active'] = $validated['is_active'] ?? true;
        $coupon = Coupon::create($validated);
        return response()->json(['success' => true, 'data' => $coupon], 201);
    }

    public function show($id)
    {
        return response()->json(Coupon::findOrFail($id));
    }

    public function update(Request $request, $id)
    {
        $coupon = Coupon::findOrFail($id);
        $validated = $request->validate($this->rules((int) $coupon->id, true));
        $this->checkPercentage($request, $validated, $coupon);

        if (isset($validated['code'])) {
            $validated['code'] = strtoupper(trim($validated['code']));
        }
        $coupon->update($validated);
        return response()->json($coupon);
    }

    public function destroy($id)
    {
        Coupon::findOrFail($id)->delete();
        return response()->json(['message' => 'Coupon deleted']);
    }

    public function toggle(Request $request, $id)
    {
        $coupon = Coupon::findOrFail($id);
        $data = $request->validate(['is_active' => 'sometimes|boolean']);
        // No body: just flip the current state.
        $coupon->update(['is_active' => $data['is_active'] ?? !$coupon->is_active]);
        return response()->json($coupon);
    }

    public function validate(Request $request)
    {
        $coupon = Coupon::where('code', $request->code)
            ->where('is_active', true)
            ->first();

        if (!$coupon) {
            return response()->json(['valid' => false, 'message' => 'Invalid coupon code'], 404);
        }

        if ($coupon->valid_until && $coupon->valid_until < now()) {
            return response()->json(['valid' => false, 'message' => 'Coupon has expired'], 400);
        }

        if ($coupon->usage_limit && $coupon->used_count >= $coupon->usage_limit) {
            return response()->json(['valid' => false, 'message' => 'Coupon usage limit reached'], 400);
        }

        return response()->json(['valid' => true, 'coupon' => $coupon]);
    }
}

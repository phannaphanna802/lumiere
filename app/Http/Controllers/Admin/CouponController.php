<?php

namespace App\Http\Controllers\Admin;

use App\Enums\CouponType;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\CouponRequest;
use App\Models\Coupon;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class CouponController extends Controller
{
    public function __construct(protected ActivityLogger $activity)
    {
    }

    public function index(): View
    {
        return view('admin.coupons.index', [
            'coupons' => Coupon::query()->latest('id')->paginate(15),
        ]);
    }

    public function create(): View
    {
        return view('admin.coupons.form', [
            'coupon' => new Coupon(['type' => CouponType::Percent, 'is_active' => true, 'usage_limit_per_user' => 1]),
            'types' => CouponType::cases(),
        ]);
    }

    public function store(CouponRequest $request): RedirectResponse
    {
        $coupon = Coupon::create($request->payload());
        $this->activity->log('coupon.created', "Coupon {$coupon->code} created", $coupon);

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon created.');
    }

    public function edit(Coupon $coupon): View
    {
        return view('admin.coupons.form', ['coupon' => $coupon, 'types' => CouponType::cases()]);
    }

    public function update(CouponRequest $request, Coupon $coupon): RedirectResponse
    {
        $coupon->update($request->payload());
        $this->activity->log('coupon.updated', "Coupon {$coupon->code} updated", $coupon);

        return redirect()->route('admin.coupons.index')->with('success', 'Coupon updated.');
    }

    public function destroy(Coupon $coupon): RedirectResponse
    {
        $coupon->delete();
        $this->activity->log('coupon.deleted', "Coupon {$coupon->code} deleted", $coupon);

        return back()->with('success', 'Coupon deleted.');
    }
}

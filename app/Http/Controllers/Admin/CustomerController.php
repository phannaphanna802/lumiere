<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\ActivityLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CustomerController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'in:active,inactive'],
        ]);

        $customers = User::query()->customers()
            ->withCount('orders')
            ->withSum(['orders as total_spent' => fn ($q) => $q->revenue()], 'total')
            ->when($filters['q'] ?? null, function ($query, $q) {
                $term = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('name', 'like', $term)->orWhere('email', 'like', $term));
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('is_active', $status === 'active'))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.customers.index', compact('customers', 'filters'));
    }

    public function show(User $customer): View
    {
        abort_if($customer->isStaffMember(), 404);

        return view('admin.customers.show', [
            'customer' => $customer->load(['profile.skinType', 'addresses']),
            'orders' => $customer->orders()->withCount('items')->latest()->paginate(10),
            'totalSpent' => (float) $customer->orders()->revenue()->sum('total'),
            'reviewsCount' => $customer->reviews()->count(),
        ]);
    }

    public function toggleStatus(User $customer, ActivityLogger $activity): RedirectResponse
    {
        abort_if($customer->isStaffMember(), 404);

        $customer->forceFill(['is_active' => ! $customer->is_active])->save();

        $activity->log('customer.status', "Customer {$customer->email} ".($customer->is_active ? 'activated' : 'deactivated'), $customer);

        return back()->with('success', $customer->is_active ? 'Customer activated.' : 'Customer deactivated - they can no longer sign in.');
    }
}

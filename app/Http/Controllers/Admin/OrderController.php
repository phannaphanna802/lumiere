<?php

namespace App\Http\Controllers\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\OrderStatusRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class OrderController extends Controller
{
    public function __construct(protected OrderService $orders, protected PaymentService $payments)
    {
    }

    public function index(Request $request): View
    {
        $filters = $request->validate([
            'q' => ['nullable', 'string', 'max:80'],
            'status' => ['nullable', 'string', 'max:30'],
            'payment' => ['nullable', 'string', 'max:30'],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $orders = Order::query()
            ->withCount('items')
            ->when($filters['q'] ?? null, function ($query, $q) {
                $term = '%'.addcslashes($q, '%_\\').'%';
                $query->where(fn ($w) => $w->where('order_number', 'like', $term)
                    ->orWhere('customer_name', 'like', $term)
                    ->orWhere('customer_email', 'like', $term));
            })
            ->when($filters['status'] ?? null, fn ($query, $status) => $query->where('status', $status))
            ->when($filters['payment'] ?? null, fn ($query, $status) => $query->where('payment_status', $status))
            ->when($filters['from'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '>=', $date))
            ->when($filters['to'] ?? null, fn ($query, $date) => $query->whereDate('created_at', '<=', $date))
            ->latest('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.orders.index', [
            'orders' => $orders,
            'filters' => $filters,
            'statuses' => OrderStatus::cases(),
            'paymentStatuses' => PaymentStatus::cases(),
        ]);
    }

    public function show(Order $order): View
    {
        return view('admin.orders.show', [
            'order' => $order->load(['items.product', 'payment.verifier', 'user', 'coupon']),
            'nextStatuses' => $order->status->allowedTransitions(),
        ]);
    }

    /** Confirm, process, ship, deliver, cancel, accept a return, refund. */
    public function updateStatus(OrderStatusRequest $request, Order $order): RedirectResponse
    {
        $status = OrderStatus::from($request->validated('status'));

        try {
            if ($request->filled('tracking_number')) {
                $order->forceFill(['tracking_number' => $request->validated('tracking_number')])->save();
            }

            $this->orders->transition($order, $status, $request->user(), $request->validated('note'));
        } catch (InvalidOrderTransitionException|DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', "Order marked as {$status->label()}.");
    }

    /** Cash collected (COD) or bank transfer checked by a human. */
    public function verifyPayment(Request $request, Order $order): RedirectResponse
    {
        try {
            $this->payments->verify($order->payment()->firstOrFail(), $request->user());
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment marked as received.');
    }

    public function rejectPayment(Request $request, Order $order): RedirectResponse
    {
        $data = $request->validate(['reason' => ['required', 'string', 'max:300']]);

        try {
            $this->payments->reject($order->payment()->firstOrFail(), $request->user(), $data['reason']);
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Payment slip rejected. The customer can upload a new one.');
    }

    /** Payment slips are on the private disk - only authorised staff can download them. */
    public function paymentProof(Order $order): StreamedResponse
    {
        $path = $order->payment()->firstOrFail()->proof_path;

        abort_unless($path && Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, 'payment-slip-'.$order->order_number.'.'.pathinfo($path, PATHINFO_EXTENSION));
    }
}

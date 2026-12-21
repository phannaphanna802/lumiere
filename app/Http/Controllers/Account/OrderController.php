<?php

namespace App\Http\Controllers\Account;

use App\Exceptions\InvalidOrderTransitionException;
use App\Http\Controllers\Controller;
use App\Http\Requests\Account\PaymentProofRequest;
use App\Http\Requests\Account\ReturnRequest;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use DomainException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class OrderController extends Controller
{
    public function index(Request $request): View
    {
        return view('account.orders.index', [
            // Always scoped to the signed-in customer.
            'orders' => $request->user()->orders()->with('items')->latest()->paginate(8),
        ]);
    }

    public function show(Order $order): View
    {
        // OrderPolicy::view => 403 when the order belongs to someone else.
        $this->authorize('view', $order);

        return view('account.orders.show', [
            'order' => $order->load(['items.product', 'payment']),
        ]);
    }

    public function cancel(Request $request, Order $order, OrderService $orders): RedirectResponse
    {
        $this->authorize('view', $order);

        try {
            $orders->cancelByCustomer($order, $request->user());
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Your order has been cancelled.');
    }

    public function requestReturn(ReturnRequest $request, Order $order, OrderService $orders): RedirectResponse
    {
        try {
            $orders->requestReturn($order, $request->user(), $request->validated('reason'));
        } catch (InvalidOrderTransitionException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Your return request has been sent. We will contact you shortly.');
    }

    public function submitPaymentProof(PaymentProofRequest $request, Order $order, PaymentService $payments): RedirectResponse
    {
        try {
            $payments->submitBankTransferProof($order, $request->validated('transaction_reference'), $request->file('proof'));
        } catch (DomainException $e) {
            return back()->with('error', $e->getMessage());
        }

        return back()->with('success', 'Thank you. Your payment slip was received and is awaiting verification.');
    }
}

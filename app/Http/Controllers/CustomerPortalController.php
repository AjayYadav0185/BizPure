<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\CustomerOrder;
use App\Models\PaymentClaim;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CustomerPortalController extends Controller
{
    /**
     * Show the customer's zero-install portal page (no login required).
     */
    public function show(string $portalToken)
    {
        $customer = Customer::where('portal_token', $portalToken)
            ->with(['area', 'deliveryLogs' => function ($q) {
                $q->limit(10);
            }])
            ->firstOrFail();

        $upiUrl = $customer->vendor->upi_id
            ? 'upi://pay?pa='.urlencode($customer->vendor->upi_id).
              '&pn='.urlencode($customer->vendor->name).
              '&am='.number_format((float) $customer->current_due_amount, 2).
              '&cu=INR'
            : null;

        return view('customer.portal', compact('customer', 'upiUrl'));
    }

    /**
     * One-tap reorder: create a pending customer order.
     */
    public function reorder(Request $request, string $portalToken)
    {
        $customer = Customer::where('portal_token', $portalToken)->firstOrFail();

        $validated = $request->validate([
            'quantity' => 'required|integer|min:1',
            'preferred_slot' => 'required|in:Morning,Evening',
        ]);

        $order = CustomerOrder::create([
            'vendor_id' => $customer->vendor_id,
            'customer_id' => $customer->id,
            'quantity' => $validated['quantity'],
            'preferred_slot' => $validated['preferred_slot'],
            'status' => 'pending',
            'ordered_at' => now(),
        ]);

        return back()->with('success', 'Reorder placed successfully. Your vendor will confirm it shortly.');
    }

    /**
     * Pause deliveries until a selected date.
     */
    public function pause(Request $request, string $portalToken)
    {
        $customer = Customer::where('portal_token', $portalToken)->firstOrFail();

        $validated = $request->validate([
            'pause_until' => 'required|date|after:today',
        ]);

        $customer->update([
            'is_paused' => true,
            'pause_until' => $validated['pause_until'],
        ]);

        return back()->with('success', 'Deliveries paused until '.$validated['pause_until'].'.');
    }

    /**
     * Customer confirms they paid via UPI: creates a pending payment claim.
     * Vendor approves it from the Filament panel (2-coin deduction).
     */
    public function confirmPayment(Request $request, string $portalToken)
    {
        $customer = Customer::where('portal_token', $portalToken)->firstOrFail();

        if ($customer->current_due_amount <= 0) {
            throw ValidationException::withMessages([
                'amount' => 'There is no due amount to pay.',
            ]);
        }

        $request->validate([
            'upi_ref_optional' => 'nullable|string|max:255',
        ]);

        DB::transaction(function () use ($customer, $request) {
            PaymentClaim::create([
                'vendor_id' => $customer->vendor_id,
                'customer_id' => $customer->id,
                'amount' => $customer->current_due_amount,
                'upi_ref_optional' => $request->upi_ref_optional,
                'status' => 'pending',
                'claimed_at' => now(),
            ]);
        });

        return back()->with('success', 'Payment claim submitted. Your vendor will approve it shortly.');
    }
}

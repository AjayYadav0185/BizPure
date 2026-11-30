<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\PaymentClaim;
use App\Services\PaymentService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class PaymentClaimController extends Controller
{
    /**
     * List the authenticated vendor's payment claims.
     */
    public function index(Request $request)
    {
        $claims = PaymentClaim::where('vendor_id', $request->user()->vendor_id)
            ->with('customer')
            ->latest('claimed_at')
            ->paginate(50);

        return response()->json($claims);
    }

    /**
     * Approve a payment claim: reduce customer due, deduct coins, write ledger.
     */
    public function approve(Request $request, PaymentClaim $claim)
    {
        if ($claim->vendor_id !== $request->user()->vendor_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }
        if ($claim->status !== 'pending') {
            return response()->json(['message' => 'Claim is not pending.'], 422);
        }

        try {
            app(PaymentService::class)->approveClaim($claim, 2);
            return response()->json(['message' => 'Payment claim approved.']);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    /**
     * Reject a payment claim: no financial effect.
     */
    public function reject(Request $request, PaymentClaim $claim)
    {
        if ($claim->vendor_id !== $request->user()->vendor_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        app(PaymentService::class)->rejectClaim($claim, $request->input('rejection_reason'));

        return response()->json(['message' => 'Payment claim rejected.']);
    }
}

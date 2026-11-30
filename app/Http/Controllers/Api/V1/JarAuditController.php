<?php

namespace App\Http\Controllers\Api\V1;

use App\Models\Customer;
use App\Services\JarService;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;

class JarAuditController extends Controller
{
    /**
     * Record a monthly jar audit for a customer (physical count vs system count).
     */
    public function audit(Request $request, Customer $customer)
    {
        if ($customer->vendor_id !== $request->user()->vendor_id) {
            return response()->json(['message' => 'Not found.'], 404);
        }

        $validated = $request->validate([
            'found_count' => 'required|integer|min:0',
            'reason' => 'nullable|string',
        ]);

        try {
            $result = app(JarService::class)->recordAudit(
                $customer,
                (int) $validated['found_count'],
                $validated['reason'] ?? '',
                $request->user()->id
            );

            return response()->json([
                'message' => 'Jar audit recorded.',
                'audit' => $result,
            ]);
        } catch (\Throwable $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }
}

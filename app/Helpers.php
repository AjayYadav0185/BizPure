<?php

if (! function_exists('vendorId')) {
    /**
     * Resolve the currently authenticated user's vendor_id (multi-tenancy context).
     * Returns null when no user is authenticated (e.g. public customer portal).
     */
    function vendorId(): ?int
    {
        $user = auth()->user();
        return $user ? (int) optional($user)->vendor_id : null;
    }
}

if (! function_exists('vendor')) {
    /**
     * Resolve the currently authenticated user's vendor.
     */
    function vendor(): ?\App\Models\Vendor
    {
        $user = auth()->user();
        return $user ? $user->vendor : null;
    }
}

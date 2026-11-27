<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use Illuminate\Http\Request;
use SimpleSoftwareIO\QrCode\Facades\QrCode;

class QrStickerController extends Controller
{
    /**
     * Render a print-friendly QR sticker for a customer's portal URL.
     * Only the customer's owning vendor may access it.
     */
    public function show(string $token)
    {
        $customer = Customer::where('portal_token', $token)->firstOrFail();

        $vendorId = auth()->user()?->vendor_id;
        if (!$vendorId || $customer->vendor_id !== $vendorId) {
            abort(403, 'You can only print stickers for your own customers.');
        }

        $portalUrl = route('customer.portal', $customer->portal_token, absolute: true);

        $qrSvg = QrCode::size(240)->margin(10)->generate($portalUrl);

        return view('vendor.qr-sticker', compact('customer', 'portalUrl', 'qrSvg'));
    }
}

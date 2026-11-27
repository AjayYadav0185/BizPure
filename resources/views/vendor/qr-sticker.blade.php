<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>QR Sticker - {{ $customer->name }}</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; color: #111827; }
        .page { max-width: 320px; margin: 40px auto; background: #fff; padding: 24px; border-radius: 12px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); }
        @media print { body { background: #fff; } .page { box-shadow: none; margin: 0; border: none; } .no-print { display: none !important; } }
        .sticker { border: 2px dashed #e5e7eb; border-radius: 12px; padding: 16px; text-align: center; }
        .qr { margin: 12px auto; }
        h1 { font-size: 16px; margin-bottom: 6px; }
        .sub { color: #6b7280; font-size: 13px; margin-bottom: 14px; }
        .url { background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 8px; padding: 8px 10px; font-size: 11px; word-break: break-all; color: #4b5563; margin-bottom: 14px; }
        .btn { display: inline-block; padding: 10px 16px; background: #f59e0b; color: #fff; border-radius: 8px; text-decoration: none; font-weight: 700; font-size: 14px; margin-right: 8px; }
        .btn-outline { background: #fff; border: 1px solid #d1d5db; color: #111827; }
        .scanned { color: #15803d; font-size: 12px; margin-top: 8px; }
    </style>
</head>
<body>
<div class="page">
    <div class="sticker">
        <h1>BizPure Water Delivery</h1>
        <div class="sub">Scan to reorder, pause deliveries &amp; pay</div>
        <div class="qr">{!! $qrSvg !!}</div>
        <div class="url">{{ $portalUrl }}</div>
        <p class="scanned">Customer: {{ $customer->name }} · {{ $customer->phone }}</p>
    </div>
    <div class="no-print" style="margin-top: 16px; text-align: center;">
        <a href="{{ $portalUrl }}" target="_blank" class="btn">Open Portal</a>
        <button class="btn btn-outline" onclick="window.print()">Print Sticker</button>
        <a href="{{ route('filament.admin.resources.customers.index') }}" class="btn btn-outline">Back to Customers</a>
    </div>
</div>
</body>
</html>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ $customer->name }} - Delivery Portal</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; }
        body { font-family: system-ui, -apple-system, sans-serif; background: #f3f4f6; color: #111827; line-height: 1.5; }
        .container { max-width: 480px; margin: 0 auto; padding: 24px 16px; min-height: 100vh; display: flex; flex-direction: column; }
        header { display: flex; align-items: center; gap: 12px; margin-bottom: 20px; padding-bottom: 16px; border-bottom: 1px solid #e5e7eb; }
        .app-icon { width: 40px; height: 40px; background: #f59e0b; border-radius: 10px; display: grid; place-items: center; font-weight: 800; font-size: 18px; color: #fff; }
        h1 { font-size: 20px; font-weight: 700; }
        .subtitle { color: #6b7280; font-size: 14px; margin-top: 4px; }
        .card { background: #fff; border-radius: 12px; padding: 18px; box-shadow: 0 1px 3px rgba(0,0,0,0.1); margin-bottom: 16px; }
        .card h2 { font-size: 15px; font-weight: 700; margin-bottom: 12px; display: flex; align-items: center; gap: 8px; }
        .stat-row { display: flex; gap: 12px; margin-bottom: 14px; }
        .stat { flex: 1; background: #f9fafb; border: 1px solid #e5e7eb; border-radius: 10px; padding: 12px 10px; text-align: center; }
        .stat .value { font-size: 20px; font-weight: 800; }
        .stat .label { font-size: 12px; color: #6b7280; margin-top: 4px; }
        .stat.due .value { color: #b91c1c; }
        .stat.coins .value { color: #15803d; }
        .btn { width: 100%; padding: 12px 14px; border-radius: 10px; font-weight: 700; font-size: 15px; border: none; cursor: pointer; text-align: left; margin-bottom: 10px; }
        .btn:active { opacity: 0.9; }
        .btn-primary { background: #f59e0b; color: #fff; }
        .btn-secondary { background: #fff; border: 1px solid #e5e7eb; color: #111827; }
        .upi-btn { background: #000; color: #fff; }
        .section-title { font-size: 13px; font-weight: 800; color: #6b7280; text-transform: uppercase; letter-spacing: 0.05em; margin-bottom: 10px; display: flex; justify-content: space-between; align-items: center; }
        table { width: 100%; border-collapse: collapse; font-size: 14px; }
        th { text-align: left; padding: 8px; color: #6b7280; font-size: 12px; border-bottom: 1px solid #e5e7eb; }
        td { padding: 10px 8px; border-bottom: 1px solid #f3f4f6; }
        tr:last-child td { border-bottom: none; }
        .empty { color: #9ca3af; font-size: 14px; text-align: center; padding: 20px; }
        label { display: block; font-size: 13px; font-weight: 600; margin-bottom: 6px; color: #374151; }
        input[type="text"], input[type="number"], input[type="date"], select { width: 100%; padding: 10px 12px; border: 1px solid #d1d5db; border-radius: 8px; font-size: 14px; margin-bottom: 10px; }
        .row-2 { display: grid; grid-template-columns: 1fr 1fr; gap: 10px; }
        .note { font-size: 12px; color: #6b7280; margin-top: 6px; }
        .alert { background: #fef2f2; border: 1px solid #fecaca; color: #991b1b; padding: 10px 12px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; }
        .success { background: #f0fdf4; border: 1px solid #bbf7d0; color: #166534; padding: 10px 12px; border-radius: 8px; margin-bottom: 14px; font-size: 13px; }
        a { color: #f59e0b; text-decoration: none; }
        .small { font-size: 12px; color: #6b7280; }
        .divider { height: 1px; background: #e5e7eb; margin: 14px 0; }
    </style>
</head>
<body>
<div class="container">
    <header>
        <div class="app-icon">BP</div>
        <div>
            <h1>{{ $customer->name }}</h1>
            <div class="subtitle">{{ $customer->area?->name ?? 'Unassigned Area' }} • {{ $customer->phone }}</div>
        </div>
    </header>

    @if (session('success'))
        <div class="success">{{ session('success') }}</div>
    @endif
    @if ($errors->any())
        <div class="alert"><ul style="margin:0;padding-left:16px">@foreach ($errors->all() as $e) <li>{{ $e }}</li> @endforeach</ul></div>
    @endif

    <div class="stat-row">
        <div class="stat due"><div class="value">₹{{ number_format($customer->current_due_amount, 2) }}</div><div class="label">Amount Due</div></div>
        <div class="stat"><div class="value">{{ $customer->pending_empty_jars }}</div><div class="label">Empty Jars Pending</div></div>
        <div class="stat coins"><div class="value">{{ $customer->vendor->coin_balance }}</div><div class="label">Vendor Coins</div></div>
    </div>

    @if ($customer->vendor->coin_balance < 2)
        <div class="alert">Vendor coin balance is low ({{ $customer->vendor->coin_balance }}). Online reorders &amp; payment settlement blocked until topped up.</div>
    @endif

    <div class="card">
        <h2>📦 Reorder Jars</h2>
        <form method="POST" action="{{ route('customer.reorder', $customer->portal_token) }}">
            @csrf
            <div class="row-2">
                <div><label>Quantity</label><input type="number" name="quantity" value="1" min="1" required></div>
                <div><label>Preferred Slot</label><select name="preferred_slot" required><option value="Morning">Morning</option><option value="Evening">Evening</option></select></div>
            </div>
            <button type="submit" class="btn btn-primary">Place Reorder</button>
            <p class="note small">A 2-coin charge applies to your vendor when this order is fulfilled.</p>
        </form>
    </div>
    <div class="divider"></div>

    <div class="card">
        <h2>⏸ Pause Delivery</h2>
        <form method="POST" action="{{ route('customer.pause', $customer->portal_token) }}">
            @csrf
            <div><label>Pause until</label><input type="date" name="pause_until" required></div>
            <button type="submit" class="btn btn-outline">Pause Delivery</button>
        </form>
        @if ($customer->is_paused)
            <p class="note small">Currently paused until {{ \Carbon\Carbon::parse($customer->pause_until)->format('M d, Y') }}.</p>
        @endif
    </div>

    <div class="divider"></div>

    <div class="card">
        <h2>💳 Pay via UPI</h2>
        <p class="small">Due amount: <strong>₹{{ number_format($customer->current_due_amount, 2) }}</strong></p>
        @php
            $upiUrl = $customer->vendor->upi_id
                ? 'upi://pay?pa='.urlencode($customer->vendor->upi_id).'&pn='.urlencode($customer->vendor->name).'&am='.number_format((float) $customer->current_due_amount, 2).'&cu=INR'
                : null;
        @endphp
        @if ($upiUrl)
            <a href="{{ $upiUrl }}" class="btn upi-btn" style="text-align:center;">Pay Now via UPI</a>
        @else
            <div class="alert">Vendor has not configured a UPI ID. Please contact them to pay.</div>
        @endif
        <form method="POST" action="{{ route('customer.pay.confirm', $customer->portal_token) }}">
            @csrf
            <div><label>UPI Reference (optional)</label><input type="text" name="upi_ref_optional" placeholder="Transaction ref"></div>
            <button type="submit" class="btn btn-secondary">Confirm I Have Paid</button>
            <p class="note small">Submits a payment claim. Your vendor approves it to clear your due.</p>
        </form>
    </div>

    <div class="divider"></div>

    <div class="card">
        <div class="section-title">Recent Deliveries <span class="small">last 10</span></div>
        @if ($customer->deliveryLogs->isNotEmpty())
            <table>
                <thead>
                    <tr><th>Date</th><th style="text-align:right">Full</th><th style="text-align:right">Empty</th><th style="text-align:right">Billed</th><th style="text-align:right">Collected</th></tr>
                </thead>
                <tbody>
                    @foreach ($customer->deliveryLogs as $log)
                        <tr>
                            <td>{{ \Carbon\Carbon::parse($log->delivery_date)->format('M d') }}</td>
                            <td style="text-align:right">{{ $log->full_jars_delivered }}</td>
                            <td style="text-align:right">{{ $log->empty_jars_returned }}</td>
                            <td style="text-align:right">₹{{ number_format($log->amount_billed, 2) }}</td>
                            <td style="text-align:right">₹{{ number_format($log->amount_collected_cash, 2) }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @else
            <p class="empty">No delivery logs yet.</p>
        @endif
    </div>
</div>
@livewire("section")
</body>
</html>

</div>
@livewire("section")
</body>
</html>

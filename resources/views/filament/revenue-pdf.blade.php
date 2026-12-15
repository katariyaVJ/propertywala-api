<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Propertywala - Monthly Revenue Statement (CA Report)</title>
    <style>
        body { font-family: Arial, sans-serif; color: #0f172a; margin: 32px; font-size: 13px; }
        .header { display: flex; justify-content: space-between; align-items: center; border-bottom: 2px solid #6d28d9; padding-bottom: 12px; margin-bottom: 20px; }
        .title { font-size: 20px; font-weight: 800; color: #6d28d9; }
        .meta { text-align: right; color: #475569; font-size: 12px; }
        .summary { display: flex; gap: 16px; margin-bottom: 20px; }
        .box { border: 1px solid #cbd5e1; border-radius: 8px; padding: 12px 16px; flex: 1; background: #f8fafc; }
        .box-label { font-size: 11px; text-transform: uppercase; color: #64748b; font-weight: 700; }
        .box-val { font-size: 18px; font-weight: 800; margin-top: 4px; }
        table { width: 100%; border-collapse: collapse; margin-top: 10px; }
        th, td { border: 1px solid #cbd5e1; padding: 8px 10px; text-align: left; }
        th { background: #f1f5f9; font-size: 11px; text-transform: uppercase; color: #334155; }
        .print-btn { background: #6d28d9; color: #fff; border: none; padding: 10px 18px; border-radius: 6px; font-weight: 700; cursor: pointer; margin-bottom: 16px; }
        @media print { .print-btn { display: none; } }
    </style>
</head>
<body>
    <button class="print-btn" onclick="window.print()">Print / Save as PDF</button>
    <div class="header">
        <div>
            <div class="title">Propertywala — Subscription & Revenue Statement</div>
            <div style="color:#64748b;margin-top:4px;">CA Accounting Report (Android & iOS via RevenueCat)</div>
        </div>
        <div class="meta">
            Generated: {{ now()->format('d M Y, h:i A') }}<br>
            Total Records: {{ $records->count() }}
        </div>
    </div>

    <div class="summary">
        <div class="box">
            <div class="box-label">This Month Revenue</div>
            <div class="box-val">₹{{ number_format($monthlyRevenue, 2) }}</div>
        </div>
        <div class="box">
            <div class="box-label">Total All-Time Revenue</div>
            <div class="box-val">₹{{ number_format($totalRevenue, 2) }}</div>
        </div>
        <div class="box">
            <div class="box-label">Active Subscribers</div>
            <div class="box-val">{{ $activeCount }}</div>
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Date</th>
                <th>Customer</th>
                <th>Phone</th>
                <th>Plan</th>
                <th>Amount (₹)</th>
                <th>Store</th>
                <th>Txn ID</th>
                <th>Status</th>
            </tr>
        </thead>
        <tbody>
            @forelse ($records as $row)
                <tr>
                    <td>{{ $row->created_at?->format('d M Y') }}</td>
                    <td>{{ $row->user?->name ?? 'N/A' }}</td>
                    <td>{{ $row->user?->phone ?? 'N/A' }}</td>
                    <td>{{ $row->plan_name }}</td>
                    <td>₹{{ number_format((float) $row->price_paid, 2) }}</td>
                    <td>{{ $row->store ?? 'PLAY_STORE' }}</td>
                    <td>{{ $row->transaction_id ?? '-' }}</td>
                    <td>{{ $row->status }}</td>
                </tr>
            @empty
                <tr><td colspan="8" style="text-align:center;color:#64748b;">No subscription transactions recorded yet.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>

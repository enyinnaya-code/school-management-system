<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Receipt {{ $p->receipt_no }} | {{ school_name() }}</title>
    <style>
        body{font-family:Arial,Helvetica,sans-serif;color:#000;margin:0;background:#f3f5fa}
        .sheet{max-width:720px;margin:24px auto;background:#fff;border:1px solid #dde1ea;padding:32px}
        .head{display:flex;align-items:center;gap:16px;border-bottom:3px solid #0d1b3e;padding-bottom:14px;margin-bottom:18px}
        .head img{height:64px;width:auto}
        .head h1{margin:0;font-size:20px;color:#0d1b3e}
        .head small{color:#333}
        h2{margin:0 0 12px;font-size:18px;letter-spacing:.06em;text-transform:uppercase}
        table{width:100%;border-collapse:collapse;margin:8px 0 16px}
        td,th{padding:8px 10px;border:1px solid #cfd5e2;text-align:left;font-size:14px}
        th{background:#eef1f8;width:34%}
        .amount{font-size:22px;font-weight:bold}
        .stamp{display:inline-block;border:3px solid #198754;color:#198754;padding:4px 14px;font-weight:bold;letter-spacing:.1em;transform:rotate(-4deg);margin-top:6px}
        .actions{text-align:center;margin:16px}
        button,a.btn{background:#0d1b3e;color:#fff;border:0;padding:10px 22px;font-size:15px;cursor:pointer;border-radius:3px;text-decoration:none}
        @media print{body{background:#fff}.sheet{border:0;margin:0}.actions{display:none}}
    </style>
</head>
<body>
@php $fmt = fn ($n) => '₦' . number_format((float) $n, 2); @endphp
<div class="sheet">
    <div class="head">
        @if(school_settings()?->logo)<img src="{{ school_logo() }}" alt="">@endif
        <div>
            <h1>{{ school_name() }}</h1>
            <small>{!! nl2br(e(school_settings()?->address)) !!}</small>
        </div>
    </div>

    <h2>Payment receipt</h2>
    <table>
        <tr><th>Receipt number</th><td><strong>{{ $p->receipt_no }}</strong></td></tr>
        <tr><th>Date paid</th><td>{{ $p->paid_at?->format('j F Y, g:i a') }}</td></tr>
        <tr><th>Student</th><td>{{ $p->student?->name }} @if($p->student?->admission_no)(Admission no. {{ $p->student->admission_no }})@endif</td></tr>
        <tr><th>Class</th><td>{{ $p->invoice->schoolClass?->name }}</td></tr>
        <tr><th>Term</th><td>{{ $p->invoice->term?->name }}</td></tr>
        <tr><th>Invoice</th><td>{{ $p->invoice->invoice_no }}</td></tr>
        <tr><th>Paid by</th><td>{{ $p->payer?->name ?? $p->depositor_name ?? 'At the school office' }}</td></tr>
        <tr><th>Method</th><td>{{ \App\Models\FeePayment::METHODS[$p->method] ?? $p->method }} <small>(ref {{ $p->reference }})</small></td></tr>
        <tr><th>Amount received</th><td class="amount">{{ $fmt($p->amount) }}</td></tr>
        <tr><th>Invoice total</th><td>{{ $fmt($p->invoice->total) }}</td></tr>
        <tr><th>Total paid so far</th><td>{{ $fmt($p->invoice->paid) }}</td></tr>
        <tr><th>Balance</th><td><strong>{{ $fmt($p->invoice->balance) }}</strong></td></tr>
    </table>
    <span class="stamp">PAID</span>
    <p style="font-size:12px;color:#444;margin-top:18px">This receipt was produced by the school's fees system. Keep it for your records.</p>

    <div class="actions"><button onclick="window.print()">Print receipt</button></div>
</div>
</body>
</html>

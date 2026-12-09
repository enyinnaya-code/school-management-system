@extends('layouts.portal')
@section('content')
@php use App\Services\Fees\FeeService as F; $pct = $billed > 0 ? round($collected * 100 / $billed) : 0; @endphp

<div class="card">
    <div class="card-header d-flex justify-content-between flex-wrap" style="gap:.6rem">
        <h4>Fees overview{{ $term ? ' - ' . $term->name . ' ' . $term->session?->name : '' }}</h4>
        <form method="GET" class="form-inline">
            <select name="term" class="form-control form-control-sm" onchange="this.form.submit()">
                @foreach($terms as $t)<option value="{{ $t->id }}" {{ $term?->id === $t->id ? 'selected' : '' }}>{{ $t->name }} {{ $t->session?->name }}</option>@endforeach
            </select>
        </form>
    </div>
    <div class="card-body">
        <div class="row text-center">
            <div class="col-md-3 mb-2"><div class="border rounded p-3"><small>Billed</small><div style="font-size:1.4rem"><strong>{{ F::naira($billed) }}</strong></div></div></div>
            <div class="col-md-3 mb-2"><div class="border rounded p-3"><small>Collected</small><div style="font-size:1.4rem" class="text-success"><strong>{{ F::naira($collected) }}</strong></div></div></div>
            <div class="col-md-3 mb-2"><div class="border rounded p-3"><small>Still owed</small><div style="font-size:1.4rem" class="text-danger"><strong>{{ F::naira($outstanding) }}</strong></div></div></div>
            <div class="col-md-3 mb-2"><div class="border rounded p-3"><small>Bank transfers to confirm</small>
                <div style="font-size:1.4rem"><strong>{{ $pending }}</strong></div>
                @if($pending)<a href="{{ route('fees.admin.payments') }}" class="btn btn-warning btn-sm">Review now</a>@endif</div></div>
        </div>
        <div class="progress mt-2" style="height:20px"><div class="progress-bar bg-success" style="width:{{ $pct }}%">{{ $pct }}% collected</div></div>
        <p class="mt-2 mb-0">
            <span class="badge badge-success">{{ $counts['paid'] ?? 0 }} paid</span>
            <span class="badge badge-warning">{{ $counts['partial'] ?? 0 }} part paid</span>
            <span class="badge badge-danger">{{ $counts['unpaid'] ?? 0 }} not paid</span>
            @if(!$paystackReady && $canWrite)&nbsp; <a href="{{ route('fees.admin.settings') }}">Online payment (Paystack) is not set up yet</a>@endif
        </p>
        @if(!$billed && $canWrite)<div class="alert alert-info mt-3 mb-0">Nothing has been billed for this term yet. Start with <a href="{{ route('fees.admin.structure', ['term' => $term?->id]) }}">Fee Structure</a>, then <a href="{{ route('fees.admin.invoices', ['term' => $term?->id]) }}">generate invoices</a>.</div>@endif
    </div>
</div>

<div class="row">
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h4>By class</h4></div>
            <div class="card-body table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Class</th><th>Students</th><th>Billed</th><th>Paid</th><th>Owed</th></tr></thead>
                    <tbody>
                    @forelse($byClass as $c)
                        <tr><td>{{ $c['name'] }}</td><td>{{ $c['students'] }}</td><td>{{ F::naira($c['billed']) }}</td><td>{{ F::naira($c['paid']) }}</td><td>{{ F::naira($c['billed'] - $c['paid']) }}</td></tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">No invoices yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card">
            <div class="card-header"><h4>Latest payments</h4></div>
            <div class="card-body table-responsive">
                <table class="table table-sm mb-0">
                    <thead><tr><th>Date</th><th>Student</th><th>How</th><th>Amount</th></tr></thead>
                    <tbody>
                    @forelse($recent as $p)
                        <tr><td>{{ $p->paid_at?->format('j M') }}</td><td>{{ $p->student?->name }}</td><td>{{ \App\Models\FeePayment::METHODS[$p->method] ?? $p->method }}</td><td>{{ F::naira($p->amount) }}</td></tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">No payments yet.</td></tr>
                    @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

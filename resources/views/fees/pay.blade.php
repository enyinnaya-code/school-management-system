@extends('layouts.portal')
@section('content')
@php
    use App\Services\Fees\FeeService as F;
    $owing = $invoices->flatten()->sum(fn ($i) => $i->balance);
@endphp

<div class="card">
    <div class="card-body d-flex flex-wrap align-items-center justify-content-between" style="gap:1rem">
        <div>
            <h4 class="mb-1">{{ $canPay ? 'School fees for your children' : 'My school fees' }}</h4>
            <div class="mb-0">
                @if($owing > 0)
                    You currently owe <strong>{{ F::naira($owing) }}</strong>.
                @elseif($invoices->flatten()->count())
                    <span class="text-success"><strong>All fees are paid. Thank you!</strong></span>
                @else
                    No fees have been billed yet.
                @endif
            </div>
        </div>
        @if($canPay)<a href="{{ route('fees.history') }}" class="btn btn-outline-primary">Payment history &amp; receipts</a>@endif
    </div>
</div>

@if($instructions)
<div class="alert alert-info">{!! nl2br(e($instructions)) !!}</div>
@endif

@forelse($wards as $ward)
    <div class="card">
        <div class="card-header"><h4>{{ $ward->name }} <small class="text-muted">{{ $ward->schoolClass?->name ?? '' }}</small></h4></div>
        <div class="card-body">
            @forelse(($invoices[$ward->id] ?? collect()) as $inv)
                <div class="d-flex flex-wrap align-items-center justify-content-between border rounded p-3 mb-2" style="gap:1rem">
                    <div style="min-width:200px">
                        <strong>{{ $inv->term?->name }}</strong> <small class="text-muted">{{ $inv->invoice_no }}</small>
                        <div>
                            @if($inv->status === 'paid')<span class="badge badge-success">Paid in full</span>
                            @elseif($inv->status === 'partial')<span class="badge badge-warning">Part paid</span>
                            @else<span class="badge badge-danger">Not paid</span>@endif
                            @if($inv->payments->where('status', 'pending')->where('method', 'bank_transfer')->count())
                                <span class="badge badge-info">Transfer awaiting confirmation</span>
                            @endif
                        </div>
                    </div>
                    <div class="text-right">
                        <div>Total {{ F::naira($inv->total) }} &middot; Paid {{ F::naira($inv->paid) }}</div>
                        <div style="font-size:1.15rem"><strong>{{ $inv->balance > 0 ? 'Balance ' . F::naira($inv->balance) : 'Nothing to pay' }}</strong></div>
                    </div>
                    <div>
                        @if($inv->balance > 0 && $canPay)
                            <a href="{{ route('fees.invoice', $inv) }}" class="btn btn-primary">Pay now</a>
                        @else
                            <a href="{{ route('fees.invoice', $inv) }}" class="btn btn-outline-primary">View details</a>
                        @endif
                    </div>
                </div>
            @empty
                <p class="mb-0 text-muted">No fees have been billed for {{ $ward->name }} yet. The school will bill each term; you will see it here.</p>
            @endforelse
        </div>
    </div>
@empty
    <div class="alert alert-warning">No children are linked to your account yet. Please ask the school office to link them.</div>
@endforelse
@endsection

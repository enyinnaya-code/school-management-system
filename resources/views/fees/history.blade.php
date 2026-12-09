@extends('layouts.portal')
@section('content')
@php use App\Services\Fees\FeeService as F; @endphp
<div class="card">
    <div class="card-header"><h4>Payment history</h4></div>
    <div class="card-body table-responsive">
        <table class="table table-striped mb-2">
            <thead><tr><th>Date</th><th>Child</th><th>Term</th><th>How</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($payments as $p)
                <tr>
                    <td class="text-nowrap">{{ ($p->paid_at ?? $p->created_at)->format('j M Y') }}</td>
                    <td>{{ $p->student?->name }}</td>
                    <td>{{ $p->invoice?->term?->name }}</td>
                    <td>{{ \App\Models\FeePayment::METHODS[$p->method] ?? $p->method }}</td>
                    <td>{{ F::naira($p->amount) }}</td>
                    <td>
                        @if($p->status === 'successful')<span class="badge badge-success">Confirmed</span>
                        @elseif($p->status === 'pending')<span class="badge badge-warning">Waiting</span>
                        @elseif($p->status === 'rejected')<span class="badge badge-danger">Not accepted</span>
                        @else<span class="badge badge-secondary">Did not go through</span>@endif
                    </td>
                    <td class="text-nowrap">
                        @if($p->status === 'successful')<a href="{{ route('fees.receipt', $p) }}" target="_blank" class="btn btn-sm btn-outline-primary">Receipt</a>@endif
                        <a href="{{ route('fees.invoice', $p->invoice_id) }}" class="btn btn-sm btn-outline-secondary">Invoice</a>
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">No payments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $payments->links() }}
    </div>
</div>
@endsection

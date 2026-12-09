@extends('layouts.portal')
@section('content')
@php use App\Services\Fees\FeeService as F; @endphp

<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h4>{{ $invoice->student?->name }} &middot; {{ $invoice->term?->name }}</h4>
        <a href="{{ in_array(auth()->user()->user_type, [1, 2, 6, 7, 8, 11]) ? route('fees.admin.invoices', ['term' => $invoice->term_id]) : route('fees.pay') }}" class="btn btn-secondary btn-sm">Back</a>
    </div>
    <div class="card-body">
        <div class="row">
            <div class="col-md-7">
                <p class="mb-1"><small class="text-muted">Invoice {{ $invoice->invoice_no }} &middot; {{ $invoice->schoolClass?->name }}</small></p>
                <table class="table table-sm">
                    <tbody>
                    @foreach($invoice->items as $it)
                        <tr><td>{{ $it->title }}</td><td class="text-right">{{ F::naira($it->amount) }}</td></tr>
                    @endforeach
                    <tr><td><strong>Total</strong></td><td class="text-right"><strong>{{ F::naira($invoice->total) }}</strong></td></tr>
                    <tr><td>Paid so far</td><td class="text-right text-success">{{ F::naira($invoice->paid) }}</td></tr>
                    <tr><td><strong>Balance to pay</strong></td><td class="text-right"><strong style="font-size:1.2rem">{{ F::naira($invoice->balance) }}</strong></td></tr>
                    </tbody>
                </table>
            </div>
            <div class="col-md-5 d-flex align-items-center">
                <div class="w-100 text-center">
                    @if($invoice->status === 'paid')<div class="alert alert-success mb-0"><strong>Paid in full.</strong> Thank you!</div>
                    @elseif($invoice->status === 'partial')<div class="alert alert-warning mb-0"><strong>Part paid.</strong> {{ F::naira($invoice->balance) }} left.</div>
                    @else<div class="alert alert-danger mb-0"><strong>Not paid yet.</strong></div>@endif
                </div>
            </div>
        </div>
    </div>
</div>

@if($invoice->balance > 0 && $canPay)
<div class="card">
    <div class="card-header"><h4>How would you like to pay?</h4></div>
    <div class="card-body">
        <div class="row mb-3">
            <div class="col-md-6 mb-2"><button type="button" class="btn btn-block btn-outline-primary py-3 pay-tab active-tab" data-target="#payOnline"><strong>Pay online</strong><br><small>Card, bank app or USSD (Paystack)</small></button></div>
            <div class="col-md-6 mb-2"><button type="button" class="btn btn-block btn-outline-primary py-3 pay-tab" data-target="#payTransfer"><strong>Bank transfer</strong><br><small>Pay into the school account, then upload your receipt</small></button></div>
        </div>

        {{-- ---------- online ---------- --}}
        <div id="payOnline" class="pay-panel">
            @if($paystackReady)
            <form method="POST" action="{{ route('fees.paystack', $invoice) }}">
                @csrf
                <div class="form-group" style="max-width:360px">
                    <label>How much do you want to pay now?</label>
                    <div class="input-group">
                        <div class="input-group-prepend"><span class="input-group-text">₦</span></div>
                        <input type="number" name="amount" id="onlineAmount" class="form-control form-control-lg" min="100" max="{{ $invoice->balance }}" step="0.01" value="{{ $invoice->balance }}" required>
                    </div>
                    <small class="text-muted">You may pay the full balance or part of it.</small>
                </div>
                <button class="btn btn-primary btn-lg" type="submit">Pay securely online</button>
                <p class="mt-2 mb-0"><small>You will go to Paystack's secure page, then come back here automatically. Your card details are never shown to the school.</small></p>
            </form>
            @else
                <div class="alert alert-warning mb-0">Online payment is not available yet. Please use bank transfer.</div>
            @endif
        </div>

        {{-- ---------- bank transfer ---------- --}}
        <div id="payTransfer" class="pay-panel" style="display:none">
            <h6>Step 1: Transfer the money to the school</h6>
            @forelse($banks as $b)
                <div class="border rounded p-3 mb-2 d-flex flex-wrap align-items-center justify-content-between" style="gap:.6rem">
                    <div>
                        <strong>{{ $b['bank'] ?? '' }}</strong><br>
                        {{ $b['name'] ?? '' }}<br>
                        <span style="font-size:1.25rem;letter-spacing:.05em"><strong>{{ $b['number'] }}</strong></span>
                    </div>
                    <button type="button" class="btn btn-outline-primary btn-sm copy-acct" data-text="{{ $b['number'] }}">Copy account number</button>
                </div>
            @empty
                <div class="alert alert-warning">The school has not added its bank details yet. Please contact the school office.</div>
            @endforelse
            @if($instructions)<p><small>{!! nl2br(e($instructions)) !!}</small></p>@endif

            <h6 class="mt-3">Step 2: Tell us about it and upload your receipt</h6>
            <form method="POST" action="{{ route('fees.transfer', $invoice) }}" enctype="multipart/form-data">
                @csrf
                <div class="row">
                    <div class="form-group col-md-4"><label>Amount you sent (₦)</label><input type="number" name="amount" class="form-control" min="1" max="{{ $invoice->balance }}" step="0.01" value="{{ old('amount', $invoice->balance) }}" required></div>
                    <div class="form-group col-md-4"><label>Date of transfer</label><input type="date" name="transfer_date" class="form-control" max="{{ date('Y-m-d') }}" value="{{ old('transfer_date', date('Y-m-d')) }}" required></div>
                    <div class="form-group col-md-4"><label>The bank you sent it from</label><input name="bank_name" class="form-control" placeholder="e.g. GTBank" value="{{ old('bank_name') }}" required></div>
                    <div class="form-group col-md-6"><label>Name on the account you sent from</label><input name="depositor_name" class="form-control" value="{{ old('depositor_name', auth()->user()->name) }}" required></div>
                    <div class="form-group col-md-6"><label>Note (optional)</label><input name="note" class="form-control" maxlength="500" value="{{ old('note') }}" placeholder="Anything we should know"></div>
                    <div class="form-group col-md-12">
                        <label>Proof of payment <small class="text-muted">(a photo, screenshot or PDF of the bank receipt, up to 5 MB)</small></label>
                        <input type="file" name="proof" class="form-control-file" accept=".jpg,.jpeg,.png,.pdf,image/*,application/pdf" required>
                    </div>
                </div>
                <button class="btn btn-primary btn-lg" type="submit">Send proof of payment</button>
                <p class="mt-2 mb-0"><small>The school checks it, usually within one working day. You will see the result on this page.</small></p>
            </form>
        </div>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><h4>Payments on this invoice</h4></div>
    <div class="card-body table-responsive">
        <table class="table table-striped mb-0">
            <thead><tr><th>Date</th><th>How</th><th>Amount</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($invoice->payments as $p)
                <tr>
                    <td class="text-nowrap">{{ ($p->paid_at ?? $p->created_at)->format('j M Y, g:i a') }}</td>
                    <td>{{ \App\Models\FeePayment::METHODS[$p->method] ?? $p->method }}<div><small class="text-muted">{{ $p->reference }}</small></div></td>
                    <td>{{ F::naira($p->amount) }}</td>
                    <td>
                        @if($p->status === 'successful')<span class="badge badge-success">Confirmed</span>
                        @elseif($p->status === 'pending')<span class="badge badge-warning">{{ $p->method === 'bank_transfer' ? 'Waiting for the school to confirm' : 'Waiting for the bank' }}</span>
                        @elseif($p->status === 'rejected')<span class="badge badge-danger">Not accepted</span><div><small>{{ $p->review_note }}</small></div>
                        @else<span class="badge badge-secondary">Did not go through</span>@endif
                    </td>
                    <td class="text-nowrap">
                        @if($p->status === 'successful')<a href="{{ route('fees.receipt', $p) }}" target="_blank" class="btn btn-sm btn-outline-primary">Receipt</a>@endif
                        @if($p->proof_path)<a href="{{ route('fees.proof', $p) }}" class="btn btn-sm btn-outline-secondary">Proof</a>@endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="5" class="text-center text-muted">No payments yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('.pay-tab').on('click', function () {
            $('.pay-tab').removeClass('active-tab btn-primary').addClass('btn-outline-primary');
            $(this).addClass('active-tab btn-primary').removeClass('btn-outline-primary');
            $('.pay-panel').hide(); $($(this).data('target')).show();
        });
        $('.pay-tab.active-tab').trigger('click');
        @if($errors->has('proof') || old('bank_name') || $errors->has('transfer_date') || $errors->has('depositor_name'))
            $('.pay-tab[data-target="#payTransfer"]').trigger('click');
        @endif
        $('.copy-acct').on('click', function () {
            var b = this, t = $(b).data('text'), done = function () { $(b).text('Copied!'); setTimeout(function () { $(b).text('Copy account number'); }, 1500); };
            if (navigator.clipboard) { navigator.clipboard.writeText(t).then(done); } else { var x = $('<input>').val(t).appendTo('body').select(); document.execCommand('copy'); x.remove(); done(); }
        });
    });
</script>
@endpush

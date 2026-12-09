@extends('layouts.portal')
@section('content')
@php use App\Services\Fees\FeeService as F; @endphp

@if($canWrite)
<div class="card">
    <div class="card-header"><h4>Bill students for a term</h4></div>
    <div class="card-body">
        <form method="POST" action="{{ route('fees.admin.invoices.generate') }}">
            @csrf
            <div class="row">
                <div class="form-group col-md-3"><label>Term</label>
                    <select name="term_id" class="form-control">
                        @foreach($terms as $t)<option value="{{ $t->id }}" {{ $term?->id === $t->id ? 'selected' : '' }}>{{ $t->name }} {{ $t->session?->name }}</option>@endforeach
                    </select></div>
                <div class="form-group col-md-6"><label>Classes <small class="text-muted">(leave empty for every class)</small></label>
                    <select name="class_ids[]" class="form-control" multiple size="4">
                        @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select></div>
                <div class="form-group col-md-3 d-flex align-items-end">
                    <button class="btn btn-primary btn-block" data-confirm-title="Generate invoices" data-confirm="Create fee invoices for the chosen term and classes? Students who were already billed are not billed twice." data-confirm-yes="Yes, generate" data-confirm-type="primary">Generate invoices</button>
                </div>
            </div>
            <small class="text-muted">Safe to repeat: each student is billed once per term. Unpaid invoices are updated if the fee structure changed.</small>
        </form>
    </div>
</div>
@endif

<div class="card">
    <div class="card-header"><h4>Invoices - {{ $term?->name }} {{ $term?->session?->name }}</h4></div>
    <div class="card-body">
        <form method="GET" class="form-inline mb-3" style="gap:.5rem">
            <select name="term" class="form-control form-control-sm">@foreach($terms as $t)<option value="{{ $t->id }}" {{ $term?->id === $t->id ? 'selected' : '' }}>{{ $t->name }} {{ $t->session?->name }}</option>@endforeach</select>
            <select name="class" class="form-control form-control-sm"><option value="">All classes</option>@foreach($classes as $c)<option value="{{ $c->id }}" {{ request('class') == $c->id ? 'selected' : '' }}>{{ $c->name }}</option>@endforeach</select>
            <select name="status" class="form-control form-control-sm"><option value="">Any status</option>@foreach(['unpaid' => 'Not paid', 'partial' => 'Part paid', 'paid' => 'Paid'] as $k => $l)<option value="{{ $k }}" {{ request('status') === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach</select>
            <input name="q" class="form-control form-control-sm" placeholder="student name or admission no." value="{{ request('q') }}">
            <button class="btn btn-sm btn-primary">Filter</button>
        </form>

        <div class="table-responsive">
        <table class="table table-striped mb-2">
            <thead><tr><th>Student</th><th>Class</th><th class="text-right">Total</th><th class="text-right">Paid</th><th class="text-right">Balance</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($invoices as $i)
                <tr>
                    <td>{{ $i->student?->name }}<div><small class="text-muted">{{ $i->invoice_no }}</small></div></td>
                    <td>{{ $i->schoolClass?->name }}</td>
                    <td class="text-right">{{ F::naira($i->total) }}</td>
                    <td class="text-right">{{ F::naira($i->paid) }}</td>
                    <td class="text-right"><strong>{{ F::naira($i->balance) }}</strong></td>
                    <td>@if($i->status === 'paid')<span class="badge badge-success">Paid</span>@elseif($i->status === 'partial')<span class="badge badge-warning">Part paid</span>@else<span class="badge badge-danger">Not paid</span>@endif</td>
                    <td class="text-nowrap">
                        <a href="{{ route('fees.invoice', $i) }}" class="btn btn-sm btn-outline-primary">View</a>
                        @if($canWrite && $i->balance > 0)
                            <button type="button" class="btn btn-sm btn-success record-btn" data-url="{{ route('fees.admin.invoices.record', $i) }}" data-name="{{ $i->student?->name }}" data-balance="{{ $i->balance }}">Record payment</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">No invoices found.</td></tr>
            @endforelse
            </tbody>
        </table>
        </div>
        {{ $invoices->links() }}
    </div>
</div>

<div class="modal fade" id="recordModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" class="modal-content" id="recordForm">
            @csrf
            <div class="modal-header"><h5 class="modal-title">Record a payment</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <p>Payment received at the school for <strong id="recName"></strong>.</p>
                <div class="form-group"><label>Amount (₦)</label><input type="number" name="amount" id="recAmount" class="form-control" min="1" step="0.01" required></div>
                <div class="form-group"><label>How was it paid?</label>
                    <select name="method" class="form-control"><option value="cash">Cash / POS at the school</option><option value="bank_transfer">Bank transfer (already confirmed)</option></select></div>
                <div class="form-group mb-0"><label>Note (optional)</label><input name="note" class="form-control" maxlength="300"></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Save payment</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('.record-btn').on('click', function () {
            $('#recordForm').attr('action', $(this).data('url'));
            $('#recName').text($(this).data('name'));
            $('#recAmount').attr('max', $(this).data('balance')).val($(this).data('balance'));
            $('#recordModal').modal('show');
        });
    });
</script>
@endpush

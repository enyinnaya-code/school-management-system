@extends('layouts.portal')
@section('content')
@php use App\Services\Fees\FeeService as F; @endphp

<div class="card">
    <div class="card-header d-flex justify-content-between flex-wrap" style="gap:.6rem">
        <h4>Payments</h4>
        <div class="btn-group">
            @foreach(['pending' => 'Awaiting confirmation' . ($pendingCount ? " ($pendingCount)" : ''), 'successful' => 'Confirmed', 'rejected' => 'Declined', 'failed' => 'Failed online', 'all' => 'All'] as $k => $l)
                <a href="{{ route('fees.admin.payments', ['status' => $k]) }}" class="btn btn-sm {{ $status === $k ? 'btn-primary' : 'btn-outline-primary' }}">{{ $l }}</a>
            @endforeach
        </div>
    </div>
    <div class="card-body table-responsive">
        <table class="table table-striped mb-2">
            <thead><tr><th>Date</th><th>Student</th><th>How</th><th>Amount</th><th>Details</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($payments as $p)
                <tr>
                    <td class="text-nowrap">{{ ($p->paid_at ?? $p->created_at)->format('j M Y, g:i a') }}</td>
                    <td>{{ $p->student?->name }}<div><small class="text-muted">{{ $p->invoice?->term?->name }} &middot; by {{ $p->payer?->name ?? 'office' }}</small></div></td>
                    <td>{{ \App\Models\FeePayment::METHODS[$p->method] ?? $p->method }}<div><small class="text-muted">{{ $p->reference }}</small></div></td>
                    <td><strong>{{ F::naira($p->amount) }}</strong></td>
                    <td><small>
                        @if($p->method === 'bank_transfer' && $p->depositor_name)From {{ $p->depositor_name }} ({{ $p->bank_name }}), sent {{ $p->transfer_date?->format('j M Y') }}@endif
                        @if($p->note)<br>{{ $p->note }}@endif
                        @if($p->review_note)<br><em>{{ $p->review_note }}</em>@endif
                    </small></td>
                    <td>@if($p->status === 'successful')<span class="badge badge-success">Confirmed</span>@elseif($p->status === 'pending')<span class="badge badge-warning">Waiting</span>@elseif($p->status === 'rejected')<span class="badge badge-danger">Declined</span>@else<span class="badge badge-secondary">Failed</span>@endif</td>
                    <td class="text-nowrap">
                        @if($p->proof_path)<a href="{{ route('fees.proof', $p) }}" target="_blank" class="btn btn-sm btn-outline-secondary">View proof</a>@endif
                        @if($p->status === 'successful')<a href="{{ route('fees.receipt', $p) }}" target="_blank" class="btn btn-sm btn-outline-primary">Receipt</a>@endif
                        @if($canWrite && $p->status === 'pending' && $p->method === 'bank_transfer')
                            <button type="button" class="btn btn-sm btn-success approve-btn" data-url="{{ route('fees.admin.payments.review', $p) }}" data-name="{{ $p->student?->name }}" data-amount="{{ $p->amount }}" data-max="{{ $p->invoice?->balance }}">Confirm</button>
                            <button type="button" class="btn btn-sm btn-danger reject-btn" data-url="{{ route('fees.admin.payments.review', $p) }}" data-name="{{ $p->student?->name }}">Decline</button>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="7" class="text-center text-muted">{{ $status === 'pending' ? 'No bank transfers are waiting for you. Well done!' : 'Nothing here.' }}</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $payments->links() }}
    </div>
</div>

<div class="modal fade" id="approveModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" class="modal-content" id="approveForm">
            @csrf <input type="hidden" name="decision" value="approve">
            <div class="modal-header"><h5 class="modal-title">Confirm bank transfer</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <p>Check the proof against your bank statement, then confirm the amount you actually received for <strong id="apName"></strong>.</p>
                <div class="form-group mb-0"><label>Amount received (₦)</label><input type="number" name="amount" id="apAmount" class="form-control" min="1" step="0.01" required></div>
                <small class="text-muted">The parent gets a receipt by email and SMS (if those are set up).</small>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-success">Yes, confirm payment</button></div>
        </form>
    </div>
</div>
<div class="modal fade" id="rejectModal" tabindex="-1" role="dialog">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <form method="POST" class="modal-content" id="rejectForm">
            @csrf <input type="hidden" name="decision" value="reject">
            <div class="modal-header"><h5 class="modal-title">Decline this payment</h5><button type="button" class="close" data-dismiss="modal"><span>&times;</span></button></div>
            <div class="modal-body">
                <p>Tell the parent of <strong id="rjName"></strong> why it was not accepted.</p>
                <div class="form-group mb-0"><label>Reason</label><textarea name="review_note" class="form-control" rows="3" maxlength="300" required placeholder="e.g. The receipt is not clear, or the money has not reached our account"></textarea></div>
            </div>
            <div class="modal-footer"><button type="button" class="btn btn-secondary" data-dismiss="modal">Cancel</button><button type="submit" class="btn btn-danger">Decline payment</button></div>
        </form>
    </div>
</div>
@endsection

@push('scripts')
<script>
    $(function () {
        $('.approve-btn').on('click', function () {
            $('#approveForm').attr('action', $(this).data('url'));
            $('#apName').text($(this).data('name'));
            $('#apAmount').attr('max', $(this).data('max')).val($(this).data('amount'));
            $('#approveModal').modal('show');
        });
        $('.reject-btn').on('click', function () {
            $('#rejectForm').attr('action', $(this).data('url'));
            $('#rjName').text($(this).data('name'));
            $('#rejectModal').modal('show');
        });
    });
</script>
@endpush

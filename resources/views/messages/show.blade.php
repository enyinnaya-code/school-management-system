@extends('layouts.portal')
@section('content')
<div class="card">
    <div class="card-header d-flex justify-content-between">
        <h4>{{ $b->subject ?: 'Message' }}</h4>
        <a href="{{ route('messages.index') }}" class="btn btn-secondary btn-sm">All messages</a>
    </div>
    <div class="card-body">
        <p class="mb-2">{!! nl2br(e($b->body)) !!}</p>
        <p class="mb-3">
            <small>To: <strong>{{ \App\Models\Broadcast::AUDIENCES[$b->audience] ?? $b->audience }}</strong>
                @if($b->class_ids) ({{ \App\Models\SchoolClass::whereIn('id', $b->class_ids)->pluck('name')->implode(', ') }}) @endif
                &middot; Sent by {{ $b->creator?->name ?? '-' }} &middot; {{ $b->created_at->format('j M Y, g:i a') }}</small>
        </p>

        @if($b->total > 0)
        <div class="progress mb-2" style="height:22px"><div class="progress-bar" id="bar" style="width:0%">0%</div></div>
        <p id="statusLine" class="mb-3">Starting...</p>

        <div class="row text-center mb-2" id="stats">
            @if($b->wants('email'))
            <div class="col-md-6"><div class="border rounded p-2">
                <strong>Email</strong><br>
                <span class="text-success"><strong id="es">0</strong> sent</span> &middot;
                <span class="text-danger"><strong id="ef">0</strong> failed</span> &middot;
                <span><strong id="ek">0</strong> skipped</span>
            </div></div>
            @endif
            @if($b->wants('sms'))
            <div class="col-md-6"><div class="border rounded p-2">
                <strong>SMS</strong><br>
                <span class="text-success"><strong id="ss">0</strong> sent</span> &middot;
                <span class="text-danger"><strong id="sf">0</strong> failed</span> &middot;
                <span><strong id="sk">0</strong> skipped</span>
            </div></div>
            @endif
        </div>

        <form method="POST" action="{{ route('messages.retry', $b) }}" id="retryForm" style="display:none" class="mt-3">
            @csrf
            <button class="btn btn-warning btn-sm">Try the failed ones again</button>
            <small class="ml-2">Anyone who already received it will not get it twice.</small>
        </form>
        @else
        <div class="alert alert-info mb-0">{{ $b->wants('portal') ? 'This was posted as a portal announcement.' : 'Nobody matched this audience, so nothing was sent.' }}</div>
        @endif
    </div>
</div>

@if($b->total > 0)
<div class="card">
    <div class="card-header"><h4>Who received it</h4></div>
    <div class="card-body table-responsive">
        <table class="table table-striped mb-2">
            <thead><tr><th>Name</th><th>Type</th>@if($b->wants('email'))<th>Email</th>@endif @if($b->wants('sms'))<th>SMS</th>@endif</tr></thead>
            <tbody>
            @foreach($recipients as $r)
                <tr>
                    <td>{{ $r->name ?: '-' }}</td>
                    <td>{{ ucfirst($r->kind) }}</td>
                    @if($b->wants('email'))
                    <td>@include('messages._status', ['status' => $r->email_status, 'error' => $r->email_error, 'to' => $r->email])</td>
                    @endif
                    @if($b->wants('sms'))
                    <td>@include('messages._status', ['status' => $r->sms_status, 'error' => $r->sms_error, 'to' => $r->phone])</td>
                    @endif
                </tr>
            @endforeach
            </tbody>
        </table>
        {{ $recipients->links() }}
    </div>
</div>
@endif
@endsection

@push('scripts')
@if($b->total > 0)
<script>
    $(function () {
        var processUrl = '{{ route('messages.process', $b) }}';
        var token = $('meta[name=csrf-token]').attr('content');

        function show(p) {
            var pct = p.total ? Math.round(p.done * 100 / p.total) : 100;
            $('#bar').css('width', pct + '%').text(pct + '%');
            $('#es').text(p.email_sent); $('#ef').text(p.email_failed); $('#ek').text(p.email_skipped);
            $('#ss').text(p.sms_sent); $('#sf').text(p.sms_failed); $('#sk').text(p.sms_skipped);
            if (p.status === 'done') {
                $('#statusLine').html('<strong>Finished.</strong> ' + p.done + ' of ' + p.total + ' people handled.');
                if (p.email_failed + p.sms_failed > 0) { $('#retryForm').show(); }
            } else {
                $('#statusLine').text('Sending in batches of ' + (p.batch_size || '') + '... ' + p.done + ' of ' + p.total + ' done.' + (p.wait ? ' Next batch in ' + p.wait + 's.' : '') + ' Please keep this page open.');
            }
        }

        function step() {
            $.ajax({url: processUrl, method: 'POST', headers: {'X-CSRF-TOKEN': token}, dataType: 'json'})
                .done(function (p) { show(p); if (p.status !== 'done') { setTimeout(step, Math.max(250, (p.wait || 0) * 1000 + 300)); } else { setTimeout(function () { location.reload(); }, 1200); } })
                .fail(function () { $('#statusLine').html('<span class="text-danger">Lost connection. Reload this page to continue sending.</span>'); });
        }

        @if($b->status === 'done')
            show(@json($progress));
        @else
            show(@json($progress)); step();
        @endif
    });
</script>
@endif
@endpush

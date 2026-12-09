@if($status === 'sent')
    <span class="badge badge-success">Sent</span> <small>{{ $to }}</small>
@elseif($status === 'failed')
    <span class="badge badge-danger">Failed</span> <small>{{ $error }}</small>
@elseif($status === 'skipped')
    <span class="badge badge-secondary">Skipped</span> <small>{{ $error }}</small>
@else
    <span class="badge badge-warning">Waiting</span>
@endif

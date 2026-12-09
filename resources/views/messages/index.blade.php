@extends('layouts.portal')
@section('content')
<div class="card">
    <div class="card-header"><h4>Sent messages</h4></div>
    <div class="card-body table-responsive">
        <table class="table table-striped mb-2">
            <thead><tr><th>When</th><th>Message</th><th>To</th><th>Sent by</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($broadcasts as $b)
                <tr>
                    <td class="text-nowrap">{{ $b->created_at->format('j M Y, g:i a') }}</td>
                    <td><strong>{{ $b->subject ?: \Illuminate\Support\Str::limit(strip_tags($b->body), 40) }}</strong>
                        <div><small>
                            @foreach($b->channels as $c)<span class="badge badge-secondary">{{ ['email' => 'Email', 'sms' => 'SMS', 'portal' => 'Portal'][$c] }}</span>@endforeach
                        </small></div></td>
                    <td>{{ \App\Models\Broadcast::AUDIENCES[$b->audience] ?? $b->audience }}<div><small>{{ $b->total }} people</small></div></td>
                    <td>{{ $b->creator?->name ?? '-' }}</td>
                    <td>
                        @if($b->status === 'done')<span class="badge badge-success">Done</span>
                        @else<span class="badge badge-warning">{{ ucfirst($b->status) }}</span>@endif
                    </td>
                    <td><a href="{{ route('messages.show', $b) }}" class="btn btn-sm btn-primary">Details</a></td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center">No messages yet. Use "Send a message" to write your first one.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $broadcasts->links() }}
    </div>
</div>
@endsection

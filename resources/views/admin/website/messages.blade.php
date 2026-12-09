@extends('admin.website.layout')
@section('body')
<div class="card">
    <div class="card-header"><h4>Contact messages</h4></div>
    <div class="card-body">
        @forelse($messages as $m)
            <div class="border rounded p-3 mb-3 {{ $m->is_read ? '' : 'bg-light' }}">
                <div class="d-flex justify-content-between">
                    <div>
                        <strong>{{ $m->subject }}</strong>
                        @unless($m->is_read)<span class="badge badge-primary ml-1">New</span>@endunless
                        <div class="text-muted small">{{ $m->name }} &middot; <a href="mailto:{{ $m->email }}">{{ $m->email }}</a>@if($m->phone) &middot; {{ $m->phone }}@endif &middot; {{ $m->created_at->format('j M Y, g:i a') }}</div>
                    </div>
                    <div class="text-nowrap">
                        @unless($m->is_read)
                        <form method="POST" action="{{ route('admin.site.messages.read', $m) }}" class="d-inline">@csrf<button class="btn btn-sm btn-outline-primary">Mark read</button></form>
                        @endunless
                        <form method="POST" action="{{ route('admin.site.messages.delete', $m) }}" class="d-inline" onsubmit="return confirm('Delete this message?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger">Delete</button></form>
                    </div>
                </div>
                <p class="mt-2 mb-0">{!! nl2br(e($m->message)) !!}</p>
            </div>
        @empty
            <p class="text-muted mb-0">No messages yet.</p>
        @endforelse
        {{ $messages->links() }}
    </div>
</div>
@endsection

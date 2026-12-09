@extends('website.layout')
@section('title', 'Events')
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-10-track-sports.jpg') }}')"><div class="wrap"><h1>School Calendar</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / Events</div></div></div>
<section class="sec">
    <div class="wrap cols wide">
        <div>
            <div class="sec-head"><h2>Upcoming Events</h2></div>
            @forelse($upcoming as $e)
                <div class="event">
                    <div class="d"><b>{{ $e->start_date->format('j') }}</b><small>{{ $e->start_date->format('M Y') }}</small></div>
                    <div>
                        <h4>{{ $e->title }}</h4>
                        <p>{{ $e->start_date->format('l, j F Y') }}@unless($e->is_all_day) at {{ $e->start_date->format('g:i a') }}@endunless @if($e->end_date && !$e->end_date->isSameDay($e->start_date))&ndash; {{ $e->end_date->format('j F Y') }}@endif</p>
                        @if($e->description)<p style="margin-top:.3rem">{{ $e->description }}</p>@endif
                    </div>
                </div>
            @empty
                <div class="empty">No upcoming events right now.</div>
            @endforelse
        </div>
        <div>
            <div class="side">
                <h4>Recent events</h4>
                @forelse($past as $e)<a>{{ $e->title }}<br><small style="color:var(--muted)">{{ $e->start_date->format('j M Y') }}</small></a>@empty<a>None yet</a>@endforelse
            </div>
        </div>
    </div>
</section>
@endsection

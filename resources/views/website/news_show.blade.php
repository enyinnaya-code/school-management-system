@extends('website.layout')
@section('title', $post->headline)
@section('description', \Illuminate\Support\Str::limit($post->plain, 150))
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-01-classroom-lesson.jpg') }}')"><div class="wrap"><h1>School News</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / <a href="{{ route('site.news') }}">News</a> / {{ $post->created_at->format('j F Y') }}</div></div></div>
<section class="sec">
    <div class="wrap cols wide">
        <article class="prose">
            <h2 style="margin-bottom:1rem">{{ $post->headline }}</h2>
            {!! strip_tags($post->content, '<p><br><b><strong><i><em><u><ul><ol><li><a>') !!}
            <p style="margin-top:1.6rem"><a class="btn navy" href="{{ route('site.news') }}">&laquo; Back to news</a></p>
        </article>
        <div class="side">
            <h4>More news</h4>
            @forelse($more as $m)<a href="{{ route('site.news.show', $m) }}">{{ $m->headline }}<br><small style="color:var(--muted)">{{ $m->created_at->format('j M Y') }}</small></a>
            @empty<a>No other posts</a>@endforelse
        </div>
    </div>
</section>
@endsection

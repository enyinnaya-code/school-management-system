@extends('website.layout')
@section('title', 'News')
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-05-secondary-class.jpg') }}')"><div class="wrap"><h1>School News</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / News</div></div></div>
<section class="sec">
    <div class="wrap">
        @if($posts->count())
        <div class="cards">
            @foreach($posts as $p)
            <div class="card">
                <div class="body">
                    <div class="date">{{ $p->created_at->format('j F Y') }}</div>
                    <h3><a href="{{ route('site.news.show', $p) }}">{{ $p->headline }}</a></h3>
                    <p>{{ \Illuminate\Support\Str::limit($p->plain, 160) }}</p>
                </div>
            </div>
            @endforeach
        </div>
        {{ $posts->links('website.pagination') }}
        @else
            <div class="empty">No news has been published yet. Please check back soon.</div>
        @endif
    </div>
</section>
@endsection

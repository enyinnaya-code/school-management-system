@extends('website.layout')
@section('title', 'Gallery')
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-06-students-laptops.jpg') }}')"><div class="wrap"><h1>Photo Gallery</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / Gallery</div></div></div>
<section class="sec">
    <div class="wrap">
        @if($photos->count())
        <div class="gal">
            @foreach($photos as $p)
                <a href="{{ asset($p->image) }}" target="_blank" title="{{ $p->caption }}"><img src="{{ asset($p->image) }}" alt="{{ $p->caption }}" loading="lazy"></a>
            @endforeach
        </div>
        {{ $photos->links('website.pagination') }}
        @else
            <div class="empty">Photos will appear here soon.</div>
        @endif
    </div>
</section>
@endsection

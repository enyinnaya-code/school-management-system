@extends('website.layout')
@section('title', 'Student Life')
@section('description', 'Student life at ' . school_name() . ': moral formation, social and emotional intelligence, digital skills and craft, music and sports.')
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-11-primary-uniform.jpg') }}')"><div class="wrap"><h1>Student Life</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / Student Life</div></div></div>

<section class="sec reveal">
    <div class="wrap cols wide">
        <div class="prose">
            <span class="eyebrow">Beyond the classroom</span>
            <h2 style="margin-bottom:1rem">Learning that shapes the whole child</h2>
            <p>At {{ school_name() }}, school is more than lessons. Alongside strong academics, every child grows in character, confidence and creativity, supported by caring teachers and a community built on respect.</p>
            <p>Our programme gives students many ways to discover what they enjoy, to work in teams, to lead, and to serve others.</p>
        </div>
        <img class="photo" src="{{ asset('uploads/site/demo-09-happy-pupils.jpg') }}" alt="Pupils in class" style="max-height:340px">
    </div>
</section>

<section class="sec alt reveal">
    <div class="wrap">
        <div class="sec-title"><span class="eyebrow">What students experience</span><h2>Five strands of school life</h2></div>
        <div class="pillars">
            <div class="pillar"><svg class="ic"><use href="#i-heart"/></svg><h3>Moral Formation</h3><p>Daily habits of honesty, discipline, respect and service, rooted in Christian values.</p></div>
            <div class="pillar"><svg class="ic"><use href="#i-users"/></svg><h3>Social &amp; Emotional Growth</h3><p>Guidance and pastoral care that build confidence, empathy and good friendships.</p></div>
            <div class="pillar"><svg class="ic"><use href="#i-monitor"/></svg><h3>Digital Skills</h3><p>Computer studies so every student is comfortable and responsible with technology.</p></div>
            <div class="pillar"><svg class="ic"><use href="#i-craft"/></svg><h3>Craft &amp; Creativity</h3><p>Hands-on making and the creative arts that develop patience and imagination.</p></div>
            <div class="pillar"><svg class="ic"><use href="#i-music"/></svg><h3>Music &amp; Sports</h3><p>Choir, instruments and team games for health, teamwork and enjoyment.</p></div>
        </div>
    </div>
</section>

<section class="sec reveal">
    <div class="wrap cols">
        <div class="prose">
            <span class="eyebrow">Care and support</span>
            <h2 style="margin-bottom:1rem">A caring school community</h2>
            <ul>
                <li>Form teachers who know each child by name.</li>
                <li>Regular communication with parents through the school portal: attendance, timetables and termly report cards.</li>
                <li>A school library to build the habit of reading.</li>
                <li>Guidance for students at every stage, including the move to senior secondary.</li>
            </ul>
            <p style="margin-top:1rem"><a href="{{ route('site.events') }}" class="btn navy">See the school calendar</a></p>
        </div>
        <div>
            <div class="gal" style="grid-template-columns:repeat(2,1fr)">
                @foreach($photos->take(4) as $ph)<a href="{{ route('site.gallery') }}"><img src="{{ asset($ph->image) }}" alt="{{ $ph->caption }}" loading="lazy"></a>@endforeach
            </div>
        </div>
    </div>
</section>

<section class="enrol">
    <div class="wrap"><h2>Come and be part of it</h2><p>Admission is open. Apply online or contact the school office.</p><a href="{{ route('site.admissions') }}#apply" class="btn">Apply now</a></div>
</section>
@endsection

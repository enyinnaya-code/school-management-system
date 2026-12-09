@extends('website.layout')
@section('title', 'About Us')
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-03-secondary-student.jpg') }}')"><div class="wrap"><h1>About Us</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / About Us</div></div></div>

<section class="sec" id="story">
    <div class="wrap cols wide">
        <div class="prose">
            <h2 style="margin-bottom:1rem">Our Story</h2>
            @if($site['history'])
                {!! nl2br(e($site['history'])) !!}
            @else
                <p>{{ school_name() }} was founded to give children a sound education built on strong values. Over the years the school has grown into a community of students, parents, teachers and alumni united by a common commitment to excellence.</p>
                <p>Our history, founders and milestones can be added from the portal under Website &rarr; Settings.</p>
            @endif
        </div>
        <div>
            <img class="photo" src="{{ asset('uploads/site/demo-05-secondary-class.jpg') }}" alt="Our students" style="margin-bottom:1.2rem">
            <div class="side">
            <h4>On this page</h4>
            <a href="#story">Our Story</a><a href="#principal">Principal's Message</a><a href="#mission">Mission &amp; Values</a>
            </div>
        </div>
    </div>
</section>

<section class="sec alt" id="principal">
    <div class="wrap cols">
        <div>
            @if($site['principal_photo'])<img src="{{ asset($site['principal_photo']) }}" alt="Principal" style="border:1px solid var(--line);width:100%;max-height:460px;object-fit:cover">
            @else<img class="photo" src="{{ asset('uploads/site/demo-12-friends.jpg') }}" alt="Our pupils" style="max-height:460px">@endif
        </div>
        <div class="prose">
            <h2 style="margin-bottom:1rem">Principal's Message</h2>
            @if($site['principal_message']){!! nl2br(e($site['principal_message'])) !!}
            @else<p>Welcome to {{ school_name() }}. We believe every child can achieve great things when they are known, challenged and supported. Thank you for considering our school.</p>@endif
            @if($site['principal_name'])<p class="sign" style="margin-top:1rem">{{ $site['principal_name'] }}<br><small style="font-weight:400;color:var(--muted)">Principal</small></p>@endif
        </div>
    </div>
</section>

<section class="sec" id="mission">
    <div class="wrap">
        <div class="sec-head"><h2>Mission, Vision &amp; Values</h2></div>
        <div class="cards" style="margin-bottom:2rem">
            <div class="card plain c2"><h3>Our Mission</h3><p>{{ $site['mission'] }}</p></div>
            <div class="card plain c5"><h3>Our Vision</h3><p>{{ $site['vision'] }}</p></div>
            <div class="card plain c4"><h3>Our Motto</h3><p>{{ $site['tagline'] }}</p></div>
        </div>
        <div class="cards four">
            <div class="card plain c1"><h3>Moral Formation</h3><p>Honesty, discipline and respect rooted in Christian values.</p></div>
            <div class="card plain c2"><h3>Excellence</h3><p>High standards in learning and conduct.</p></div>
            <div class="card plain c3"><h3>Emotional Intelligence</h3><p>Confidence, empathy and healthy relationships.</p></div>
            <div class="card plain c4"><h3>Service</h3><p>Using our gifts for the good of others.</p></div>
        </div>
    </div>
</section>
@endsection

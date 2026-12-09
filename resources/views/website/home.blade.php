@extends('website.layout')
@section('title', 'Home')
@section('content')

@php
    $slides = [
        ['tag' => 'Admission in progress', 'title' => $site['hero_title'], 'text' => $site['hero_text'],
         'img' => $site['hero_image'] ?: 'uploads/site/demo-01-classroom-lesson.jpg',
         'a' => ['Apply Now', route('site.admissions') . '#apply'], 'b' => ['About Us', route('site.about')]],
        ['tag' => 'Pre-Nursery · Nursery · Primary', 'title' => 'A joyful start to learning',
         'text' => 'Warm, caring early years and a strong primary foundation in literacy, numeracy and character.',
         'img' => 'uploads/site/demo-12-friends.jpg',
         'a' => ['Explore Academics', route('site.academics')], 'b' => ['Apply Now', route('site.admissions') . '#apply']],
        ['tag' => 'JSS 1 – SS 3', 'title' => 'Ready for the next step',
         'text' => 'A broad secondary curriculum, quality moral formation and digital skills for confident young adults.',
         'img' => 'uploads/site/demo-05-secondary-class.jpg',
         'a' => ['Student Life', route('site.life')], 'b' => ['Apply Now', route('site.admissions') . '#apply']],
    ];
@endphp

<section class="slider" id="slider" aria-label="Featured">
    @foreach($slides as $i => $sl)
    <div class="hero {{ $i === 0 ? 'on' : '' }}">
        <div class="txt">
            <span class="tag">{{ $sl['tag'] }}</span>
            <h1>{{ $sl['title'] }}</h1>
            <p>{{ $sl['text'] }}</p>
            <div>
                <a href="{{ $sl['a'][1] }}" class="btn">{{ $sl['a'][0] }}</a>
                <a href="{{ $sl['b'][1] }}" class="btn line">{{ $sl['b'][0] }}</a>
            </div>
        </div>
        <div class="pic" style="background-image:url('{{ asset($sl['img']) }}')"></div>
    </div>
    @endforeach
    <button class="slider-arrow prev" aria-label="Previous slide" type="button"><svg class="ic"><use href="#i-left"/></svg></button>
    <button class="slider-arrow next" aria-label="Next slide" type="button"><svg class="ic"><use href="#i-right"/></svg></button>
    <div class="slider-ctl">@foreach($slides as $i => $sl)<button type="button" class="{{ $i === 0 ? 'on' : '' }}" aria-label="Slide {{ $i + 1 }}"></button>@endforeach</div>
</section>

<div class="glance links">
    <div class="wrap">
        <a class="g" href="{{ route('site.admissions') }}#apply"><svg class="ic"><use href="#i-file"/></svg><div><b>Apply for Admission</b><span>Start your application online</span></div></a>
        <a class="g" href="{{ route('site.academics') }}"><svg class="ic"><use href="#i-book"/></svg><div><b>Academics</b><span>Our sections, classes and subjects</span></div></a>
        <a class="g" href="{{ route('site.events') }}"><svg class="ic"><use href="#i-calendar"/></svg><div><b>School Calendar</b><span>Upcoming events and key dates</span></div></a>
        <a class="g" href="{{ $portalUrl }}" target="_blank" rel="noopener"><svg class="ic"><use href="#i-users"/></svg><div><b>{{ $portalLabel }}</b><span>Students, parents and staff</span></div></a>
    </div>
</div>

<section class="sec reveal">
    <div class="wrap cols welcome">
        <div>
            @if($site['principal_photo'])<img src="{{ asset($site['principal_photo']) }}" alt="Principal">
            @else<img class="photo" src="{{ asset('uploads/site/demo-03-secondary-student.jpg') }}" alt="Students of {{ school_name() }}" style="max-height:440px;object-position:top">@endif
        </div>
        <div class="prose">
            <span class="eyebrow">Welcome</span>
            <h2 style="margin-bottom:1rem">Welcome to {{ school_name() }}</h2>
            @if($site['principal_message'])
                {!! nl2br(e(\Illuminate\Support\Str::limit($site['principal_message'], 700))) !!}
            @else
                <p>We are a school of the {{ $site['diocese'] ?: 'Anglican Communion' }} where every child is known, challenged and supported to become a confident, responsible and well-rounded young person.</p>
                <p>Our teachers combine high academic standards with quality moral formation, social and emotional intelligence, digital skills and craft, music and sports.</p>
            @endif
            <p style="margin-top:1rem"><a href="{{ route('site.about') }}#principal" class="btn navy">Read more</a></p>
            @if($site['principal_name'])<p class="sign" style="margin-top:1rem">{{ $site['principal_name'] }}<br><small style="font-weight:400;color:var(--muted)">Principal</small></p>@endif
        </div>
    </div>
</section>

<section class="sec alt reveal">
    <div class="wrap">
        <div class="sec-title"><span class="eyebrow">Our schools</span><h2>A place for every stage of growth</h2></div>
        <div class="progs">
            <div class="prog c1"><div class="ph" style="background-image:url('{{ asset('uploads/site/demo-13-school-building.jpg') }}')"></div><div class="b"><h3>Pre-Nursery &amp; Nursery</h3><p>A caring start where children build language, social skills and a love of learning.</p><a class="more" href="{{ route('site.academics') }}">Learn more &rarr;</a></div></div>
            <div class="prog c2"><div class="ph" style="background-image:url('{{ asset('uploads/site/demo-04-pupil-desk.jpg') }}')"></div><div class="b"><h3>Primary School</h3><p>A strong foundation in literacy, numeracy, science and the creative arts.</p><a class="more" href="{{ route('site.academics') }}">Learn more &rarr;</a></div></div>
            <div class="prog c3"><div class="ph" style="background-image:url('{{ asset('uploads/site/demo-08-exam-hall.jpg') }}')"></div><div class="b"><h3>Junior Secondary</h3><p>JSS 1 – 3: a broad curriculum with growing independence and digital skills.</p><a class="more" href="{{ route('site.academics') }}">Learn more &rarr;</a></div></div>
            <div class="prog c4"><div class="ph" style="background-image:url('{{ asset('uploads/site/demo-02-girls-reading.jpg') }}')"></div><div class="b"><h3>Senior Secondary</h3><p>SS 1 – 3: focused preparation for national examinations and the next step.</p><a class="more" href="{{ route('site.academics') }}">Learn more &rarr;</a></div></div>
        </div>
    </div>
</section>

<section class="sec reveal">
    <div class="wrap">
        <div class="sec-title"><span class="eyebrow">What we offer</span><h2>Educating the whole child</h2></div>
        <div class="pillars">
            <div class="pillar"><svg class="ic"><use href="#i-book"/></svg><h3>Academic Excellence</h3><p>High standards and dedicated teaching in every subject.</p></div>
            <div class="pillar"><svg class="ic"><use href="#i-heart"/></svg><h3>Quality Moral Formation</h3><p>Honesty, discipline and respect rooted in Christian values.</p></div>
            <div class="pillar"><svg class="ic"><use href="#i-users"/></svg><h3>Social &amp; Emotional Intelligence</h3><p>Confidence, empathy and healthy relationships.</p></div>
            <div class="pillar"><svg class="ic"><use href="#i-monitor"/></svg><h3>Digital Skills &amp; Craft</h3><p>Computer studies and practical hands-on creativity.</p></div>
            <div class="pillar"><svg class="ic"><use href="#i-music"/></svg><h3>Music &amp; Sports</h3><p>Choir, instruments and team sports for every child.</p></div>
        </div>
    </div>
</section>

<section class="sec alt reveal">
    <div class="wrap">
        <div class="sec-title"><span class="eyebrow">Admissions</span><h2>Admission in progress into</h2></div>
        <div class="tiles nine" style="margin-bottom:2rem">
            <a class="t-orange" href="{{ route('site.admissions') }}#apply">Pre-Nursery</a>
            <a class="t-blue" href="{{ route('site.admissions') }}#apply">Nursery</a>
            <a class="t-red" href="{{ route('site.admissions') }}#apply">Primary</a>
            <a class="t-blue" href="{{ route('site.admissions') }}#apply">JSS 1</a>
            <a class="t-orange" href="{{ route('site.admissions') }}#apply">JSS 2</a>
            <a class="t-purple" href="{{ route('site.admissions') }}#apply">JSS 3</a>
            <a class="t-green" href="{{ route('site.admissions') }}#apply">SS 1</a>
            <a class="t-sky" href="{{ route('site.admissions') }}#apply">SS 2</a>
            <a class="t-red" href="{{ route('site.admissions') }}#apply">SS 3</a>
        </div>
        <div class="steps-row">
            <div class="stp"><h3>Apply online</h3><p>Fill in the short application form, or collect one from the school office.</p></div>
            <div class="stp"><h3>Submit documents</h3><p>Birth certificate, passport photographs and the previous school report.</p></div>
            <div class="stp"><h3>Assessment &amp; interview</h3><p>A friendly assessment so we can place your child well.</p></div>
            <div class="stp"><h3>Admission &amp; registration</h3><p>You are told the decision and complete registration.</p></div>
        </div>
        <p style="margin-top:1.6rem"><a href="{{ route('site.admissions') }}#apply" class="btn">Start your application</a> <a href="{{ route('site.admissions') }}" class="btn navy" style="margin-left:.5rem">Admissions details</a></p>
    </div>
</section>

<section class="sec reveal">
    <div class="wrap cols wide">
        <div>
            <div class="sec-head"><h2>Latest News</h2><a href="{{ route('site.news') }}">All news &raquo;</a></div>
            @forelse($posts as $p)
                <div class="card" style="margin-bottom:1.2rem">
                    <div class="body">
                        <div class="date">{{ $p->created_at->format('j F Y') }}</div>
                        <h3><a href="{{ route('site.news.show', $p) }}">{{ $p->headline }}</a></h3>
                        <p>{{ \Illuminate\Support\Str::limit($p->plain, 200) }}</p>
                    </div>
                </div>
            @empty
                <div class="empty">No news has been published yet.</div>
            @endforelse
        </div>
        <div>
            <div class="sec-head"><h2>Upcoming Events</h2><a href="{{ route('site.events') }}">All &raquo;</a></div>
            <div class="card" style="padding:0 1.2rem">
            @forelse($events as $e)
                <div class="event">
                    <div class="d"><b>{{ $e->start_date->format('j') }}</b><small>{{ $e->start_date->format('M Y') }}</small></div>
                    <div><h4>{{ $e->title }}</h4><p>{{ $e->is_all_day ? 'All day' : $e->start_date->format('g:i a') }}</p></div>
                </div>
            @empty
                <p style="padding:1.2rem 0;color:var(--muted)">No upcoming events.</p>
            @endforelse
            </div>
        </div>
    </div>
</section>

@if($photos->count())
<section class="sec alt reveal">
    <div class="wrap">
        <div class="sec-head"><h2>Life at {{ school_name() }}</h2><a href="{{ route('site.gallery') }}">Full gallery &raquo;</a></div>
        <div class="gal six">
            @foreach($photos as $ph)<a href="{{ route('site.gallery') }}"><img src="{{ asset($ph->image) }}" alt="{{ $ph->caption }}" loading="lazy"></a>@endforeach
        </div>
    </div>
</section>
@endif

<section class="enrol">
    <div class="wrap">
        <h2>Enrol your wards now and enjoy a monumental legacy</h2>
        <p>@if($site['phone'])Call {{ $site['phone'] }} or @endif apply online today.</p>
        <a href="{{ route('site.admissions') }}#apply" class="btn">Apply for admission</a>
    </div>
</section>

@endsection

@push('scripts')
<script>
(function () {
    var slider = document.getElementById('slider');
    if (!slider) return;
    var slides = slider.querySelectorAll('.hero'), dots = slider.querySelectorAll('.slider-ctl button'), i = 0, timer;
    function show(n) {
        i = (n + slides.length) % slides.length;
        slides.forEach(function (s, k) { s.classList.toggle('on', k === i); });
        dots.forEach(function (d, k) { d.classList.toggle('on', k === i); });
    }
    function start() { stop(); timer = setInterval(function () { show(i + 1); }, 6500); }
    function stop() { if (timer) clearInterval(timer); }
    slider.querySelector('.prev').addEventListener('click', function () { show(i - 1); start(); });
    slider.querySelector('.next').addEventListener('click', function () { show(i + 1); start(); });
    dots.forEach(function (d, k) { d.addEventListener('click', function () { show(k); start(); }); });
    slider.addEventListener('mouseenter', stop);
    slider.addEventListener('mouseleave', start);
    if (!window.matchMedia('(prefers-reduced-motion: reduce)').matches) start();
})();
</script>
@endpush

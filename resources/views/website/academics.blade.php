@extends('website.layout')
@section('title', 'Academics')
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-07-library.jpg') }}')"><div class="wrap"><h1>Academics</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / Academics</div></div></div>

<section class="sec">
    <div class="wrap cols wide">
        <div class="prose">
            <h2 style="margin-bottom:1rem">Our Approach to Learning</h2>
            <p>At {{ school_name() }} we follow a broad, balanced curriculum that builds strong foundations in literacy, numeracy and the sciences, while developing creativity, leadership and character. Regular assessment, small classes and close parent communication keep every child on track.</p>
            <p>Parents can follow attendance, timetables and termly report cards through the school portal.</p>
            <img class="photo" src="{{ asset('uploads/site/demo-08-science-lab.jpg') }}" alt="Our pupils" style="max-height:340px;margin:1.2rem 0">


        </div>
        <div>
            <div class="side">
                <h4>Quick links</h4>
                <a href="{{ route('site.admissions') }}">Admissions</a>
                <a href="{{ route('site.events') }}">School calendar</a>
                <a href="{{ $portalUrl }}" target="_blank" rel="noopener">{{ $portalLabel }}</a>
            </div>
        </div>
    </div>
</section>

<section class="sec alt reveal">
    <div class="wrap">
        <div class="sec-title"><span class="eyebrow">Our sections</span><h2>From the first day to graduation</h2></div>
        @php $pics = ['demo-09-microscope.jpg', 'demo-10-track-sports.jpg', 'demo-11-computer-lab.jpg', 'demo-06-students-laptops.jpg', 'demo-04-pupil-desk.jpg']; @endphp
        @forelse($sections as $k => $sec)
        <div class="sect" id="section-{{ $sec->id }}">
            <img src="{{ asset('uploads/site/' . $pics[$k % count($pics)]) }}" alt="{{ $sec->section_name }}" loading="lazy">
            <div>
                <h3>{{ $sec->section_name }}</h3>
                <div class="meta">
                    <span><svg class="ic"><use href="#i-layers"/></svg> {{ $sec->classes->count() }} {{ \Illuminate\Support\Str::plural('class', $sec->classes->count()) }}</span>
                    <span><svg class="ic"><use href="#i-book"/></svg> {{ ($subjects[$sec->id] ?? collect())->count() }} subjects</span>
                </div>
                @if($sec->classes->isNotEmpty())
                    <strong>Classes</strong>
                    <div class="chips">@foreach($sec->classes as $c)<span class="chip">{{ $c->name }}</span>@endforeach</div>
                @endif
                @if(($subjects[$sec->id] ?? collect())->isNotEmpty())
                    <strong style="display:block;margin-top:1rem">Subjects</strong>
                    <div class="chips">@foreach($subjects[$sec->id] as $c)<span class="chip">{{ $c->course_name }}</span>@endforeach</div>
                @endif
            </div>
        </div>
        @empty
            <p>Our sections and classes will be listed here.</p>
        @endforelse
    </div>
</section>

<section class="sec alt">
    <div class="wrap">
        <div class="sec-head"><h2>Beyond the Classroom</h2></div>
        <div class="cards four">
            <div class="card plain c1"><h3>Digital Skills &amp; Craft</h3><p>Computer studies and practical craft for every level.</p></div>
            <div class="card plain c5"><h3>Music &amp; Sports</h3><p>Choir, instruments and inter-house competitions.</p></div>
            <div class="card plain c4"><h3>Library</h3><p>Physical and online library resources.</p></div>
            <div class="card plain c3"><h3>Counselling</h3><p>Guidance and pastoral care for students.</p></div>
        </div>
    </div>
</section>
@endsection

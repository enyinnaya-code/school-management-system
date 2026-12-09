@php
    $logo = school_settings()?->logo ? school_logo() : null;
    $initials = collect(preg_split('/\s+/', preg_replace('/[^A-Za-z ]/', '', school_name())))->filter()->map(fn ($w) => strtoupper($w[0]))->take(2)->implode('');
    $on = fn (...$r) => request()->routeIs(...$r) ? 'on' : '';
@endphp
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('title', 'Home') | {{ school_name() }}</title>
    <meta name="description" content="@yield('description', school_name() . ' - ' . $site['tagline'])">
    @if($logo)
    <link rel="icon" href="{{ $logo }}">
    <link rel="shortcut icon" href="{{ $logo }}">
    <link rel="apple-touch-icon" href="{{ $logo }}">
    @endif
    <link href="https://fonts.googleapis.com/css2?family=Merriweather:wght@400;700&family=Source+Sans+3:wght@400;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/website.css') }}?v=13">
</head>
<body>
@include('website.icons')
<a href="#main" class="skip">Skip to content</a>

<div class="topbar">
    <div class="wrap">
        <div class="left">
            @if($site['phone'])<span>Tel: @foreach(array_filter(array_map('trim', explode(',', $site['phone']))) as $ph)<a href="tel:{{ preg_replace('/\s+/', '', $ph) }}">{{ $ph }}</a>{{ $loop->last ? '' : ' / ' }}@endforeach</span>@endif
            @if($site['email'])<span><a href="mailto:{{ $site['email'] }}">{{ $site['email'] }}</a></span>@endif
            @if(!$site['phone'] && !$site['email'])<span>{{ $site['tagline'] }}</span>@endif
        </div>
        <div class="right">
            @foreach(['facebook' => 'Facebook', 'instagram' => 'Instagram', 'twitter' => 'X', 'youtube' => 'YouTube'] as $k => $label)
                @if($site[$k])<a href="{{ $site[$k] }}" target="_blank" rel="noopener">{{ $label }}</a>@endif
            @endforeach
            <a href="{{ $portalUrl }}" target="_blank" rel="noopener" class="portal">{{ $portalLabel }}</a>
        </div>
    </div>
</div>

<div class="brandbar">
    <div class="wrap">
        @if($logo)<img class="crest" src="{{ $logo }}" alt="{{ school_name() }} crest">@else<div class="crest">{{ $initials }}</div>@endif
        <div>
            @if($site['diocese'])<div class="dio">{{ $site['diocese'] }}</div>@endif
            <div class="name">{{ school_name() }}</div>
            <div class="motto">{{ $site['tagline'] }}</div>
        </div>
    </div>
</div>

<nav class="mainnav">
    <div class="wrap">
        <button class="burger" aria-label="Menu" onclick="document.getElementById('menu').classList.toggle('open')">&#9776;</button>
        <ul id="menu">
            <li><a href="{{ route('site.home') }}" class="{{ $on('site.home') }}">Home</a></li>
            <li><a href="{{ route('site.about') }}" class="{{ $on('site.about') }}">About Us</a>
                <div class="sub">
                    <a href="{{ route('site.about') }}#story">Our Story</a>
                    <a href="{{ route('site.about') }}#principal">Principal's Message</a>
                    <a href="{{ route('site.about') }}#mission">Mission &amp; Values</a>
                </div>
            </li>
            <li><a href="{{ route('site.academics') }}" class="{{ $on('site.academics') }}">Academics</a>
                <div class="sub">
                    @foreach($sections as $sec)<a href="{{ route('site.academics') }}#section-{{ $sec->id }}">{{ $sec->section_name }}</a>@endforeach
                    @if($sections->isEmpty())<a href="{{ route('site.academics') }}">Our curriculum</a>@endif
                </div>
            </li>
            <li><a href="{{ route('site.life') }}" class="{{ $on('site.life') }}">Student Life</a></li>
            <li><a href="{{ route('site.admissions') }}" class="{{ $on('site.admissions') }}">Admissions</a>
                <div class="sub">
                    <a href="{{ route('site.admissions') }}#process">How to Apply</a>
                    <a href="{{ route('site.admissions') }}#apply">Apply Online</a>
                </div>
            </li>
            <li><a href="{{ route('site.news') }}" class="{{ $on('site.news', 'site.news.show') }}">News</a></li>
            <li><a href="{{ route('site.events') }}" class="{{ $on('site.events') }}">Events</a></li>
            <li><a href="{{ route('site.gallery') }}" class="{{ $on('site.gallery') }}">Gallery</a></li>
            <li><a href="{{ route('site.contact') }}" class="{{ $on('site.contact') }}">Contact</a></li>
        </ul>
        <a href="{{ route('site.admissions') }}#apply" class="btn nav-apply">Apply Now</a>
    </div>
</nav>

<main id="main">
@yield('content')
</main>

<footer>
    <div class="wrap">
        <div class="grid">
            <div>
                @if($logo)<img src="{{ $logo }}" alt="" style="height:56px;width:auto;object-fit:contain;margin-bottom:.8rem">@endif
                <h4>{{ school_name() }}</h4>
                <p>{{ $site['tagline'] }}. A school committed to academic excellence, strong character and service.</p>
                @if($site['address'])<p style="margin-top:.8rem">{!! nl2br(e($site['address'])) !!}</p>@endif
            </div>
            <div>
                <h4>Explore</h4>
                <ul>
                    <li><a href="{{ route('site.about') }}">About Us</a></li>
                    <li><a href="{{ route('site.academics') }}">Academics</a></li>
                    <li><a href="{{ route('site.life') }}">Student Life</a></li>
                    <li><a href="{{ route('site.admissions') }}">Admissions</a></li>
                    <li><a href="{{ route('site.news') }}">News</a></li>
                    <li><a href="{{ route('site.events') }}">Events</a></li>
                    <li><a href="{{ $portalUrl }}" target="_blank" rel="noopener">{{ $portalLabel }}</a></li>
                </ul>
            </div>
            <div>
                <h4>Contact</h4>
                <ul>
                    @if($site['phone'])<li>Tel: {{ $site['phone'] }}</li>@endif
                    @if($site['email'])<li>{{ $site['email'] }}</li>@endif
                    <li>{{ $site['office_hours'] }}</li>
                    <li><a href="{{ route('site.contact') }}">Send us a message</a></li>
                </ul>
            </div>
        </div>
    </div>
    <div class="copy">&copy; {{ date('Y') }} {{ school_name() }}. All rights reserved.<span class="dev">Developed by <a href="https://nodenetcad.com" target="_blank" rel="noopener">Node Netcad Enterprise</a></span></div>
</footer>

<div id="toasts" aria-live="polite" aria-atomic="true"></div>

<button type="button" id="to-top" class="to-top" aria-label="Back to top"><svg class="ic"><use href="#i-up"/></svg></button>

<script>
(function () {
    // toast notifications (top right, disappear by themselves)
    window.toast = function (message, type) {
        var box = document.getElementById('toasts');
        var el = document.createElement('div');
        el.className = 'toast-msg ' + (type || 'success');
        el.setAttribute('role', 'status');
        el.innerHTML = '<span class="t-text"></span><button type="button" aria-label="Close">&times;</button>';
        el.querySelector('.t-text').textContent = message;
        var close = function () { el.classList.add('out'); setTimeout(function () { el.remove(); }, 250); };
        el.querySelector('button').addEventListener('click', close);
        box.appendChild(el);
        setTimeout(close, type === 'error' ? 7000 : 5500);
    };
    @if(session('sent'))
    document.addEventListener('DOMContentLoaded', function () { window.toast(@json(session('sent')), 'success'); });
    @endif

    // forms marked data-ajax send in the background: the page stays where it is, the answer is a toast
    document.querySelectorAll('form[data-ajax]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            e.preventDefault();
            var btn = form.querySelector('button[type=submit]');
            var label = btn ? btn.textContent : '';
            if (btn) { btn.disabled = true; btn.textContent = 'Sending...'; }
            form.querySelectorAll('.err').forEach(function (n) { n.remove(); });

            fetch(form.action, {
                method: 'POST',
                body: new FormData(form),
                headers: {'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest'},
                credentials: 'same-origin'
            }).then(function (res) {
                return res.json().catch(function () { return {}; }).then(function (data) { return {status: res.status, data: data}; });
            }).then(function (r) {
                if (r.status >= 200 && r.status < 300) {
                    window.toast(r.data.message || 'Thank you. Your message has been sent.', 'success');
                    form.reset();
                } else if (r.status === 422 && r.data.errors) {
                    Object.keys(r.data.errors).forEach(function (name) {
                        var field = form.querySelector('[name="' + name + '"]');
                        if (!field) { return; }
                        var d = document.createElement('div');
                        d.className = 'err';
                        d.textContent = r.data.errors[name][0];
                        field.insertAdjacentElement('afterend', d);
                    });
                    window.toast('Please check the highlighted fields and try again.', 'error');
                } else if (r.status === 429) {
                    window.toast('Too many attempts. Please wait a few minutes and try again.', 'error');
                } else {
                    window.toast('Something went wrong. Please try again.', 'error');
                }
            }).catch(function () {
                window.toast('Could not reach the server. Check your connection and try again.', 'error');
            }).finally(function () {
                if (btn) { btn.disabled = false; btn.textContent = label; }
            });
        });
    });

    // back-to-top button
    var top = document.getElementById('to-top');
    window.addEventListener('scroll', function () { top.classList.toggle('show', window.scrollY > 500); }, {passive: true});
    top.addEventListener('click', function () { window.scrollTo({top: 0, behavior: 'smooth'}); });

    // gentle reveal of sections as they scroll into view
    var items = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window && !window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (e) { if (e.isIntersecting) { e.target.classList.add('in'); io.unobserve(e.target); } });
        }, {threshold: .12});
        items.forEach(function (el) { el.classList.add('pre'); io.observe(el); });
    }
})();
</script>
@stack('scripts')
</body>
</html>

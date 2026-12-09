@extends('website.layout')
@section('title', 'Contact')
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-14-classroom-chairs.jpg') }}')"><div class="wrap"><h1>Contact Us</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / Contact</div></div></div>
<section class="sec">
    <div class="wrap cols">
        <div>
            <div class="sec-head"><h2>Send us a message</h2></div>
            @if($errors->any())<div class="errbox">Please correct the highlighted fields and try again.</div>@endif
            <form class="f" method="POST" action="{{ route('site.contact.send') }}" data-ajax>
                @csrf
                <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off">
                <label>Your name *</label><input name="name" value="{{ old('name') }}" required>
                @error('name')<div class="err">{{ $message }}</div>@enderror
                <div class="row">
                    <div><label>Email *</label><input type="email" name="email" value="{{ old('email') }}" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
                    <div><label>Phone</label><input name="phone" value="{{ old('phone') }}"></div>
                </div>
                <label>Subject *</label><input name="subject" value="{{ old('subject') }}" required>
                @error('subject')<div class="err">{{ $message }}</div>@enderror
                <label>Message *</label><textarea name="message" rows="6" required>{{ old('message') }}</textarea>
                @error('message')<div class="err">{{ $message }}</div>@enderror
                <p style="margin-top:1.3rem"><button class="btn" type="submit">Send Message</button></p>
            </form>
        </div>
        <div>
            <div class="sec-head"><h2>Find us</h2></div>
            <div class="info"><div><b>Address</b>{!! $site['address'] ? nl2br(e($site['address'])) : 'To be updated' !!}</div></div>
            <div class="info"><div><b>Phone</b>{{ $site['phone'] ?: 'To be updated' }}</div></div>
            <div class="info"><div><b>Email</b>{{ $site['email'] ?: 'To be updated' }}</div></div>
            <div class="info"><div><b>Office hours</b>{{ $site['office_hours'] }}</div></div>
            @if($site['map_embed'])<div class="map" style="margin-top:1.4rem"><iframe src="{{ $site['map_embed'] }}" loading="lazy" referrerpolicy="no-referrer-when-downgrade"></iframe></div>@endif
        </div>
    </div>
</section>
@endsection

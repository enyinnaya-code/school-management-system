@extends('website.layout')
@section('title', 'Admissions')
@section('content')
<div class="pagehead photo" style="--img:url('{{ asset('uploads/site/demo-13-school-building.jpg') }}')"><div class="wrap"><h1>Admissions</h1><div class="crumbs"><a href="{{ route('site.home') }}">Home</a> / Admissions</div></div></div>

<section class="sec" id="process">
    <div class="wrap cols wide">
        <div class="prose">
            <h2 style="margin-bottom:1rem">How to Apply</h2>
            <ol>
                <li><strong>Submit the online application</strong> below, or collect a form from the school office.</li>
                <li><strong>Provide documents:</strong> birth certificate, recent passport photographs, previous school report or transfer letter, and parent/guardian identification.</li>
                <li><strong>Entrance assessment and interview</strong> for the child, on a date the admissions office will give you.</li>
                <li><strong>Admission decision</strong> is communicated to the parent or guardian, followed by registration.</li>
            </ol>
            <p>The admissions office is open {{ $site['office_hours'] }}. @if($site['phone'])Call {{ $site['phone'] }} for any question.@endif</p>
        </div>
        <div>
            <img class="photo" src="{{ asset('uploads/site/demo-02-girls-reading.jpg') }}" alt="Our students" style="max-height:300px;margin-bottom:1.2rem;object-position:top">
            <div class="side">
                <h4>Admissions</h4>
                <a href="#process">How to apply</a><a href="#apply">Apply online</a><a href="{{ route('site.contact') }}">Contact the school</a>
            </div>
        </div>
    </div>
</section>

<section class="sec reveal" id="faq">
    <div class="wrap" style="max-width:900px">
        <div class="sec-title"><span class="eyebrow">Good to know</span><h2>Frequently asked questions</h2></div>
        <div class="faq">
            <details open><summary>Which classes are open for admission?</summary><div class="a">Admission is in progress into Pre-Nursery, Nursery, Primary, JSS 1, JSS 2, JSS 3, SS 1, SS 2 and SS 3.</div></details>
            <details><summary>How do I apply?</summary><div class="a">Complete the online application below, or collect a form from the school office. The admissions office will contact you after you apply.</div></details>
            <details><summary>What documents do I need?</summary><div class="a">A birth certificate, recent passport photographs, the previous school report or transfer letter, and a parent or guardian's identification.</div></details>
            <details><summary>Will my child be assessed?</summary><div class="a">Yes. A friendly assessment and interview helps us place your child in the right class and support them well from the first day.</div></details>
            <details><summary>How will I follow my child's progress?</summary><div class="a">Parents use the school portal to see attendance, timetables, announcements and termly report cards.</div></details>
            <details><summary>Who can I ask about fees and uniforms?</summary><div class="a">Please contact the school office{{ $site['phone'] ? ' on ' . $site['phone'] : '' }} and we will gladly help.</div></details>
        </div>
    </div>
</section>

<section class="sec alt" id="apply">
    <div class="wrap" style="max-width:860px">
        <div class="sec-head"><h2>Online Application</h2></div>

        @if($errors->any())<div class="errbox">Please correct the highlighted fields and submit again.</div>@endif

        <form class="f" method="POST" action="{{ route('site.apply') }}" data-ajax>
            @csrf
            <input class="hp" type="text" name="website" tabindex="-1" autocomplete="off">
            <h3 style="margin-top:.5rem">Child's details</h3>
            <label>Full name *</label>
            <input name="child_name" value="{{ old('child_name') }}" required>
            @error('child_name')<div class="err">{{ $message }}</div>@enderror
            <div class="row">
                <div><label>Date of birth *</label><input type="date" name="date_of_birth" value="{{ old('date_of_birth') }}" max="{{ date('Y-m-d') }}" required>@error('date_of_birth')<div class="err">{{ $message }}</div>@enderror</div>
                <div><label>Gender *</label>
                    <select name="gender" required><option value="">Select</option>
                        @foreach(['Male', 'Female'] as $g)<option {{ old('gender') === $g ? 'selected' : '' }}>{{ $g }}</option>@endforeach
                    </select>@error('gender')<div class="err">{{ $message }}</div>@enderror</div>
            </div>
            <div class="row">
                <div><label>Class applying for *</label>
                    <select name="class_applying" required><option value="">Select</option>
                        @foreach($classes->isNotEmpty() ? $classes : collect(['Pre-Nursery', 'Nursery', 'Primary 1', 'Primary 2', 'Primary 3', 'Primary 4', 'Primary 5', 'Primary 6', 'JSS 1', 'JSS 2', 'JSS 3', 'SS 1', 'SS 2', 'SS 3']) as $c)<option {{ old('class_applying') === $c ? 'selected' : '' }}>{{ $c }}</option>@endforeach
                    </select>@error('class_applying')<div class="err">{{ $message }}</div>@enderror</div>
                <div><label>Previous school</label><input name="previous_school" value="{{ old('previous_school') }}"></div>
            </div>

            <h3 style="margin-top:1.8rem">Parent / guardian</h3>
            <label>Full name *</label>
            <input name="parent_name" value="{{ old('parent_name') }}" required>
            @error('parent_name')<div class="err">{{ $message }}</div>@enderror
            <div class="row">
                <div><label>Phone *</label><input name="phone" value="{{ old('phone') }}" required>@error('phone')<div class="err">{{ $message }}</div>@enderror</div>
                <div><label>Email *</label><input type="email" name="email" value="{{ old('email') }}" required>@error('email')<div class="err">{{ $message }}</div>@enderror</div>
            </div>
            <label>Home address</label>
            <textarea name="address" rows="2">{{ old('address') }}</textarea>
            <label>Anything else we should know?</label>
            <textarea name="message" rows="3">{{ old('message') }}</textarea>
            <p style="margin-top:1.4rem"><button class="btn" type="submit">Submit Application</button></p>
        </form>
    </div>
</section>
@endsection

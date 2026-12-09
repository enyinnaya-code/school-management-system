@extends('layouts.portal')
@section('content')
<form method="POST" action="{{ route('messages.store') }}" id="composeForm">
    @csrf

    <div class="card">
        <div class="card-header"><h4>1. Who should get this message?</h4></div>
        <div class="card-body">
            <div class="row">
                @foreach($audiences as $key => $label)
                <div class="col-md-6 mb-2">
                    <label class="d-flex align-items-center p-2 border rounded mb-0 audience-opt" style="cursor:pointer;gap:.6rem">
                        <input type="radio" name="audience" value="{{ $key }}" {{ old('audience', 'all_parents') === $key ? 'checked' : '' }}>
                        <span><strong>{{ $label }}</strong></span>
                    </label>
                </div>
                @endforeach
            </div>

            <div id="classPicker" class="mt-3" style="display:none">
                <label><strong>Which classes?</strong></label>
                <div class="row">
                    @foreach($classes as $c)
                    <div class="col-6 col-md-3 col-lg-2">
                        <label class="mb-1"><input type="checkbox" name="class_ids[]" value="{{ $c->id }}" class="class-box" {{ in_array($c->id, old('class_ids', [])) ? 'checked' : '' }}> {{ $c->name }}</label>
                    </div>
                    @endforeach
                </div>
            </div>

            <p class="mt-3 mb-0" id="previewLine"><span class="text-muted">Counting...</span></p>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h4>2. How should it be sent?</h4></div>
        <div class="card-body">
            <label class="d-flex align-items-center mb-2" style="gap:.6rem">
                <input type="checkbox" name="channels[]" value="email" id="chEmail" {{ in_array('email', old('channels', [])) ? 'checked' : '' }}>
                <span><strong>Email</strong>
                    @if($emailReady)<span class="badge badge-success">ready</span>
                    @else<span class="badge badge-warning">not set up</span> @if($canSettings)<a href="{{ route('messages.settings') }}">Set up email</a>@endif @endif
                </span>
            </label>
            <label class="d-flex align-items-center mb-2" style="gap:.6rem">
                <input type="checkbox" name="channels[]" value="sms" id="chSms" {{ in_array('sms', old('channels', [])) ? 'checked' : '' }}>
                <span><strong>SMS (text message)</strong>
                    @if($smsReady)<span class="badge badge-success">ready</span>
                    @else<span class="badge badge-warning">not set up</span> @if($canSettings)<a href="{{ route('messages.settings') }}">Set up SMS</a>@endif @endif
                </span>
            </label>
            <label class="d-flex align-items-center mb-0" style="gap:.6rem">
                <input type="checkbox" name="channels[]" value="portal" id="chPortal" {{ in_array('portal', old('channels', [])) ? 'checked' : '' }}>
                <span><strong>Post as an announcement in the portal</strong> <small class="text-muted">(everyone who signs in sees it)</small></span>
            </label>
            <label class="d-flex align-items-center mt-2 ml-4" style="gap:.6rem;display:none" id="publicRow">
                <input type="checkbox" name="is_public" value="1" {{ old('is_public') ? 'checked' : '' }}>
                <span>Also show it on the school website as news</span>
            </label>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h4>3. Write your message</h4></div>
        <div class="card-body">
            <div class="form-group">
                <label>Subject <small class="text-muted">(used for email, and put in front of the SMS)</small></label>
                <input name="subject" class="form-control" maxlength="150" value="{{ old('subject') }}" placeholder="e.g. Resumption for second term">
            </div>
            <div class="form-group mb-1">
                <label>Message</label>
                <textarea name="body" id="body" rows="7" class="form-control" maxlength="3000" required placeholder="Type the message here...">{{ old('body') }}</textarea>
            </div>
            <small id="counter" class="text-muted"></small>
        </div>
        <div class="card-footer d-flex flex-wrap" style="gap:.6rem">
            <button type="submit" class="btn btn-primary" id="sendBtn"
                data-confirm-title="Send this message"
                data-confirm="Send this message now? It cannot be called back once it has been sent."
                data-confirm-yes="Yes, send" data-confirm-type="primary">Send message</button>
            <a href="{{ route('messages.index') }}" class="btn btn-secondary">History</a>
        </div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    $(function () {
        var $form = $('#composeForm');
        function audience() { return $form.find('input[name=audience]:checked').val(); }
        function classes() { return $form.find('.class-box:checked').map(function () { return this.value; }).get(); }

        function refresh() {
            $('#classPicker').toggle(audience() === 'class_parents');
            $('#publicRow').css('display', $('#chPortal').is(':checked') ? 'flex' : 'none');
            var q = {audience: audience(), classes: classes()};
            if (audience() === 'class_parents' && !q.classes.length) { $('#previewLine').html('<span class="text-muted">Pick at least one class.</span>'); return; }
            $.getJSON('{{ route('messages.preview') }}', q, function (d) {
                $('#previewLine').html('<strong>' + d.people + '</strong> people will receive it &middot; <strong>' + d.emails + '</strong> have an email address &middot; <strong>' + d.phones + '</strong> have a phone number.');
            });
        }
        $form.on('change', 'input[name=audience], .class-box, #chPortal', refresh);
        refresh();

        function count() {
            var n = $('#body').val().length, pages = n <= 160 ? 1 : Math.ceil(n / 153);
            $('#counter').text(n + ' characters. As an SMS this is about ' + pages + ' message' + (pages > 1 ? 's' : '') + ' per person (160 characters each).');
        }
        $('#body').on('input', count); count();
    });
</script>
@endpush

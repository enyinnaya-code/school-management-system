@extends('layouts.portal')
@section('content')
@if(session('msg_test'))
    <div class="alert {{ session('msg_test')['ok'] ? 'alert-success' : 'alert-danger' }}">
        <strong>{{ session('msg_test')['ok'] ? 'It worked.' : 'It did not work.' }}</strong> {{ session('msg_test')['message'] }}
    </div>
@endif

<form method="POST" action="{{ route('messages.settings.save') }}" autocomplete="off">
    @csrf

    {{-- ===================== SENDING SPEED ===================== --}}
    <div class="card">
        <div class="card-header"><h4>Sending speed</h4></div>
        <div class="card-body">
            <p>Messages go out in batches, never all at once. This keeps email providers from marking the school as a spammer and stays inside SMS provider limits. Each batch sends to this many people, then waits before the next one.</p>
            <div class="row">
                <div class="form-group col-md-4"><label>People per batch</label>
                    <input type="number" name="send_batch_size" class="form-control" min="1" max="100" required value="{{ old('send_batch_size', $v['send_batch_size']) }}"></div>
                <div class="form-group col-md-4"><label>Wait between batches (seconds)</label>
                    <input type="number" name="send_batch_pause" class="form-control" min="0" max="3600" required value="{{ old('send_batch_pause', $v['send_batch_pause']) }}"></div>
                <div class="form-group col-md-4"><label>For 200 people that takes about</label>
                    <input class="form-control" id="speedEstimate" readonly></div>
            </div>
            <small class="text-muted">Gmail and similar free mail accounts allow only a few hundred emails a day, so use a smaller batch (for example 10 every 60 seconds). The page must stay open while a message is sending. To send without keeping a page open, ask your hosting provider to run <code>php artisan schedule:run</code> every minute.</small>
        </div>
    </div>

    {{-- ===================== EMAIL ===================== --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h4>Email</h4>
            @if($emailReady)<span class="badge badge-success">ready</span>@else<span class="badge badge-warning">not set up</span>@endif
        </div>
        <div class="card-body">
            <p>Emails are sent through a mail server (SMTP). Enter the details your email provider gave you. The password is saved <strong>encrypted in the database</strong>; you never need to edit files on the server.</p>
            <div class="row">
                <div class="form-group col-md-5"><label>Mail server</label><input name="smtp_host" class="form-control" placeholder="smtp.gmail.com" value="{{ old('smtp_host', $v['smtp_host']) }}"></div>
                <div class="form-group col-md-2"><label>Port</label><input name="smtp_port" class="form-control" placeholder="587" value="{{ old('smtp_port', $v['smtp_port']) }}"></div>
                <div class="form-group col-md-2"><label>Security</label>
                    <select name="smtp_encryption" class="form-control">
                        @foreach(['tls' => 'TLS (587)', 'ssl' => 'SSL (465)', 'none' => 'None'] as $k => $l)<option value="{{ $k }}" {{ old('smtp_encryption', $v['smtp_encryption']) === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach
                    </select></div>
                <div class="form-group col-md-3"><label>Username</label><input name="smtp_username" class="form-control" autocomplete="off" value="{{ old('smtp_username', $v['smtp_username']) }}"></div>
                <div class="form-group col-md-4"><label>Password @if($saved['smtp_password'])<span class="badge badge-success">saved</span>@endif</label>
                    <input type="password" name="smtp_password" class="form-control" autocomplete="new-password" placeholder="{{ $saved['smtp_password'] ? '•••••••• (hidden: type to replace)' : '' }}">
                    @if($saved['smtp_password'])<label class="mt-1"><input type="checkbox" name="clear_smtp_password" value="1"> Remove the saved password</label>@endif</div>
                <div class="form-group col-md-4"><label>Send from (email address)</label><input name="smtp_from" class="form-control" placeholder="info@yourschool.com" value="{{ old('smtp_from', $v['smtp_from']) }}"></div>
                <div class="form-group col-md-4"><label>Sender name</label><input name="smtp_from_name" class="form-control" placeholder="{{ school_name() }}" value="{{ old('smtp_from_name', $v['smtp_from_name']) }}"></div>
            </div>

            <details class="mb-3"><summary><strong>How do I get these details?</strong></summary>
                <div class="mt-2">
                    <p class="mb-1"><strong>Easiest: a Gmail address for the school</strong></p>
                    <ol>
                        <li>Sign in to the school's Google account and turn on <strong>2-Step Verification</strong> (Google Account &rarr; Security).</li>
                        <li>Search "App passwords" in the Google account, create one named "School portal" and copy the 16-letter password.</li>
                        <li>Mail server <code>smtp.gmail.com</code>, port <code>587</code>, security <code>TLS</code>, username = the Gmail address, password = the app password, send-from = the same Gmail address.</li>
                    </ol>
                    <p class="mb-1"><strong>Better for many parents: your domain's own email (cPanel / hosting)</strong></p>
                    <ol class="mb-1">
                        <li>In your hosting control panel create an email address such as <code>info@yourschool.com</code>.</li>
                        <li>Use the "mail server", port and username the host shows for that address (often <code>mail.yourschool.com</code>, port 587 or 465).</li>
                    </ol>
                    <small>Gmail allows only a few hundred emails per day. For bigger lists use your hosting email or a service such as Brevo, Mailgun or Amazon SES (they give you the same four details).</small>
                </div>
            </details>

            <div class="form-inline" style="gap:.5rem">
                <input type="email" name="test_email" class="form-control" placeholder="send a test to this email" style="min-width:260px">
                <button name="action" value="test_email" class="btn btn-outline-primary">Save &amp; send test email</button>
            </div>
        </div>
    </div>

    {{-- ===================== SMS ===================== --}}
    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h4>SMS (text messages)</h4>
            @if($smsReady)<span class="badge badge-success">ready</span>@else<span class="badge badge-warning">not set up</span>@endif
        </div>
        <div class="card-body">
            <p>Texts are sent through an SMS company. Pick yours, enter its details and press <strong>Save &amp; check details</strong>. Keys are saved <strong>encrypted in the database</strong>. SMS costs money: you buy credit from the company.</p>

            <div class="form-group" style="max-width:360px">
                <label>SMS company</label>
                <select name="sms_provider" id="smsProvider" class="form-control">
                    @foreach($providers as $k => $l)<option value="{{ $k }}" {{ old('sms_provider', $v['sms_provider']) === $k ? 'selected' : '' }}>{{ $l }}</option>@endforeach
                </select>
            </div>

            <div class="row sms-fields" data-p="termii africastalking twilio">
                <div class="form-group col-md-4 f-username" data-p="africastalking twilio">
                    <label class="lbl-username">Username</label>
                    <input name="sms_username" class="form-control" value="{{ old('sms_username', $v['sms_username']) }}">
                </div>
                <div class="form-group col-md-4">
                    <label class="lbl-key">API key @if($saved['sms_api_key'])<span class="badge badge-success">saved</span>@endif</label>
                    <input type="password" name="sms_api_key" class="form-control" autocomplete="new-password" placeholder="{{ $saved['sms_api_key'] ? '•••••••• (hidden: type to replace)' : '' }}">
                    @if($saved['sms_api_key'])<label class="mt-1"><input type="checkbox" name="clear_sms_api_key" value="1"> Remove the saved key</label>@endif
                </div>
                <div class="form-group col-md-4">
                    <label class="lbl-sender">Sender name / number</label>
                    <input name="sms_sender" class="form-control" maxlength="30" value="{{ old('sms_sender', $v['sms_sender']) }}">
                </div>
            </div>

            <div class="sms-help" data-p="termii">
                <p class="mb-1"><strong>Termii (popular in Nigeria)</strong></p>
                <ol>
                    <li>Register at <code>termii.com</code> and verify your business.</li>
                    <li>Open <strong>Sender ID</strong> in the dashboard and request a sender name such as the school's short name. Approval takes a few days; until then Termii can use its default sender.</li>
                    <li>Open the dashboard home or <strong>API</strong> page, copy the <strong>API key</strong> and paste it here with the approved sender ID.</li>
                    <li>Buy SMS credit in the dashboard (Fund wallet).</li>
                </ol>
            </div>
            <div class="sms-help" data-p="africastalking">
                <p class="mb-1"><strong>Africa's Talking</strong></p>
                <ol>
                    <li>Create an account at <code>africastalking.com</code> and add credit.</li>
                    <li>Create an app. Note its <strong>username</strong> (the app name; <code>sandbox</code> is only for testing).</li>
                    <li>Open <strong>Settings &rarr; API Key</strong>, generate a key and paste it here.</li>
                    <li>The sender name is optional; request a Sender ID in the SMS section if you want your school name to show.</li>
                </ol>
            </div>
            <div class="sms-help" data-p="twilio">
                <p class="mb-1"><strong>Twilio</strong></p>
                <ol>
                    <li>Sign up at <code>twilio.com</code> and upgrade the account (trial accounts only text verified numbers).</li>
                    <li>On the Console home copy the <strong>Account SID</strong> (put it in "Username") and the <strong>Auth Token</strong> (put it in "API key").</li>
                    <li>Buy or verify a phone number or sender that can send to Nigeria and enter it as the sender, in the form <code>+1234567890</code>.</li>
                </ol>
            </div>

            <div class="form-inline mt-2" style="gap:.5rem">
                <button name="action" value="check_sms" class="btn btn-outline-primary">Save &amp; check details</button>
                <input name="test_phone" class="form-control" placeholder="send a test SMS to 0803..." style="min-width:220px">
                <button name="action" value="test_sms" class="btn btn-outline-primary">Save &amp; send test SMS</button>
            </div>
        </div>
    </div>

    <div class="card">
        <div class="card-body"><button name="action" value="save" class="btn btn-primary">Save settings</button></div>
    </div>
</form>
@endsection

@push('scripts')
<script>
    $(function () {
        var labels = {
            termii: {username: 'Username', key: 'API key', sender: 'Sender ID'},
            africastalking: {username: 'Username (app name)', key: 'API key', sender: 'Sender ID (optional)'},
            twilio: {username: 'Account SID', key: 'Auth token', sender: 'From number (+1234567890)'}
        };
        function show() {
            var p = $('#smsProvider').val();
            $('.sms-fields').toggle(p !== 'none');
            $('.f-username').toggle(p === 'africastalking' || p === 'twilio');
            $('.sms-help').hide().filter('[data-p="' + p + '"]').show();
            if (labels[p]) {
                $('.lbl-username').contents().first().replaceWith(labels[p].username);
                $('.lbl-key').contents().first().replaceWith(labels[p].key + ' ');
                $('.lbl-sender').text(labels[p].sender);
            }
        }
        $('#smsProvider').on('change', show); show();

        function estimate() {
            var size = Math.max(1, parseInt($('[name=send_batch_size]').val(), 10) || 1), pause = Math.max(0, parseInt($('[name=send_batch_pause]').val(), 10) || 0);
            var secs = Math.max(0, Math.ceil(200 / size) - 1) * pause, m = Math.floor(secs / 60), s = secs % 60;
            $('#speedEstimate').val(secs < 60 ? secs + ' seconds' : m + ' min' + (s ? ' ' + s + ' sec' : ''));
        }
        $('[name=send_batch_size],[name=send_batch_pause]').on('input', estimate); estimate();
    });
</script>
@endpush

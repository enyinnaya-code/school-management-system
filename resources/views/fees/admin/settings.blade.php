@extends('layouts.portal')
@section('content')
@if(session('fee_test'))
    <div class="alert {{ session('fee_test')['ok'] ? 'alert-success' : 'alert-danger' }}"><strong>{{ session('fee_test')['ok'] ? 'It worked.' : 'It did not work.' }}</strong> {{ session('fee_test')['message'] }}</div>
@endif

<form method="POST" action="{{ route('fees.admin.settings.save') }}" autocomplete="off">
    @csrf

    <div class="card">
        <div class="card-header d-flex justify-content-between">
            <h4>Pay online with Paystack</h4>
            @if($mode)<span class="badge badge-{{ $mode === 'live' ? 'success' : 'warning' }}">{{ $mode === 'live' ? 'live: real money' : 'test mode' }}</span>@else<span class="badge badge-secondary">not set up</span>@endif
        </div>
        <div class="card-body">
            <p>Paystack lets parents pay by card, bank app or USSD. Money goes into <strong>your</strong> Paystack account and then to your bank. The secret key is saved <strong>encrypted in the database</strong>; you never edit files on the server.</p>
            <div class="row">
                <div class="form-group col-md-6"><label>Public key</label><input name="paystack_public" class="form-control" placeholder="pk_live_..." value="{{ old('paystack_public', $publicKey) }}"></div>
                <div class="form-group col-md-6"><label>Secret key @if($secretSaved)<span class="badge badge-success">saved</span>@endif</label>
                    <input type="password" name="paystack_secret" class="form-control" autocomplete="new-password" placeholder="{{ $secretSaved ? '•••••••• (hidden: type to replace)' : 'sk_live_...' }}">
                    @if($secretSaved)<label class="mt-1"><input type="checkbox" name="clear_paystack_secret" value="1"> Remove the saved secret key</label>@endif</div>
            </div>

            <details class="mb-3" open><summary><strong>How to set up Paystack (about 10 minutes)</strong></summary>
                <ol class="mt-2">
                    <li>Create a business account at <code>paystack.com</code> and complete the "Go live" steps (business details and bank account). You can try everything first in <strong>test mode</strong>.</li>
                    <li>In the Paystack dashboard open <strong>Settings &rarr; API Keys &amp; Webhooks</strong>. Copy the <strong>Public key</strong> and <strong>Secret key</strong> (test keys start with <code>pk_test_</code> / <code>sk_test_</code>, live keys with <code>pk_live_</code> / <code>sk_live_</code>) into the boxes above.</li>
                    <li>On the same Paystack page, set the <strong>Webhook URL</strong> to the address below, and the <strong>Callback URL</strong> to the second address. This lets us record a payment even if the parent closes the browser too early.</li>
                    <li>Press <strong>Save &amp; test keys</strong>. Then make one small test payment from a parent account before telling parents.</li>
                </ol>
                <div class="form-group"><label>Webhook URL (copy into Paystack)</label><input class="form-control" readonly value="{{ $webhookUrl }}" onclick="this.select()"></div>
                <div class="form-group"><label>Callback URL (copy into Paystack)</label><input class="form-control" readonly value="{{ $callbackUrl }}" onclick="this.select()"></div>
                <small class="text-muted">Paystack can only reach these addresses when the website is online (on your server), not on a computer at home. Until then, parents come back to the portal after paying and the payment is still recorded when they return.</small>
            </details>
            <button name="action" value="test" class="btn btn-outline-primary">Save &amp; test keys</button>
        </div>
    </div>

    <div class="card">
        <div class="card-header"><h4>Bank accounts for transfers</h4></div>
        <div class="card-body">
            <p>Parents who prefer to transfer money see these accounts (with a copy button), then upload their proof of payment. Add up to three.</p>
            @foreach($banks as $i => $b)
            <div class="row border rounded p-2 mb-2">
                <div class="form-group col-md-4 mb-1"><label>Bank</label><input name="banks[{{ $i }}][bank]" class="form-control" placeholder="e.g. Zenith Bank" value="{{ old("banks.$i.bank", $b['bank'] ?? '') }}"></div>
                <div class="form-group col-md-5 mb-1"><label>Account name</label><input name="banks[{{ $i }}][name]" class="form-control" value="{{ old("banks.$i.name", $b['name'] ?? '') }}"></div>
                <div class="form-group col-md-3 mb-1"><label>Account number</label><input name="banks[{{ $i }}][number]" class="form-control" maxlength="30" value="{{ old("banks.$i.number", $b['number'] ?? '') }}"></div>
            </div>
            @endforeach
            <div class="form-group mt-3"><label>Message shown to parents (optional)</label>
                <textarea name="fee_instructions" rows="3" class="form-control" maxlength="1500" placeholder="e.g. Please write your child's name and class in the transfer narration. Fees are due before the second week of term.">{{ old('fee_instructions', $instructions) }}</textarea></div>
        </div>
    </div>

    <div class="card"><div class="card-body"><button name="action" value="save" class="btn btn-primary">Save settings</button></div></div>
</form>
@endsection

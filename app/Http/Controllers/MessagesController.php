<?php

namespace App\Http\Controllers;

use App\Models\AppSetting as S;
use App\Models\Broadcast;
use App\Models\SchoolClass;
use App\Services\Messaging\BroadcastService;
use App\Services\Messaging\EmailGateway;
use App\Services\Messaging\SmsGateway;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;

/**
 * Messages: send email, SMS and portal announcements to parents and staff, and see who received what.
 */
class MessagesController extends Controller
{
    private function guard(array $roles = [1, 2, 7, 8, 11]): void
    {
        abort_unless(in_array(Auth::user()->user_type, $roles), 403);
    }

    public function index()
    {
        $this->guard();

        return view('messages.index', ['broadcasts' => Broadcast::with('creator')->latest()->paginate(15)]);
    }

    public function compose()
    {
        $this->guard();

        return view('messages.compose', [
            'audiences' => Broadcast::AUDIENCES,
            'classes' => SchoolClass::with('section')->orderBy('section_id')->orderBy('id')->get(),
            'emailReady' => EmailGateway::configured(),
            'smsReady' => SmsGateway::configured(),
            'canSettings' => in_array(Auth::user()->user_type, [1, 2]),
        ]);
    }

    public function preview(Request $request, BroadcastService $svc)
    {
        $this->guard();
        $audience = $request->query('audience', 'all_parents');
        abort_unless(isset(Broadcast::AUDIENCES[$audience]), 422);

        return response()->json($svc->preview($audience, array_map('intval', (array) $request->query('classes', []))));
    }

    public function store(Request $request, BroadcastService $svc)
    {
        $this->guard();

        $data = $request->validate([
            'audience' => 'required|in:' . implode(',', array_keys(Broadcast::AUDIENCES)),
            'class_ids' => 'required_if:audience,class_parents|array',
            'class_ids.*' => 'integer|exists:school_classes,id',
            'channels' => 'required|array|min:1',
            'channels.*' => 'in:email,sms,portal',
            'subject' => 'nullable|string|max:150',
            'body' => 'required|string|max:3000',
            'is_public' => 'nullable|boolean',
        ], [
            'channels.required' => 'Choose at least one way to send: email, SMS or portal announcement.',
            'class_ids.required_if' => 'Choose at least one class.',
        ]);

        $channels = $data['channels'];
        if (in_array('email', $channels) && !EmailGateway::configured()) {
            return back()->withInput()->withErrors(['channels' => 'Email is not set up yet. Add the mail server in Messages > Settings first.']);
        }
        if (in_array('sms', $channels) && !SmsGateway::configured()) {
            return back()->withInput()->withErrors(['channels' => 'SMS is not set up yet. Add your SMS company details in Messages > Settings first.']);
        }
        if (in_array('email', $channels) && empty($data['subject'])) {
            return back()->withInput()->withErrors(['subject' => 'Add a subject for the email.']);
        }

        $broadcast = $svc->create(Auth::user(), $data);

        return redirect()->route('messages.show', $broadcast)
            ->with('success', $broadcast->total ? 'Message queued: it is being sent now.' : 'Posted as a portal announcement.');
    }

    public function show(Broadcast $broadcast, BroadcastService $svc)
    {
        $this->guard();

        return view('messages.show', [
            'b' => $broadcast,
            'progress' => $svc->progress($broadcast),
            'recipients' => $broadcast->recipients()->orderBy('id')->paginate(50),
        ]);
    }

    /** Sends the next batch; the page calls this until everyone has been handled. */
    public function process(Broadcast $broadcast, BroadcastService $svc)
    {
        $this->guard();

        if ($broadcast->status === 'done') {
            return response()->json($svc->progress($broadcast));
        }

        // two open tabs must never send the same people twice: only one batch runs at a time
        $lock = Cache::lock('broadcast:' . $broadcast->id, 120);
        if (!$lock->get()) {
            return response()->json($svc->progress($broadcast->refresh()) + ['busy' => true]);
        }
        try {
            return response()->json($svc->processBatch($broadcast->refresh()));
        } finally {
            $lock->release();
        }
    }

    public function retry(Broadcast $broadcast, BroadcastService $svc)
    {
        $this->guard();
        $n = $svc->retryFailed($broadcast);

        return redirect()->route('messages.show', $broadcast)->with($n ? 'success' : 'info', $n ? "Trying {$n} failed delivery again." : 'Nothing failed, so nothing to retry.');
    }

    /* ------------------------------------------------------------- settings */

    private const PLAIN = ['smtp_host', 'smtp_port', 'smtp_encryption', 'smtp_username', 'smtp_from', 'smtp_from_name',
        'sms_provider', 'sms_sender', 'sms_username', 'send_batch_size', 'send_batch_pause'];

    public function settings()
    {
        $this->guard([1, 2]);

        $v = [];
        foreach (self::PLAIN as $k) {
            $v[$k] = S::get($k, match ($k) { 'send_batch_size' => (string) BroadcastService::DEFAULT_BATCH, 'send_batch_pause' => (string) BroadcastService::DEFAULT_PAUSE, 'smtp_port' => '587', 'smtp_encryption' => 'tls', 'sms_provider' => 'none', default => '' });
        }

        return view('messages.settings', [
            'v' => $v,
            'providers' => SmsGateway::PROVIDERS,
            'saved' => ['smtp_password' => S::has('smtp_password'), 'sms_api_key' => S::has('sms_api_key')],
            'emailReady' => EmailGateway::configured(),
            'smsReady' => SmsGateway::configured(),
        ]);
    }

    public function saveSettings(Request $request)
    {
        $this->guard([1, 2]);

        $data = $request->validate([
            'smtp_host' => 'nullable|string|max:200',
            'smtp_port' => 'nullable|integer|min:1|max:65535',
            'smtp_encryption' => 'nullable|in:tls,ssl,none',
            'smtp_username' => 'nullable|string|max:200',
            'smtp_password' => 'nullable|string|max:300',
            'smtp_from' => 'nullable|email|max:200',
            'smtp_from_name' => 'nullable|string|max:150',
            'sms_provider' => 'required|in:' . implode(',', array_keys(SmsGateway::PROVIDERS)),
            'sms_sender' => 'nullable|string|max:30',
            'sms_username' => 'nullable|string|max:200',
            'send_batch_size' => 'required|integer|min:1|max:100',
            'send_batch_pause' => 'required|integer|min:0|max:3600',
            'sms_api_key' => 'nullable|string|max:300',
            'test_email' => 'nullable|email',
            'test_phone' => 'nullable|string|max:30',
            'action' => 'nullable|in:save,test_email,test_sms,check_sms',
        ]);

        foreach (self::PLAIN as $k) {
            S::put($k, isset($data[$k]) ? trim((string) $data[$k]) : null);
        }
        foreach (['smtp_password', 'sms_api_key'] as $k) {
            if (!empty($data[$k])) {
                S::put($k, trim($data[$k]));
            } elseif ($request->boolean('clear_' . $k)) {
                S::put($k, null);
            }
        }

        $back = redirect()->route('messages.settings')->with('success', 'Settings saved.');
        $action = $data['action'] ?? 'save';

        if ($action === 'test_email') {
            if (empty($data['test_email'])) {
                return $back->with('msg_test', ['ok' => false, 'message' => 'Type the email address that should receive the test.']);
            }
            [$ok, $err] = app(EmailGateway::class)->send($data['test_email'], 'Test', 'Test message from ' . school_name(), "This is a test email.\n\nIf you can read this, your school email is working.");

            return $back->with('msg_test', ['ok' => $ok, 'message' => $ok ? 'Test email sent to ' . $data['test_email'] . '. Check the inbox (and spam).' : 'Could not send: ' . $err]);
        }
        if ($action === 'check_sms') {
            [$ok, $msg] = app(SmsGateway::class)->check();

            return $back->with('msg_test', ['ok' => $ok, 'message' => $msg]);
        }
        if ($action === 'test_sms') {
            if (empty($data['test_phone'])) {
                return $back->with('msg_test', ['ok' => false, 'message' => 'Type the phone number that should receive the test SMS.']);
            }
            [$ok, $err] = app(SmsGateway::class)->send($data['test_phone'], 'Test SMS from ' . school_name() . '. Your school SMS is working.');

            return $back->with('msg_test', ['ok' => $ok, 'message' => $ok ? 'Test SMS sent to ' . $data['test_phone'] . '.' : 'Could not send: ' . $err]);
        }

        return $back;
    }
}

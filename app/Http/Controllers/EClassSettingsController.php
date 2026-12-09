<?php

namespace App\Http\Controllers;

use App\Models\EClassSetting as S;
use App\Services\MeetingService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;

/**
 * E-Classroom > Settings (administrators only): choose the video service and save its details.
 * Secrets are stored encrypted in the database, so nothing has to be edited in the .env file on the server.
 */
class EClassSettingsController extends Controller
{
    private const PLAIN = ['jitsi_domain', 'jaas_app_id', 'jaas_key_id', 'bbb_url', 'bbb_checksum', 'zoom_account_id', 'zoom_client_id'];

    private function guard(): void
    {
        abort_unless(Auth::user()->user_type == 1, 403); // super admin only
    }

    public function index()
    {
        $this->guard();

        $values = [];
        foreach (self::PLAIN as $k) {
            $values[$k] = S::get($k, $k === 'bbb_checksum' ? 'sha256' : '');
        }

        return view('eclass.settings', [
            'providers' => MeetingService::PROVIDERS,
            'active' => MeetingService::active(),
            'v' => $values,
            'saved' => collect(S::SECRETS)->mapWithKeys(fn ($k) => [$k => S::has($k)])->all(),
            'appUrl' => url('/'),
            'maxLive' => \App\Services\EClassLimits::maxLive(),
            'maxStudents' => \App\Services\EClassLimits::maxStudents(),
        ]);
    }

    public function save(Request $request)
    {
        $this->guard();

        $data = $request->validate([
            'provider' => 'required|in:' . implode(',', array_keys(MeetingService::PROVIDERS)),
            'jitsi_domain' => 'nullable|string|max:150',
            'jaas_app_id' => 'nullable|string|max:200',
            'jaas_key_id' => 'nullable|string|max:300',
            'jaas_private_key' => 'nullable|string|max:8000',
            'bbb_url' => 'nullable|url|max:300',
            'bbb_secret' => 'nullable|string|max:300',
            'bbb_checksum' => 'nullable|in:sha1,sha256',
            'zoom_account_id' => 'nullable|string|max:200',
            'zoom_client_id' => 'nullable|string|max:200',
            'zoom_client_secret' => 'nullable|string|max:300',
            'max_live_classes' => 'required|integer|min:0|max:50',
            'max_students_per_class' => 'required|integer|min:0|max:500',
        ]);

        if (!empty($data['jaas_private_key']) && !openssl_pkey_get_private($data['jaas_private_key'])) {
            throw ValidationException::withMessages(['jaas_private_key' => 'This is not a valid private key. Paste the whole file, including the BEGIN and END lines.']);
        }

        S::put('provider', $data['provider']);
        S::put('max_live_classes', (string) $data['max_live_classes']);
        S::put('max_students_per_class', (string) $data['max_students_per_class']);
        foreach (self::PLAIN as $k) {
            S::put($k, isset($data[$k]) ? trim($data[$k]) : null);
        }
        foreach (S::SECRETS as $k) {
            if (!empty($data[$k])) {
                S::put($k, trim($data[$k]));       // a new value replaces the saved one
            } elseif ($request->boolean('clear_' . $k)) {
                S::put($k, null);
            }                                       // blank = keep what is saved
        }

        $back = redirect()->route('eclass.settings');

        if ($request->boolean('test')) {
            [$ok, $message] = app(MeetingService::class)->test($data['provider']);

            return $back->with('success', 'Settings saved.')->with('eclass_test', ['ok' => $ok, 'message' => $message]);
        }

        return $back->with('success', 'Settings saved.');
    }
}

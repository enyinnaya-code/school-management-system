<?php

namespace App\Services;

use App\Models\EClassSession;
use App\Models\EClassSetting as S;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

/**
 * Video conferencing for the e-classroom. One provider is active at a time (set in E-Classroom > Settings);
 * every class remembers the provider it was scheduled on.
 *
 *   jitsi_public  free public Jitsi server, opens in a new tab
 *   jitsi_self    your own Jitsi server, embedded in the page
 *   jaas          8x8 Jitsi as a Service, embedded with a signed token
 *   bbb           BigBlueButton server (create + join through its API)
 *   zoom          Zoom account (meetings created through the API)
 *   link          the teacher pastes a Google Meet / Teams / Zoom link
 */
class MeetingService
{
    public const PROVIDERS = [
        'jitsi_public' => 'Jitsi Meet - free public server',
        'jitsi_self' => 'Jitsi Meet - your own server',
        'jaas' => 'Jitsi as a Service (8x8 JaaS)',
        'bbb' => 'BigBlueButton',
        'zoom' => 'Zoom (automatic meetings)',
        'link' => 'Paste a meeting link (Google Meet, Teams, Zoom...)',
    ];

    public static function active(): string
    {
        $p = S::get('provider', 'jitsi_public');

        return isset(self::PROVIDERS[$p]) ? $p : 'jitsi_public';
    }

    public static function label(?string $provider): string
    {
        return self::PROVIDERS[$provider ?: 'jitsi_public'] ?? 'Video class';
    }

    /* ---------------------------------------------------------------- scheduling */

    /** Called when a class is scheduled: remember the provider and prepare whatever it needs. */
    public function prepare(EClassSession $session, Request $request): void
    {
        $session->provider = self::active();

        if ($session->provider === 'link') {
            $session->meeting_url = $request->input('meeting_url');
        } elseif ($session->provider === 'zoom') {
            $this->createZoomMeeting($session);
        }
    }

    /* ---------------------------------------------------------------- joining */

    /**
     * What the join page should show for this person.
     * type: link (button to a URL) | embed (Jitsi inside the page) | enter (our own redirect) | error
     */
    public function plan(EClassSession $session, User $user, bool $host): array
    {
        $provider = $session->provider ?: 'jitsi_public';
        $room = 'StMarks-' . preg_replace('/[^A-Za-z0-9-]/', '', $session->room_name);

        switch ($provider) {
            case 'jitsi_public':
                $domain = 'meet.jit.si';
                $url = 'https://' . $domain . '/' . $room
                    . '#userInfo.displayName=' . rawurlencode('"' . $user->name . '"')
                    . '&config.startWithAudioMuted=' . ($host ? 'false' : 'true')
                    . '&config.disableDeepLinking=true';

                return ['type' => 'link', 'url' => $url, 'note' => 'The class opens in a new tab. The first person in may be asked to sign in as host.'];

            case 'jitsi_self':
                $domain = $this->domain(S::get('jitsi_domain'));
                if (!$domain) {
                    return $this->notConfigured();
                }

                return ['type' => 'embed', 'domain' => $domain, 'script' => 'https://' . $domain . '/external_api.js', 'room' => $room, 'jwt' => null, 'host' => $host];

            case 'jaas':
                if (!S::has('jaas_app_id') || !S::has('jaas_key_id') || !S::has('jaas_private_key')) {
                    return $this->notConfigured();
                }
                $app = S::get('jaas_app_id');
                $jwt = $this->jaasToken($user, $host);
                if (!$jwt) {
                    return ['type' => 'error', 'message' => 'The saved JaaS private key could not be read. Ask the administrator to check it in E-Classroom > Settings.'];
                }

                return ['type' => 'embed', 'domain' => '8x8.vc', 'script' => 'https://8x8.vc/' . $app . '/external_api.js', 'room' => $app . '/' . $room, 'jwt' => $jwt, 'host' => $host];

            case 'bbb':
                if (!S::has('bbb_url') || !S::has('bbb_secret')) {
                    return $this->notConfigured();
                }

                return ['type' => 'enter', 'note' => 'BigBlueButton opens in a new tab.'];

            case 'zoom':
                $url = $host ? ($this->zoomStartUrl($session) ?: $session->host_url) : $session->meeting_url;

                return $url
                    ? ['type' => 'link', 'url' => $url, 'note' => 'Zoom opens in a new tab or in the Zoom app.']
                    : ['type' => 'error', 'message' => 'This Zoom meeting has no link. Please schedule the class again.'];

            case 'link':
                return $session->meeting_url
                    ? ['type' => 'link', 'url' => $session->meeting_url, 'note' => 'The meeting opens in a new tab or in its app.']
                    : ['type' => 'error', 'message' => 'The teacher did not add a meeting link to this class.'];
        }

        return ['type' => 'error', 'message' => 'Unknown video service.'];
    }

    private function notConfigured(): array
    {
        return ['type' => 'error', 'message' => 'Live classes are not set up yet. The administrator needs to finish the video settings in E-Classroom > Settings.'];
    }

    private function domain(?string $d): ?string
    {
        $d = preg_replace('#^https?://#i', '', trim((string) $d));
        $d = rtrim(explode('/', $d)[0], '/');

        return preg_match('/^[A-Za-z0-9.\-]+(:\d+)?$/', $d) ? $d : null;
    }

    /* ---------------------------------------------------------------- JaaS */

    /** Signed token (RS256) that lets this person into a JaaS room; moderators can control the class. */
    private function jaasToken(User $user, bool $host): ?string
    {
        $key = openssl_pkey_get_private(S::get('jaas_private_key'));
        if (!$key) {
            return null;
        }
        $b64 = fn ($d) => rtrim(strtr(base64_encode($d), '+/', '-_'), '=');
        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT', 'kid' => S::get('jaas_key_id')];
        $payload = [
            'aud' => 'jitsi', 'iss' => 'chat', 'iat' => $now, 'nbf' => $now - 10, 'exp' => $now + 3 * 3600,
            'sub' => S::get('jaas_app_id'), 'room' => '*',
            'context' => [
                'user' => ['id' => (string) $user->id, 'name' => $user->name, 'avatar' => '', 'email' => (string) ($user->email ?? ''), 'moderator' => $host ? 'true' : 'false'],
                'features' => ['livestreaming' => 'false', 'recording' => 'false', 'transcription' => 'false', 'outbound-call' => 'false'],
            ],
        ];
        $data = $b64(json_encode($header)) . '.' . $b64(json_encode($payload));
        if (!openssl_sign($data, $sig, $key, OPENSSL_ALGO_SHA256)) {
            return null;
        }

        return $data . '.' . $b64($sig);
    }

    /* ---------------------------------------------------------------- BigBlueButton */

    private function bbbCall(string $call, array $params, bool $urlOnly = false)
    {
        $base = rtrim((string) S::get('bbb_url'), '/');
        if (!preg_match('#/bigbluebutton$#i', $base)) {
            $base .= '/bigbluebutton';
        }
        $algo = S::get('bbb_checksum', 'sha256') === 'sha1' ? 'sha1' : 'sha256';
        $query = http_build_query($params, '', '&', PHP_QUERY_RFC3986);
        $checksum = hash($algo, $call . $query . S::get('bbb_secret'));
        $url = $base . '/api/' . $call . '?' . ($query ? $query . '&' : '') . 'checksum=' . $checksum;

        return $urlOnly ? $url : Http::timeout(12)->get($url);
    }

    /** Create the BigBlueButton room if needed and return the personal join URL. */
    public function bbbJoinUrl(EClassSession $session, User $user, bool $host): string
    {
        $meetingId = 'stmarks-' . $session->id . '-' . $session->room_name;
        $res = $this->bbbCall('create', [
            'name' => $session->title,
            'meetingID' => $meetingId,
            'welcome' => 'Welcome to ' . $session->title,
            'duration' => (int) $session->duration_minutes,
            'record' => 'false',
        ]);
        $xml = @simplexml_load_string($res->body());
        if (!$xml || ((string) $xml->returncode !== 'SUCCESS' && (string) $xml->messageKey !== 'idNotUnique')) {
            throw new \RuntimeException('BigBlueButton refused to create the room: ' . ($xml ? (string) $xml->message : 'no answer from the server'));
        }

        return $this->bbbCall('join', [
            'fullName' => $user->name,
            'meetingID' => $meetingId,
            'userID' => (string) $user->id,
            'role' => $host ? 'MODERATOR' : 'VIEWER',
            'redirect' => 'true',
        ], true);
    }

    /* ---------------------------------------------------------------- Zoom */

    private function zoomToken(): string
    {
        $res = Http::timeout(12)->asForm()
            ->withBasicAuth((string) S::get('zoom_client_id'), (string) S::get('zoom_client_secret'))
            ->post('https://zoom.us/oauth/token', ['grant_type' => 'account_credentials', 'account_id' => S::get('zoom_account_id')]);
        if (!$res->ok() || !$res->json('access_token')) {
            throw new \RuntimeException('Zoom did not accept the saved credentials (' . ($res->json('reason') ?: $res->json('message') ?: 'HTTP ' . $res->status()) . ').');
        }

        return $res->json('access_token');
    }

    private function createZoomMeeting(EClassSession $session): void
    {
        if (!S::has('zoom_account_id') || !S::has('zoom_client_id') || !S::has('zoom_client_secret')) {
            throw new \RuntimeException('Zoom is not set up yet. The administrator must save the Zoom credentials in E-Classroom > Settings.');
        }
        $tz = config('app.timezone', 'UTC');
        $body = [
            'topic' => $session->title,
            'type' => 2,
            'start_time' => $session->start_time->copy()->shiftTimezone($tz)->utc()->format('Y-m-d\TH:i:s\Z'),
            'duration' => (int) $session->duration_minutes,
            'timezone' => $tz,
            'agenda' => (string) $session->description,
            'settings' => ['join_before_host' => false, 'waiting_room' => true, 'mute_upon_entry' => true],
        ];
        if ($session->password) {
            $body['password'] = substr(preg_replace('/[^A-Za-z0-9@\-_*]/', '', $session->password), 0, 10);
        }
        $res = Http::timeout(15)->withToken($this->zoomToken())->post('https://api.zoom.us/v2/users/me/meetings', $body);
        if (!$res->successful()) {
            throw new \RuntimeException('Zoom could not create the meeting: ' . ($res->json('message') ?: 'HTTP ' . $res->status()));
        }
        $session->meeting_url = $res->json('join_url');
        $session->host_url = $res->json('start_url');
        $session->external_id = (string) $res->json('id');
    }

    /** The host link expires after a while, so fetch a fresh one when the teacher starts the class. */
    private function zoomStartUrl(EClassSession $session): ?string
    {
        if (!$session->external_id) {
            return null;
        }
        try {
            $res = Http::timeout(12)->withToken($this->zoomToken())->get('https://api.zoom.us/v2/meetings/' . $session->external_id);

            return $res->successful() ? $res->json('start_url') : null;
        } catch (\Throwable $e) {
            return null;
        }
    }

    /* ---------------------------------------------------------------- connection test */

    /** @return array{0: bool, 1: string} */
    public function test(string $provider): array
    {
        try {
            switch ($provider) {
                case 'jitsi_public':
                    $r = Http::timeout(10)->get('https://meet.jit.si/external_api.js');

                    return [$r->ok(), $r->ok() ? 'meet.jit.si is reachable from this server.' : 'meet.jit.si answered with HTTP ' . $r->status() . '.'];

                case 'jitsi_self':
                    $d = $this->domain(S::get('jitsi_domain'));
                    if (!$d) {
                        return [false, 'Enter your Jitsi server address first.'];
                    }
                    $r = Http::timeout(10)->get('https://' . $d . '/external_api.js');

                    return [$r->ok(), $r->ok() ? "Your Jitsi server at $d answered correctly." : "Could not load https://$d/external_api.js (HTTP " . $r->status() . '). Check the address and that Jitsi is installed with HTTPS.'];

                case 'jaas':
                    if (!S::has('jaas_app_id') || !S::has('jaas_key_id') || !S::has('jaas_private_key')) {
                        return [false, 'Enter the App ID, API key ID and private key first.'];
                    }
                    $fake = new User(['name' => 'Test']);
                    $fake->id = 0;
                    if (!$this->jaasToken($fake, true)) {
                        return [false, 'The private key could not be read. Paste the whole key, including the BEGIN and END lines.'];
                    }
                    $r = Http::timeout(10)->get('https://8x8.vc/' . S::get('jaas_app_id') . '/external_api.js');

                    return [$r->ok(), $r->ok() ? 'The private key is valid and the App ID is known to 8x8.' : 'The key is valid, but 8x8 does not recognise this App ID (HTTP ' . $r->status() . ').'];

                case 'bbb':
                    if (!S::has('bbb_url') || !S::has('bbb_secret')) {
                        return [false, 'Enter the BigBlueButton URL and secret first.'];
                    }
                    $xml = @simplexml_load_string($this->bbbCall('getMeetings', [])->body());
                    if ($xml && (string) $xml->returncode === 'SUCCESS') {
                        return [true, 'BigBlueButton accepted the URL and secret.'];
                    }

                    return [false, 'BigBlueButton said: ' . ($xml ? (string) $xml->message : 'no valid answer. Check the URL.')];

                case 'zoom':
                    if (!S::has('zoom_account_id') || !S::has('zoom_client_id') || !S::has('zoom_client_secret')) {
                        return [false, 'Enter the Account ID, Client ID and Client secret first.'];
                    }
                    $this->zoomToken();

                    return [true, 'Zoom accepted the credentials.'];

                case 'link':
                    return [true, 'Nothing to test. Teachers paste a meeting link for each class.'];
            }
        } catch (\Throwable $e) {
            return [false, $e->getMessage()];
        }

        return [false, 'Unknown service.'];
    }
}

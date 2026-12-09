@include('includes.head')

<body>
    <div class="loader"></div>
    <div id="app">
        <div class="main-wrapper main-wrapper-1">
            <div class="navbar-bg"></div>
            @include('includes.right_top_nav')
            @include('includes.side_nav')

            <div class="main-content pt-5 mt-5">
                <section class="section mb-5 pb-1 px-0">
                    <div class="col-12">

                        @if(session('eclass_test'))
                            <div class="alert {{ session('eclass_test')['ok'] ? 'alert-success' : 'alert-danger' }}">
                                <strong>{{ session('eclass_test')['ok'] ? 'Connection test passed.' : 'Connection test failed.' }}</strong>
                                {{ session('eclass_test')['message'] }}
                            </div>
                        @endif
                        @if($errors->any())
                            <div class="alert alert-danger">@foreach($errors->all() as $e)<div>{{ $e }}</div>@endforeach</div>
                        @endif

                        <form method="POST" action="{{ route('eclass.settings.save') }}" autocomplete="off">
                            @csrf

                            <div class="card">
                                <div class="card-header"><h4>Video service for live classes</h4></div>
                                <div class="card-body">
                                    <p>Choose the service your live classes run on, then follow the steps shown under it. Anything secret you enter (keys, passwords) is saved <strong>encrypted in the database</strong>, so you never need to edit files on the server. Classes already scheduled keep the service they were created with.</p>

                                    <div class="form-group">
                                        <label>Active service</label>
                                        <select name="provider" id="provider" class="form-control" style="max-width:520px">
                                            @foreach($providers as $key => $label)
                                                <option value="{{ $key }}" {{ old('provider', $active) === $key ? 'selected' : '' }}>{{ $label }}</option>
                                            @endforeach
                                        </select>
                                    </div>

                                    {{-- quick comparison --}}
                                    <div class="table-responsive">
                                        <table class="table table-sm mb-0">
                                            <thead><tr><th>Service</th><th>Cost</th><th>Needs</th><th>Opens</th><th>Limits</th></tr></thead>
                                            <tbody>
                                            <tr><td>Jitsi public server</td><td>Free</td><td>Nothing</td><td>New tab</td><td>First person may need to sign in as host</td></tr>
                                            <tr><td>Jitsi own server</td><td>Free (you pay for the server)</td><td>A server with a domain name</td><td>Inside the portal</td><td>No time limit</td></tr>
                                            <tr><td>Jitsi as a Service (8x8)</td><td>Free tier, then paid</td><td>An 8x8 JaaS account</td><td>Inside the portal</td><td>Monthly user limit on the free tier</td></tr>
                                            <tr><td>BigBlueButton</td><td>Free (you pay for the server)</td><td>A large server with a domain name</td><td>New tab</td><td>No time limit; made for classes</td></tr>
                                            <tr><td>Zoom</td><td>Free account or paid</td><td>A Zoom account with an app</td><td>New tab / Zoom app</td><td>Free accounts: 40 minutes per group meeting</td></tr>
                                            <tr><td>Pasted link</td><td>Free</td><td>Nothing</td><td>New tab</td><td>Google Meet / Teams free: about 60 minutes per group call</td></tr>
                                            </tbody>
                                        </table>
                                    </div>
                                    <small class="text-muted">Free limits belong to each company and change from time to time. Check the current plan before relying on one.</small>
                                </div>
                            </div>

                            {{-- ============ JITSI PUBLIC ============ --}}
                            <div class="card prov" data-p="jitsi_public">
                                <div class="card-header"><h4>Jitsi Meet - free public server</h4></div>
                                <div class="card-body">
                                    <p>Nothing to set up. Teachers schedule a class and everyone joins it on <code>meet.jit.si</code> in a new tab.</p>
                                    <ol>
                                        <li>Choose this service above and press <strong>Save settings</strong>.</li>
                                        <li>The first person to enter a room (normally the teacher) may be asked to sign in once with Google, Facebook or GitHub so they become the host. Students join without an account.</li>
                                        <li>Tell teachers to join a few minutes early and to allow the camera and microphone when the browser asks.</li>
                                    </ol>
                                    <p class="mb-0"><small>This service is run by someone else, so it can change its rules. It cannot be shown inside the portal page; for that, use your own Jitsi server or JaaS.</small></p>
                                </div>
                            </div>

                            {{-- ============ JITSI SELF ============ --}}
                            <div class="card prov" data-p="jitsi_self">
                                <div class="card-header"><h4>Jitsi Meet - your own server</h4></div>
                                <div class="card-body">
                                    <div class="form-group" style="max-width:520px">
                                        <label>Your Jitsi address</label>
                                        <input name="jitsi_domain" class="form-control" placeholder="meet.yourschool.com" value="{{ old('jitsi_domain', $v['jitsi_domain']) }}">
                                        <small class="text-muted">Only the address, without https://. Classes are shown inside the portal page.</small>
                                    </div>

                                    <h6>Install Jitsi on your VPS</h6>
                                    <p>Use a <strong>separate server (or a separate fresh VPS)</strong> from this website: Jitsi takes over ports 80 and 443 and needs plenty of bandwidth. Recommended: Ubuntu 22.04, at least 4 GB RAM and 2 CPU cores, with a public IP address.</p>
                                    <ol>
                                        <li>Create a DNS <strong>A record</strong> such as <code>meet.yourschool.com</code> pointing to the server's IP address.</li>
                                        <li>Log in to the server over SSH and run the commands below one block at a time.</li>
                                        <li>When the installer asks for the hostname, type your address (for example <code>meet.yourschool.com</code>). Choose "Generate a new self-signed certificate", then run the Let's Encrypt script to get a real HTTPS certificate.</li>
                                        <li>Open the firewall ports, enter the address above and press <strong>Save &amp; test connection</strong>.</li>
                                    </ol>
                                    <div class="cmd-wrap"><button type="button" class="btn btn-sm btn-secondary copy">Copy</button><pre class="cmd">sudo apt update &amp;&amp; sudo apt install -y gnupg2 nginx-full curl apt-transport-https
sudo hostnamectl set-hostname meet.yourschool.com
echo "127.0.0.1 meet.yourschool.com" | sudo tee -a /etc/hosts</pre></div>
                                    <div class="cmd-wrap"><button type="button" class="btn btn-sm btn-secondary copy">Copy</button><pre class="cmd">curl -sL https://download.jitsi.org/jitsi-key.gpg.key | sudo gpg --dearmor -o /usr/share/keyrings/jitsi-keyring.gpg
echo "deb [signed-by=/usr/share/keyrings/jitsi-keyring.gpg] https://download.jitsi.org stable/" | sudo tee /etc/apt/sources.list.d/jitsi-stable.list
sudo apt update &amp;&amp; sudo apt install -y jitsi-meet</pre></div>
                                    <div class="cmd-wrap"><button type="button" class="btn btn-sm btn-secondary copy">Copy</button><pre class="cmd">sudo /usr/share/jitsi-meet/scripts/install-letsencrypt-cert.sh</pre></div>
                                    <div class="cmd-wrap"><button type="button" class="btn btn-sm btn-secondary copy">Copy</button><pre class="cmd">sudo ufw allow 80/tcp &amp;&amp; sudo ufw allow 443/tcp
sudo ufw allow 10000/udp &amp;&amp; sudo ufw allow 3478/udp &amp;&amp; sudo ufw allow 5349/tcp
sudo ufw allow OpenSSH &amp;&amp; sudo ufw enable</pre></div>
                                    <p class="mb-0"><small>Steps follow Jitsi's own quick-install guide; check <code>jitsi.github.io/handbook</code> if a step differs on your Ubuntu version. By default anyone with the room link can join. That is fine here because room names are long and random.</small></p>
                                </div>
                            </div>

                            {{-- ============ JAAS ============ --}}
                            <div class="card prov" data-p="jaas">
                                <div class="card-header"><h4>Jitsi as a Service (8x8 JaaS)</h4></div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="form-group col-md-6">
                                            <label>App ID</label>
                                            <input name="jaas_app_id" class="form-control" placeholder="vpaas-magic-cookie-1234abcd..." value="{{ old('jaas_app_id', $v['jaas_app_id']) }}">
                                        </div>
                                        <div class="form-group col-md-6">
                                            <label>API key ID</label>
                                            <input name="jaas_key_id" class="form-control" placeholder="vpaas-magic-cookie-1234abcd.../a1b2c3" value="{{ old('jaas_key_id', $v['jaas_key_id']) }}">
                                        </div>
                                        <div class="form-group col-md-12">
                                            <label>Private key @if($saved['jaas_private_key'])<span class="badge badge-success">saved</span>@endif</label>
                                            <textarea name="jaas_private_key" rows="4" class="form-control" placeholder="{{ $saved['jaas_private_key'] ? 'A key is saved (hidden). Paste a new one only to replace it.' : '-----BEGIN PRIVATE KEY-----' }}"></textarea>
                                            @if($saved['jaas_private_key'])<label class="mt-1"><input type="checkbox" name="clear_jaas_private_key" value="1"> Remove the saved key</label>@endif
                                        </div>
                                    </div>

                                    <h6>Get your JaaS details</h6>
                                    <ol>
                                        <li>Go to <code>jaas.8x8.vc</code> and sign up (free tier available).</li>
                                        <li>In the JaaS console copy your <strong>App ID</strong> (it starts with <code>vpaas-magic-cookie-</code>).</li>
                                        <li>Open <strong>API Keys</strong>, press <strong>Add API key</strong> and <strong>Generate</strong>. Download the private key file and copy the <strong>Key ID</strong> exactly as shown (it contains a slash).</li>
                                        <li>Open the downloaded <code>.pk</code> / <code>.pem</code> file in Notepad and paste its whole contents into the Private key box above.</li>
                                        <li>Press <strong>Save &amp; test connection</strong>. The key is encrypted before it is saved and is never shown again.</li>
                                    </ol>
                                    <p class="mb-0"><small>Teachers and admins join as moderators; students join as participants. Classes are shown inside the portal page. The free tier has a limit on monthly active users: check 8x8's current terms.</small></p>
                                </div>
                            </div>

                            {{-- ============ BBB ============ --}}
                            <div class="card prov" data-p="bbb">
                                <div class="card-header"><h4>BigBlueButton</h4></div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="form-group col-md-6">
                                            <label>BigBlueButton URL</label>
                                            <input name="bbb_url" class="form-control" placeholder="https://bbb.yourschool.com/bigbluebutton/" value="{{ old('bbb_url', $v['bbb_url']) }}">
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label>Shared secret @if($saved['bbb_secret'])<span class="badge badge-success">saved</span>@endif</label>
                                            <input type="password" name="bbb_secret" class="form-control" autocomplete="new-password" placeholder="{{ $saved['bbb_secret'] ? '•••••••• (hidden: type to replace)' : 'Paste the secret' }}">
                                            @if($saved['bbb_secret'])<label class="mt-1"><input type="checkbox" name="clear_bbb_secret" value="1"> Remove the saved secret</label>@endif
                                        </div>
                                        <div class="form-group col-md-2">
                                            <label>Checksum</label>
                                            <select name="bbb_checksum" class="form-control">
                                                <option value="sha256" {{ $v['bbb_checksum'] !== 'sha1' ? 'selected' : '' }}>SHA-256</option>
                                                <option value="sha1" {{ $v['bbb_checksum'] === 'sha1' ? 'selected' : '' }}>SHA-1</option>
                                            </select>
                                        </div>
                                    </div>

                                    <h6>Install BigBlueButton on your VPS</h6>
                                    <p>BigBlueButton is built for classes (whiteboard, breakout rooms, polls, recording). It needs <strong>its own server</strong>: Ubuntu 22.04, 64-bit, at least 8 CPU cores and 16 GB RAM, ports 80, 443 and 16384-32768/udp open, and a domain name pointing to the server. It must not share the server with this website.</p>
                                    <ol>
                                        <li>Create a DNS <strong>A record</strong>, for example <code>bbb.yourschool.com</code>, pointing to the new server.</li>
                                        <li>Log in as root over SSH and run the installer (replace the address and your email):</li>
                                    </ol>
                                    <div class="cmd-wrap"><button type="button" class="btn btn-sm btn-secondary copy">Copy</button><pre class="cmd">wget -qO- https://raw.githubusercontent.com/bigbluebutton/bbb-install/v3.0.x-release/bbb-install.sh | bash -s -- -v jammy-300 -s bbb.yourschool.com -e you@yourschool.com -w</pre></div>
                                    <ol start="3">
                                        <li>When it finishes (it can take 15 to 30 minutes), print the address and secret:</li>
                                    </ol>
                                    <div class="cmd-wrap"><button type="button" class="btn btn-sm btn-secondary copy">Copy</button><pre class="cmd">sudo bbb-conf --secret</pre></div>
                                    <ol start="4">
                                        <li>Paste the <strong>URL</strong> and <strong>Secret</strong> into the boxes above and press <strong>Save &amp; test connection</strong>.</li>
                                    </ol>
                                    <p class="mb-0"><small>The install command and version name come from BigBlueButton's own guide and change with new releases: check <code>docs.bigbluebutton.org</code> for the current line. Teachers and admins join as moderators, students as viewers.</small></p>
                                </div>
                            </div>

                            {{-- ============ ZOOM ============ --}}
                            <div class="card prov" data-p="zoom">
                                <div class="card-header"><h4>Zoom (automatic meetings)</h4></div>
                                <div class="card-body">
                                    <div class="row">
                                        <div class="form-group col-md-4">
                                            <label>Account ID</label>
                                            <input name="zoom_account_id" class="form-control" value="{{ old('zoom_account_id', $v['zoom_account_id']) }}">
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label>Client ID</label>
                                            <input name="zoom_client_id" class="form-control" value="{{ old('zoom_client_id', $v['zoom_client_id']) }}">
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label>Client secret @if($saved['zoom_client_secret'])<span class="badge badge-success">saved</span>@endif</label>
                                            <input type="password" name="zoom_client_secret" class="form-control" autocomplete="new-password" placeholder="{{ $saved['zoom_client_secret'] ? '•••••••• (hidden: type to replace)' : 'Paste the secret' }}">
                                            @if($saved['zoom_client_secret'])<label class="mt-1"><input type="checkbox" name="clear_zoom_client_secret" value="1"> Remove the saved secret</label>@endif
                                        </div>
                                    </div>

                                    <h6>Create the Zoom app (once)</h6>
                                    <ol>
                                        <li>Sign in at <code>marketplace.zoom.us</code> with the school's Zoom account. Choose <strong>Develop &rarr; Build App</strong>.</li>
                                        <li>Pick <strong>Server-to-Server OAuth App</strong>, give it a name such as "School e-classroom" and create it.</li>
                                        <li>Copy the <strong>Account ID</strong>, <strong>Client ID</strong> and <strong>Client Secret</strong> into the boxes above.</li>
                                        <li>On the <strong>Scopes</strong> tab add the permission to create and view meetings (for example <code>meeting:write:meeting:admin</code> and <code>meeting:read:meeting:admin</code>; Zoom may name them slightly differently).</li>
                                        <li>On the last tab press <strong>Activate</strong>, then come back here and press <strong>Save &amp; test connection</strong>.</li>
                                    </ol>
                                    <p class="mb-0"><small>When a teacher schedules a class, a Zoom meeting is created automatically (with a waiting room). Free Zoom accounts end group meetings after 40 minutes; a paid licence removes that limit.</small></p>
                                </div>
                            </div>

                            {{-- ============ LINK ============ --}}
                            <div class="card prov" data-p="link">
                                <div class="card-header"><h4>Paste a meeting link (Google Meet, Teams, Zoom...)</h4></div>
                                <div class="card-body">
                                    <p>No setup and no keys. When a teacher schedules a class, a <strong>Meeting link</strong> box appears and they paste a link from any service. The portal handles the timetable and the Join button; the call runs on that service.</p>
                                    <h6>How a teacher gets a link</h6>
                                    <ul>
                                        <li><strong>Google Meet:</strong> open <code>meet.google.com</code> &rarr; <em>New meeting</em> &rarr; <em>Create a meeting for later</em> &rarr; copy the link.</li>
                                        <li><strong>Microsoft Teams:</strong> in Calendar choose <em>New meeting</em> or <em>Meet now</em>, then copy the join link.</li>
                                        <li><strong>Zoom:</strong> schedule a meeting in Zoom (or use your personal meeting link) and copy the invite link.</li>
                                    </ul>
                                    <p class="mb-0"><small>Anyone with the link can join, so teachers should not post it publicly. Free plans on these services limit the length of group calls.</small></p>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-header"><h4>Limits for live classes</h4></div>
                                <div class="card-body">
                                    <p>The video itself runs on the video service, not on the school server. These limits stop a rush of people opening the portal at once and keep each class inside what your video service can carry. Teachers and staff are never turned away. Enter 0 for no limit.</p>
                                    <div class="row">
                                        <div class="form-group col-md-4">
                                            <label>Most classes running at the same time</label>
                                            <input type="number" name="max_live_classes" class="form-control" min="0" max="50" required value="{{ old('max_live_classes', $maxLive) }}">
                                            <small class="text-muted">A teacher cannot book a class if this many are already booked for that time.</small>
                                        </div>
                                        <div class="form-group col-md-4">
                                            <label>Most students in one class</label>
                                            <input type="number" name="max_students_per_class" class="form-control" min="0" max="500" required value="{{ old('max_students_per_class', $maxStudents) }}">
                                            <small class="text-muted">Once this many students have joined, others are told the class is full.</small>
                                        </div>
                                    </div>
                                    <table class="table table-sm mb-2">
                                        <thead><tr><th>Video service</th><th>Sensible students per class</th></tr></thead>
                                        <tbody>
                                            <tr><td>Free public Jitsi</td><td>30 to 50 (video gets choppy above that)</td></tr>
                                            <tr><td>Zoom (free)</td><td>up to 100, and meetings stop after 40 minutes</td></tr>
                                            <tr><td>Google Meet / Teams link</td><td>25 to 100 depending on your plan</td></tr>
                                            <tr><td>Your own Jitsi / BigBlueButton</td><td>needs its own bigger server: about 25 to 50 per 4 CPU / 8 GB</td></tr>
                                        </tbody>
                                    </table>
                                    <small class="text-muted">For a 2 CPU / 2 GB school server with an outside video service, 3 classes at a time and 50 students each is a safe start.</small>
                                </div>
                            </div>

                            <div class="card">
                                <div class="card-body d-flex flex-wrap" style="gap:.6rem">
                                    <button type="submit" class="btn btn-primary">Save settings</button>
                                    <button type="submit" name="test" value="1" class="btn btn-outline-primary">Save &amp; test connection</button>
                                    <a href="{{ route('eclass.index') }}" class="btn btn-secondary">Back to classes</a>
                                </div>
                            </div>
                        </form>

                    </div>
                </section>
            </div>
        </div>
        @include('includes.footer')
    </div>

    <style>
        .cmd-wrap{position:relative;margin-bottom:.8rem}
        .cmd-wrap .copy{position:absolute;right:8px;top:8px}
        pre.cmd{background:#0d1b3e;color:#fff !important;padding:14px 70px 14px 14px;border-radius:3px;margin:0;white-space:pre-wrap;word-break:break-all;font-size:.82rem;line-height:1.5}
        .prov{display:none}
    </style>
    <script>
        $(function () {
            function show() {
                var p = $('#provider').val();
                $('.prov').hide().filter('[data-p="' + p + '"]').show();
            }
            $('#provider').on('change', show);
            show();

            $('.copy').on('click', function () {
                var btn = this, text = $(this).next('pre').text();
                var done = function () { $(btn).text('Copied'); setTimeout(function () { $(btn).text('Copy'); }, 1500); };
                if (navigator.clipboard) { navigator.clipboard.writeText(text).then(done); }
                else { var t = $('<textarea>').val(text).appendTo('body').select(); document.execCommand('copy'); t.remove(); done(); }
            });
        });
    </script>
</body>

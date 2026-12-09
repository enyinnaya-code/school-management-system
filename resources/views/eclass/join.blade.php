@include('includes.head')

@php
    $open = $session->is_active && ($session->isOngoing() || $session->start_time->isFuture());
@endphp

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
                        <div class="card">
                            <div class="card-header d-flex justify-content-between">
                                <h4>{{ $session->title }}</h4>
                                @if($host && $session->is_active)
                                <form action="{{ route('eclass.end', $session->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    <button type="submit" class="btn btn-danger btn-sm"
                                        data-confirm-title="End this class"
                                        data-confirm="End “{{ $session->title }}”? It will be marked as ended and students will no longer see a Join button."
                                        data-confirm-yes="Yes, end class" data-confirm-type="danger">End Class</button>
                                </form>
                                @endif
                            </div>

                            <div class="card-body">
                                <div class="row">
                                    <div class="col-md-6">
                                        <p><strong>Teacher:</strong> {{ $session->teacher?->name ?? '-' }}</p>
                                        <p><strong>Subject:</strong> {{ $session->course?->course_name ?? 'General' }}</p>
                                        <p><strong>Class:</strong> {{ $session->schoolClass?->name ?? 'All Classes' }}</p>
                                    </div>
                                    <div class="col-md-6">
                                        <p><strong>Starts:</strong> {{ $session->start_time->format('d M Y, h:i A') }}</p>
                                        <p><strong>Duration:</strong> {{ $session->duration_minutes }} minutes</p>
                                        @if($session->password)<p><strong>Class password:</strong> {{ $session->password }} <small>(enter it if the room asks)</small></p>@endif
                                    </div>
                                </div>

                                @if($session->description)
                                <p><strong>About this class:</strong> {{ $session->description }}</p>
                                @endif

                                <hr>

                                @if(!$open)
                                    <p class="mb-3">This class has ended.</p>
                                    <a href="{{ route('eclass.index') }}" class="btn btn-secondary">Back to classes</a>

                                @elseif($plan['type'] === 'error')
                                    <div class="alert alert-danger mb-3">{{ $plan['message'] }}</div>
                                    <a href="{{ route('eclass.index') }}" class="btn btn-secondary">Back to classes</a>

                                @elseif($plan['type'] === 'embed')
                                    <p class="mb-2">Allow your camera and microphone when the browser asks.@unless($host) Please keep your microphone off unless the teacher asks you to speak.@endunless</p>
                                    <div id="video-container" style="width:100%;height:620px;border:1px solid #dfe3ec;border-radius:3px;"></div>

                                @else
                                    <p>
                                        @if($host) You are the host: join a few minutes early and allow your camera and microphone when the browser asks.
                                        @else Please join on time and keep your microphone off unless the teacher asks you to speak.
                                        @endif
                                    </p>
                                    <a href="{{ $plan['type'] === 'enter' ? route('eclass.enter', $session->id) : $plan['url'] }}" target="_blank" rel="noopener" class="btn btn-primary btn-lg">
                                        {{ $host ? 'Start the live class' : 'Join the live class' }}
                                    </a>
                                    <a href="{{ route('eclass.index') }}" class="btn btn-secondary btn-lg ml-2">Back to classes</a>
                                    @if(!empty($plan['note']))<p class="mt-3 mb-0"><small>{{ $plan['note'] }}</small></p>@endif
                                @endif
                            </div>
                        </div>
                    </div>
                </section>
            </div>
        </div>
        @include('includes.edit_footer')
    </div>

    @if($open && $plan['type'] === 'embed')
    <script src="{{ $plan['script'] }}"></script>
    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (typeof JitsiMeetExternalAPI === 'undefined') {
                document.getElementById('video-container').innerHTML = '<div class="p-4">The video service could not be loaded. Check that the server address in E-Classroom &gt; Settings is correct and uses HTTPS.</div>';
                return;
            }
            var host = @json((bool) $host);
            var api = new JitsiMeetExternalAPI(@json($plan['domain']), {
                roomName: @json($plan['room']),
                width: '100%',
                height: 620,
                parentNode: document.getElementById('video-container'),
                @if(!empty($plan['jwt'])) jwt: @json($plan['jwt']), @endif
                userInfo: { displayName: @json(Auth::user()->name) },
                configOverwrite: { startWithAudioMuted: !host, prejoinPageEnabled: false, disableDeepLinking: true },
                interfaceConfigOverwrite: { DISABLE_VIDEO_BACKGROUND: true }
            });
            api.addEventListener('videoConferenceLeft', function () { window.location.href = @json(route('eclass.index')); });
        });
    </script>
    @endif
</body>

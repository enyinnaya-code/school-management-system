@include('includes.head')

<body>
    <div class="loader"></div>
    <div id="app">
        <div class="main-wrapper main-wrapper-1">
            <div class="navbar-bg"></div>
            @include('includes.right_top_nav')
            @include('includes.side_nav')

            <!-- Main Content -->
            <div class="main-content pt-5 mt-5">
                <section class="section mb-5 pb-1 px-0">
                    <div class="col-12">
                        <form action="{{ route('settings.signatures.save') }}" method="POST" enctype="multipart/form-data">
                            @csrf

                            <div class="card">
                                <div class="card-header">
                                    <h4>Report Signatures</h4>
                                </div>
                                <div class="card-body">
                                    @if(session('success'))
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            {{ session('success') }}
                                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                                        </div>
                                    @endif
                                    @if(session('warning'))
                                        <div class="alert alert-warning alert-dismissible fade show" role="alert">
                                            <i class="fas fa-exclamation-triangle"></i> {{ session('warning') }}
                                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                                        </div>
                                    @endif
                                    @if($errors->any())
                                        <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                            <ul class="mb-0">
                                                @foreach($errors->all() as $error)
                                                    <li>{{ $error }}</li>
                                                @endforeach
                                            </ul>
                                            <button type="button" class="close" data-dismiss="alert">&times;</button>
                                        </div>
                                    @endif

                                    <p class="text-muted">
                                        These images print on the signature line of each level's report card.
                                        Upload a PNG with a transparent background - a plain white-background PNG
                                        will print as a white box over the line.
                                    </p>
                                </div>
                            </div>

                            <div class="row mt-3">
                                @foreach($levels as $level)
                                @php
                                    $sig = $signatures->get($level);
                                @endphp
                                <div class="col-md-4">
                                    <div class="card">
                                        <div class="card-header">
                                            <h6 class="mb-0">{{ ucfirst($level) }}</h6>
                                        </div>
                                        <div class="card-body">
                                            <div class="text-center mb-3 p-3"
                                                 style="background-image: linear-gradient(45deg, #eee 25%, transparent 25%), linear-gradient(-45deg, #eee 25%, transparent 25%), linear-gradient(45deg, transparent 75%, #eee 75%), linear-gradient(-45deg, transparent 75%, #eee 75%); background-size: 16px 16px; background-position: 0 0, 0 8px, 8px -8px, -8px 0px; min-height: 100px;">
                                                @if($sig && $sig->file_path && \Illuminate\Support\Facades\Storage::disk('public')->exists($sig->file_path))
                                                    <img src="{{ asset('storage/' . $sig->file_path) }}"
                                                         alt="{{ ucfirst($level) }} signature"
                                                         style="max-height: 90px; max-width: 100%;">
                                                @else
                                                    <span class="text-muted">No signature set</span>
                                                @endif
                                            </div>

                                            <div class="form-group">
                                                <label>Replace signature <small class="text-muted">(PNG, max 2MB)</small></label>
                                                <input type="file" name="signatures[{{ $level }}][file]" class="form-control" accept="image/png">
                                            </div>

                                            <div class="form-group">
                                                <label>Title <small class="text-muted">(optional override)</small></label>
                                                <input type="text" name="signatures[{{ $level }}][title]" class="form-control"
                                                       value="{{ old('signatures.' . $level . '.title', $sig->title ?? '') }}"
                                                       placeholder="{{ $defaultTitles[$level] }}">
                                            </div>

                                            <div class="form-group">
                                                <label>Name <small class="text-muted">(optional, printed under the image)</small></label>
                                                <input type="text" name="signatures[{{ $level }}][name]" class="form-control"
                                                       value="{{ old('signatures.' . $level . '.name', $sig->name ?? '') }}"
                                                       placeholder="e.g. Mrs. Jane Doe">
                                            </div>

                                            @if($sig && $sig->file_path)
                                            <div class="form-check">
                                                <input type="checkbox" class="form-check-input" name="signatures[{{ $level }}][remove]"
                                                       value="1" id="remove_{{ $level }}">
                                                <label class="form-check-label text-danger" for="remove_{{ $level }}">
                                                    Remove this signature
                                                </label>
                                            </div>
                                            @endif
                                        </div>
                                    </div>
                                </div>
                                @endforeach
                            </div>

                            <div class="card">
                                <div class="card-footer text-left">
                                    <button class="btn btn-primary" type="submit">Save Signatures</button>
                                </div>
                            </div>
                        </form>
                    </div>
                </section>
            </div>
        </div>
        @include('includes.footer')
    </div>
</body>
</html>

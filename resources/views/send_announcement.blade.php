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
                        <div class="card">
                            <form class="needs-validation col-md-12" method="POST" novalidate action="{{ route('announcements.store') }}">
                                @csrf

                                <div class="card-header">
                                    <h4>Send Announcement</h4>
                                </div>
                                <div class="card-body">

                                    <div class="form-group row mb-4">
                                        <label class="col-form-label text-md-left col-12 col-md-12 col-lg-12">Content</label>
                                        <div class="col-sm-12 col-md-12">
                                            <textarea
                                                id="announcementContent"
                                                name="content"
                                                class="summernote-simple form-control"
                                                required
                                                maxlength="500"></textarea>
                                            <small id="charCount" class="form-text text-muted">0 / 500 characters used</small>

                                        </div>
                                    </div>

                                    <div class="border rounded p-3 mb-4">
                                        <strong>Also send it by email or SMS?</strong>
                                        <div class="mt-2 d-flex flex-wrap align-items-center" style="gap:1rem">
                                            <label class="mb-0"><input type="checkbox" name="also[]" value="email"> Email</label>
                                            <label class="mb-0"><input type="checkbox" name="also[]" value="sms"> SMS</label>
                                            <select name="also_audience" class="form-control form-control-sm" style="max-width:260px">
                                                @foreach(\App\Models\Broadcast::AUDIENCES as $k => $l)
                                                    @if($k !== 'class_parents')<option value="{{ $k }}">{{ $l }}</option>@endif
                                                @endforeach
                                            </select>
                                        </div>
                                        <small class="text-muted">For one class only, or to see who received it, use <a href="{{ route('messages.compose') }}">Messages</a>.</small>
                                    </div>

                                    <div class="custom-control custom-checkbox mb-4">
                                        <input type="checkbox" class="custom-control-input" id="is_public" name="is_public" value="1" >
                                        <label class="custom-control-label" for="is_public">Also show this on the public school website (News)</label>
                                    </div>

                                    <button type="submit" class="btn btn-primary">Send</button>
                                </div>
                            </form>


                        </div>
                    </div>
                </section>
            </div>
        </div>
    </div>


    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const textarea = document.getElementById('announcementContent');
            const charCount = document.getElementById('charCount');
            const maxChars = 500;

            // Initialize Summernote if not already initialized
            if (typeof $(textarea).summernote !== 'function') {
                console.warn('Summernote not initialized properly');
            } else {
                // Ensure Summernote is initialized
                $(textarea).summernote({
                    height: 150,
                    toolbar: [
                        ['style', ['style']],
                        ['font', ['bold', 'underline', 'italic']],
                        ['para', ['ul', 'ol', 'paragraph']],
                        ['insert', ['link']]
                    ],
                    callbacks: {
                        // This callback runs when the editor content changes
                        onChange: function(contents) {
                            updateCharCount(contents);
                        }
                    }
                });
            }

            function updateCharCount(contents) {
                // Remove HTML tags to get just the text content
                const textOnly = contents.replace(/<[^>]*>/g, '');
                // Count remaining characters
                const currentLength = textOnly.length;

                // Update the counter display
                charCount.textContent = `${currentLength} / ${maxChars} characters used`;

                // Visual indicator when approaching/exceeding limit
                if (currentLength > maxChars) {
                    charCount.classList.add('text-danger');
                    charCount.classList.remove('text-muted', 'text-warning');
                } else if (currentLength > maxChars * 0.8) {
                    charCount.classList.add('text-warning');
                    charCount.classList.remove('text-muted', 'text-danger');
                } else {
                    charCount.classList.add('text-muted');
                    charCount.classList.remove('text-danger', 'text-warning');
                }
            }

            // For the form submission validation
            document.querySelector('form.needs-validation').addEventListener('submit', function(event) {
                const contents = $(textarea).summernote('code');
                const textOnly = contents.replace(/<[^>]*>/g, '');

                if (textOnly.length > maxChars) {
                    event.preventDefault();
                    event.stopPropagation();
                    alert(`Your announcement exceeds the maximum of ${maxChars} characters. Please shorten your text.`);
                }
            });

            // Initialize character count on page load
            const initialContent = $(textarea).summernote('code') || '';
            updateCharCount(initialContent);
        });
    </script>


    @include('includes.edit_footer')
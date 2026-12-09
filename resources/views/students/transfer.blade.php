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

                    <div class="card">
                        <div class="section-header">
                            <h1><i class="fas fa-sign-out-alt"></i> Transfer Student</h1>
                            <div class="section-header-breadcrumb">
                                <div class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></div>
                                <div class="breadcrumb-item"><a href="{{ route('students.index') }}">Students</a></div>
                                <div class="breadcrumb-item"><a href="{{ route('students.transfers.index') }}">Transferred Students</a></div>
                                <div class="breadcrumb-item active">Transfer</div>
                            </div>
                        </div>

                        @if(session('success'))
                        <div class="alert alert-success alert-dismissible fade show mx-3" role="alert">
                            {{ session('success') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                        @endif
                        @if(session('error'))
                        <div class="alert alert-danger alert-dismissible fade show mx-3" role="alert">
                            {{ session('error') }}
                            <button type="button" class="close" data-dismiss="alert" aria-label="Close"><span aria-hidden="true">&times;</span></button>
                        </div>
                        @endif
                        @if($errors->any())
                        <div class="alert alert-danger mx-3">
                            <ul class="mb-0">
                                @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif

                        <!-- New transfer -->
                        <div class="card-body">
                            <div class="alert alert-info">
                                <i class="fas fa-info-circle"></i>
                                Use this for students who have left to join another school. They are taken off the
                                class list straight away, so they stop occupying a place in the class and are skipped
                                during promotion. Their results are kept. They are listed under Transferred Students, where a transfer can be reverted.
                            </div>

                            <form method="POST" action="{{ route('students.transfers.store') }}" id="transferForm">
                                @csrf
                                <div class="row">
                                    <div class="form-group col-md-4">
                                        <label for="transfer_class">Class</label>
                                        <select id="transfer_class" class="form-control">
                                            <option value="">Select class</option>
                                            @foreach($sections as $section)
                                            <optgroup label="{{ $section->section_name }}">
                                                @foreach($section->classes as $class)
                                                <option value="{{ $class->id }}">{{ $class->name }}</option>
                                                @endforeach
                                            </optgroup>
                                            @endforeach
                                        </select>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label for="transfer_date">Transfer date</label>
                                        <input type="date" name="transfer_date" id="transfer_date" class="form-control"
                                            value="{{ old('transfer_date', now()->toDateString()) }}" required>
                                    </div>
                                    <div class="form-group col-md-4">
                                        <label for="destination_school">New school <small class="text-muted">(optional)</small></label>
                                        <input type="text" name="destination_school" id="destination_school" class="form-control"
                                            maxlength="255" value="{{ old('destination_school') }}">
                                    </div>
                                </div>
                                <div class="form-group">
                                    <label for="reason">Reason / note <small class="text-muted">(optional)</small></label>
                                    <input type="text" name="reason" id="reason" class="form-control" maxlength="1000"
                                        value="{{ old('reason') }}">
                                </div>

                                <div id="studentPicker" style="display:none;">
                                    <div class="d-flex justify-content-between align-items-center mb-2">
                                        <strong>Students in <span id="pickedClassName"></span>
                                            (<span id="studentCount">0</span>)</strong>
                                        <label class="mb-0"><input type="checkbox" id="checkAll"> Select all</label>
                                    </div>
                                    <div id="studentList" class="row" style="max-height:320px; overflow-y:auto;"></div>
                                </div>
                                <p id="pickerEmpty" class="text-muted" style="display:none;">No active students in this class.</p>

                                <button type="submit" class="btn btn-danger mt-3" id="transferBtn" disabled>
                                    <i class="fas fa-sign-out-alt"></i> Transfer selected (<span id="selectedCount">0</span>)
                                </button>
                            </form>
                        </div>
                    </div>

                </section>
            </div>
        </div>
    </div>

    @include('includes.edit_footer')

    <script>
        (function () {
            const classSelect = document.getElementById('transfer_class');
            const picker = document.getElementById('studentPicker');
            const list = document.getElementById('studentList');
            const empty = document.getElementById('pickerEmpty');
            const checkAll = document.getElementById('checkAll');
            const btn = document.getElementById('transferBtn');
            const selectedCount = document.getElementById('selectedCount');
            const urlTemplate = "{{ route('students.transfers.class_students', ':id') }}";

            function escapeHtml(value) {
                const div = document.createElement('div');
                div.textContent = value == null ? '' : value;
                return div.innerHTML;
            }

            function refreshCount() {
                const boxes = list.querySelectorAll('input[name="student_ids[]"]');
                const checked = list.querySelectorAll('input[name="student_ids[]"]:checked');
                selectedCount.textContent = checked.length;
                btn.disabled = checked.length === 0;
                checkAll.checked = boxes.length > 0 && checked.length === boxes.length;
            }

            classSelect.addEventListener('change', function () {
                list.innerHTML = '';
                picker.style.display = 'none';
                empty.style.display = 'none';
                refreshCount();

                if (!this.value) {
                    return;
                }

                fetch(urlTemplate.replace(':id', this.value), { headers: { 'Accept': 'application/json' } })
                    .then(r => r.json())
                    .then(data => {
                        const students = data.students || [];
                        document.getElementById('pickedClassName').textContent =
                            classSelect.options[classSelect.selectedIndex].text;
                        document.getElementById('studentCount').textContent = students.length;

                        if (students.length === 0) {
                            empty.style.display = '';
                            return;
                        }

                        list.innerHTML = students.map(s => `
                            <div class="col-md-4 mb-2">
                                <label class="mb-0">
                                    <input type="checkbox" name="student_ids[]" value="${s.id}">
                                    ${escapeHtml(s.name)} <small class="text-muted">${escapeHtml(s.admission_no)}</small>
                                </label>
                            </div>`).join('');
                        picker.style.display = '';
                        refreshCount();
                    })
                    .catch(() => alert('Could not load the students for this class.'));
            });

            list.addEventListener('change', refreshCount);
            checkAll.addEventListener('change', function () {
                list.querySelectorAll('input[name="student_ids[]"]').forEach(b => b.checked = this.checked);
                refreshCount();
            });

            document.getElementById('transferForm').addEventListener('submit', function (e) {
                const n = list.querySelectorAll('input[name="student_ids[]"]:checked').length;
                if (!confirm(`Transfer ${n} student(s) out of the school? They will be removed from the class list.`)) {
                    e.preventDefault();
                }
            });
        })();
    </script>
</body>
</html>

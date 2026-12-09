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
                            <h1><i class="fas fa-user-slash"></i> Transferred Students</h1>
                            <div class="section-header-breadcrumb">
                                <div class="breadcrumb-item"><a href="{{ route('dashboard') }}">Dashboard</a></div>
                                <div class="breadcrumb-item"><a href="{{ route('students.index') }}">Students</a></div>
                                <div class="breadcrumb-item active">Transferred</div>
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

                        <div class="card-header">
                            <h4>{{ $transfers->total() }} {{ $status === 'reverted' ? 'reverted' : ($status === 'all' ? 'total' : 'transferred') }}</h4>
                            <form method="GET" class="form-inline ml-auto">
                                <input type="text" name="search" class="form-control form-control-sm mr-2"
                                    placeholder="Name, admission no or school" value="{{ request('search') }}">
                                <select name="class_id" class="form-control form-control-sm mr-2">
                                    <option value="">All classes</option>
                                    @foreach($classes as $class)
                                    <option value="{{ $class->id }}" {{ request('class_id') == $class->id ? 'selected' : '' }}>{{ $class->name }}</option>
                                    @endforeach
                                </select>
                                <select name="status" class="form-control form-control-sm mr-2">
                                    <option value="transferred" {{ $status === 'transferred' ? 'selected' : '' }}>Currently transferred</option>
                                    <option value="reverted" {{ $status === 'reverted' ? 'selected' : '' }}>Reverted (re-admitted)</option>
                                    <option value="all" {{ $status === 'all' ? 'selected' : '' }}>All</option>
                                </select>
                                <button class="btn btn-sm btn-primary mr-2">Filter</button>
                                <a href="{{ route('students.transfers.create') }}" class="btn btn-sm btn-danger">
                                    <i class="fas fa-sign-out-alt"></i> Transfer a student
                                </a>
                            </form>
                        </div>

                        <div class="card-body p-0">
                            <div class="table-responsive">
                                <table class="table table-striped mb-0">
                                    <thead>
                                        <tr>
                                            <th>Student</th>
                                            <th>Admission No</th>
                                            <th>Class left</th>
                                            <th>New school</th>
                                            <th>Date</th>
                                            <th>Status</th>
                                            <th>By</th>
                                            <th class="text-center">Action</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @forelse($transfers as $transfer)
                                        <tr>
                                            <td>{{ $transfer->student_name }}</td>
                                            <td>{{ $transfer->admission_no }}</td>
                                            <td>{{ $transfer->class_name ?? '-' }}</td>
                                            <td>
                                                {{ $transfer->destination_school ?: '-' }}
                                                @if($transfer->reason)
                                                <br><small class="text-muted">{{ $transfer->reason }}</small>
                                                @endif
                                            </td>
                                            <td>{{ \Carbon\Carbon::parse($transfer->transfer_date)->format('j F Y') }}</td>
                                            <td>
                                                @if($transfer->status === 'transferred')
                                                <span class="badge badge-danger">Transferred</span>
                                                @else
                                                <span class="badge badge-secondary">Reverted</span>
                                                @endif
                                            </td>
                                            <td>{{ $transfer->processed_by_name ?? '-' }}</td>
                                            <td class="text-center">
                                                <a href="{{ route('students.profile', $transfer->student_id) }}" class="btn btn-sm btn-outline-primary mb-1"><i class="fas fa-user"></i> Profile</a>
                                                <a href="{{ route('students.performance', $transfer->student_id) }}" class="btn btn-sm btn-outline-info mb-1"><i class="fas fa-chart-line"></i> Results</a>
                                                @if($transfer->status === 'transferred')
                                                <form method="POST" action="{{ route('students.transfers.revert', $transfer->id) }}"
                                                    onsubmit="return confirm('Re-admit {{ e($transfer->student_name) }} to {{ e($transfer->class_name) }}? They will occupy a place in that class again.')">
                                                    @csrf
                                                    <button class="btn btn-sm btn-outline-success">
                                                        <i class="fas fa-undo"></i> Revert
                                                    </button>
                                                </form>
                                                @endif
                                            </td>
                                        </tr>
                                        @empty
                                        <tr>
                                            <td colspan="8" class="text-center text-muted py-4">No students found.</td>
                                        </tr>
                                        @endforelse
                                    </tbody>
                                </table>
                            </div>
                        </div>
                        @if($transfers->hasPages())
                        <div class="card-footer">{{ $transfers->links() }}</div>
                        @endif
                    </div>

                </section>
            </div>
        </div>
    </div>

    @include('includes.edit_footer')
</body>
</html>

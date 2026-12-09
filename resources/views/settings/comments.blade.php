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
                        <form action="{{ route('settings.comments.save') }}" method="POST">
                            @csrf

                            <div class="card">
                                <div class="card-header">
                                    <h4>Report Comments</h4>
                                </div>
                                <div class="card-body">
                                    @if(session('success'))
                                        <div class="alert alert-success alert-dismissible fade show" role="alert">
                                            {{ session('success') }}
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
                                        Automatic remarks printed on a report card whenever a teacher/head/principal
                                        remark is left blank - a hand-typed remark always overrides these. Based on
                                        the student's overall average, rounded to the nearest whole number. Nursery
                                        has no averages and never gets a remark.
                                    </p>

                                    @php
                                        $rangeLabels = [
                                            80 => '80 - 100',
                                            70 => '70 - 79',
                                            60 => '60 - 69',
                                            46 => '46 - 59',
                                            45 => 'Exactly 45',
                                            0 => '44 and below',
                                        ];
                                    @endphp

                                    <div class="table-responsive">
                                        <table class="table table-bordered">
                                            <thead class="thead-light">
                                                <tr>
                                                    <th width="110">Average</th>
                                                    <th>Class Teacher's Remark</th>
                                                    <th>Head Master/Mistress Remark</th>
                                                    <th>Principal's Remark</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach($bands as $band)
                                                <tr>
                                                    <td class="align-middle"><strong>{{ $rangeLabels[$band->min_average] ?? $band->min_average }}</strong></td>
                                                    <td>
                                                        <textarea name="bands[{{ $band->id }}][teacher_remark]" class="form-control" rows="2" required>{{ old("bands.{$band->id}.teacher_remark", $band->teacher_remark) }}</textarea>
                                                    </td>
                                                    <td>
                                                        <textarea name="bands[{{ $band->id }}][head_remark]" class="form-control" rows="2" required>{{ old("bands.{$band->id}.head_remark", $band->head_remark) }}</textarea>
                                                    </td>
                                                    <td>
                                                        <textarea name="bands[{{ $band->id }}][principal_remark]" class="form-control" rows="2" required>{{ old("bands.{$band->id}.principal_remark", $band->principal_remark) }}</textarea>
                                                    </td>
                                                </tr>
                                                @endforeach
                                            </tbody>
                                        </table>
                                    </div>
                                </div>
                                <div class="card-footer text-left">
                                    <button class="btn btn-primary" type="submit">Save Comments</button>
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

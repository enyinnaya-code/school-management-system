@extends('admin.website.layout')
@section('body')
<div class="card">
    <div class="card-header"><h4>Admission applications</h4></div>
    <div class="card-body table-responsive">
        <table class="table table-striped">
            <thead><tr><th>Child</th><th>Class</th><th>Parent / guardian</th><th>Received</th><th>Status</th><th></th></tr></thead>
            <tbody>
            @forelse($applications as $a)
                <tr>
                    <td><strong>{{ $a->child_name }}</strong><br><small class="text-muted">{{ $a->gender }}, born {{ $a->date_of_birth->format('j M Y') }}@if($a->previous_school)<br>From: {{ $a->previous_school }}@endif</small></td>
                    <td>{{ $a->class_applying }}</td>
                    <td>{{ $a->parent_name }}<br><small><a href="tel:{{ $a->phone }}">{{ $a->phone }}</a> &middot; <a href="mailto:{{ $a->email }}">{{ $a->email }}</a></small>
                        @if($a->address)<br><small class="text-muted">{{ $a->address }}</small>@endif
                        @if($a->message)<br><small class="text-muted">Note: {{ $a->message }}</small>@endif</td>
                    <td>{{ $a->created_at->format('j M Y') }}</td>
                    <td>
                        <form method="POST" action="{{ route('admin.site.applications.status', $a) }}" class="form-inline">
                            @csrf
                            <select name="status" class="form-control form-control-sm" onchange="this.form.submit()">
                                @foreach(\App\Models\SiteApplication::STATUSES as $s)<option value="{{ $s }}" {{ $a->status === $s ? 'selected' : '' }}>{{ ucfirst($s) }}</option>@endforeach
                            </select>
                        </form>
                    </td>
                    <td class="text-nowrap">
                        @if($a->status === 'admitted')
                            <span class="badge badge-success">Student created</span>
                        @else
                            <a href="{{ route('students.create', ['application' => $a->id]) }}" class="btn btn-sm btn-success mb-1">Create student</a>
                        @endif
                        <form method="POST" action="{{ route('admin.site.applications.delete', $a) }}" class="d-inline" onsubmit="return confirm('Delete this application?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger mb-1">Delete</button></form>
                    </td>
                </tr>
            @empty
                <tr><td colspan="6" class="text-center text-muted">No applications yet.</td></tr>
            @endforelse
            </tbody>
        </table>
        {{ $applications->links() }}
    </div>
</div>
@endsection

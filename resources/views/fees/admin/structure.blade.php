@extends('layouts.portal')
@section('content')
@php use App\Services\Fees\FeeService as F; @endphp

<div class="card">
    <div class="card-header d-flex justify-content-between flex-wrap" style="gap:.6rem">
        <h4>Fee structure</h4>
        <form method="GET" class="form-inline">
            <select name="term" class="form-control form-control-sm" onchange="this.form.submit()">
                @foreach($terms as $t)<option value="{{ $t->id }}" {{ $termId === $t->id ? 'selected' : '' }}>{{ $t->name }} {{ $t->session?->name }}</option>@endforeach
            </select>
        </form>
    </div>
    <div class="card-body">
        <p>List what is charged each term. A fee for "All classes" applies to everyone; a fee for one class applies only to that class. Then go to <a href="{{ route('fees.admin.invoices', ['term' => $termId]) }}">Invoices</a> to bill the students.</p>

        @if($canWrite)
        <form method="POST" action="{{ route('fees.admin.structure.store') }}" class="border rounded p-3 mb-3">
            @csrf
            <input type="hidden" name="term_id" value="{{ $termId }}">
            <div class="row">
                <div class="form-group col-md-3"><label>Applies to</label>
                    <select name="school_class_id" class="form-control">
                        <option value="">All classes</option>
                        @foreach($classes as $c)<option value="{{ $c->id }}">{{ $c->name }}</option>@endforeach
                    </select></div>
                <div class="form-group col-md-4"><label>Fee name</label><input name="title" class="form-control" placeholder="e.g. Tuition, Uniform, PTA levy" required maxlength="120"></div>
                <div class="form-group col-md-3"><label>Amount (₦)</label><input type="number" name="amount" class="form-control" min="1" step="0.01" required></div>
                <div class="form-group col-md-2 d-flex align-items-end"><button class="btn btn-primary btn-block">Add fee</button></div>
            </div>
        </form>
        @endif

        <table class="table table-striped mb-0">
            <thead><tr><th>Applies to</th><th>Fee</th><th class="text-right">Amount</th><th></th></tr></thead>
            <tbody>
            @forelse($items as $it)
                <tr>
                    <td>{{ $it->schoolClass?->name ?? 'All classes' }}</td>
                    <td>{{ $it->title }}</td>
                    <td class="text-right">{{ F::naira($it->amount) }}</td>
                    <td class="text-right">
                        @if($canWrite)
                        <form method="POST" action="{{ route('fees.admin.structure.destroy', $it) }}" class="d-inline">@csrf @method('DELETE')
                            <button class="btn btn-sm btn-danger" data-confirm-title="Remove this fee" data-confirm="Remove &quot;{{ $it->title }}&quot; ({{ F::naira($it->amount) }})? Invoices already created keep their amounts." data-confirm-yes="Yes, remove" data-confirm-type="danger">Remove</button>
                        </form>
                        @endif
                    </td>
                </tr>
            @empty
                <tr><td colspan="4" class="text-center text-muted">No fees set for this term yet.</td></tr>
            @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection

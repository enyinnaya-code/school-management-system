@extends('layouts.portal')
@section('content')
@if(session('warning'))<div class="alert alert-warning">{{ session('warning') }}</div>@endif

<form method="POST" action="{{ route('settings.signatures.save') }}" enctype="multipart/form-data" autocomplete="off">
    @csrf
    <div class="card">
        <div class="card-header"><h4>Report card signatures</h4></div>
        <div class="card-body">
            <p class="mb-0">These signatures are printed on the report cards that parents and students see and that you print. Nursery uses the nursery signature, Primary the primary head master/mistress, and Secondary the principal. Upload a <strong>PNG with a transparent background</strong> (a signature on white paper, scanned or photographed, should have its background removed first).</p>
        </div>
    </div>

    <div class="row">
    @foreach($rows as $key => $r)
        <div class="col-lg-4">
            <div class="card">
                <div class="card-header"><h4>{{ $r['label'] }}</h4></div>
                <div class="card-body">
                    <div class="border rounded d-flex align-items-center justify-content-center mb-3" style="height:150px; background:#fff;">
                        @if($r['uri'])
                            <img src="{{ $r['uri'] }}" alt="{{ $r['label'] }} signature" style="max-height:130px; max-width:90%;">
                        @else
                            <span>No signature uploaded</span>
                        @endif
                    </div>
                    <div class="form-group">
                        <label>{{ $r['uri'] ? 'Replace the signature (PNG)' : 'Upload the signature (PNG)' }}</label>
                        <input type="file" name="sig_{{ $key }}" accept="image/png" class="form-control-file">
                        @error("sig_$key")<div class="invalid-feedback d-block">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group">
                        <label>Title printed under the signature <small>(optional)</small></label>
                        <input name="title_{{ $key }}" class="form-control" maxlength="80" placeholder="{{ $r['defaultTitle'] }}" value="{{ old('title_' . $key, $r['title']) }}">
                    </div>
                    <div class="form-group mb-2">
                        <label>Name printed under the signature <small>(optional)</small></label>
                        <input name="name_{{ $key }}" class="form-control" maxlength="80" value="{{ old('name_' . $key, $r['name']) }}">
                    </div>
                    @if($r['uri'])
                        <div class="custom-control custom-checkbox">
                            <input type="checkbox" class="custom-control-input" id="rm_{{ $key }}" name="remove_{{ $key }}" value="1">
                            <label class="custom-control-label" for="rm_{{ $key }}">Remove this signature</label>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    @endforeach
    </div>

    <div class="card"><div class="card-body"><button class="btn btn-primary">Save signatures</button></div></div>
</form>
@endsection

@extends('admin.website.layout')
@section('body')
<div class="card">
    <div class="card-header"><h4>Upload photos</h4></div>
    <form method="POST" action="{{ route('admin.site.gallery.upload') }}" enctype="multipart/form-data">
        @csrf
        <div class="card-body row">
            <div class="form-group col-md-5"><label>Photos (up to 20, 4 MB each)</label><input type="file" name="images[]" multiple accept="image/*" class="form-control-file" required></div>
            <div class="form-group col-md-4"><label>Caption (optional)</label><input name="caption" class="form-control"></div>
            <div class="form-group col-md-3"><label>Album (optional)</label><input name="album" class="form-control"></div>
        </div>
        <div class="card-footer"><button class="btn btn-primary">Upload</button></div>
    </form>
</div>

<div class="card">
    <div class="card-header"><h4>Gallery ({{ $photos->total() }})</h4></div>
    <div class="card-body">
        <div class="row">
            @forelse($photos as $p)
                <div class="col-6 col-md-3 col-lg-2 mb-4 text-center">
                    <img src="{{ asset($p->image) }}" style="width:100%;height:110px;object-fit:cover">
                    <small class="d-block text-muted text-truncate">{{ $p->caption ?: '—' }}</small>
                    <form method="POST" action="{{ route('admin.site.gallery.delete', $p) }}" onsubmit="return confirm('Delete this photo?')">@csrf @method('DELETE')<button class="btn btn-sm btn-danger mt-1">Delete</button></form>
                </div>
            @empty
                <p class="text-muted col-12">No photos yet.</p>
            @endforelse
        </div>
        {{ $photos->links() }}
    </div>
</div>
@endsection

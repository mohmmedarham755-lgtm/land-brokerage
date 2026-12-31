@extends('admin.layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2>{{ __('ui.attachments') }} <small>#{{ $inquiry->id }}</small></h2>
        </div>
    </div>

    @if($attachments->isEmpty())
        <div class="alert alert-info">
            {{ __('ui.no_attachments_yet') }}
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('ui.filename') }}</th>
                        <th>{{ __('ui.file_size') }}</th>
                        <th>{{ __('ui.uploaded_on') }}</th>
                        <th>{{ __('ui.uploader') }}</th>
                        <th>{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($attachments as $attachment)
                        <tr>
                            <td>{{ $attachment->original_name }}</td>
                            <td>{{ \Str::humanBytes($attachment->size_bytes) }}</td>
                            <td>{{ \Carbon\Carbon::parse($attachment->created_at)->format('M d, Y H:i') }}</td>
                            <td>{{ $attachment->uploader->name ?? 'System' }}</td>
                            <td>
                                <form method="POST" action="{{ route('admin.inquiry.attachment.destroy', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id, 'attachment' => $attachment->id]) }}" style="display:inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this attachment?')">Delete</button>
                                </form>
                                <a href="{{ route('admin.inquiry.attachment.download', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id, 'attachment' => $attachment->id]) }}" class="btn btn-link btn-sm text-primary">
                                    {{ __('ui.download') }}
                                </a>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $attachments->links('vendor.pagination.bootstrap-4') }}
    @endif

    <hr>

    {{-- Admin upload form --}}
    <div class="card mt-3">
        <div class="card-body">
            <form method="POST" action="{{ route('admin.inquiry.attachment.store', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id]) }}" enctype="multipart/form-data" class="row g-3">
                @csrf
                <div class="col-12">
                    <input type="file" name="file" class="form-control" accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.txt,.csv" required>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">{{ __('ui.upload') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
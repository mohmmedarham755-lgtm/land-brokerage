@extends('staff.layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2>{{ __('ui.attachments') }} <small>#{{ $inquiry->id }}</small></h2>
            <p class="text-muted small">Staff: {{ $staffName }}</p>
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
                            <td>{{ $attachment->uploader->name }}</td>
                            <td>
                                {{-- Staff can only view/download, not delete --}}
                                <a href="{{ route('staff.inquiry.attachment.download', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id, 'attachment' => $attachment->id]) }}" class="btn btn-link btn-sm text-primary">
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
</div>
@endsection
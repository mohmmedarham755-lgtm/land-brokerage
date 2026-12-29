@extends('staff.layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2>{{ __('ui.inquiry_replies') }} <small>#{{ $inquiry->id }}</small></h2>
            <p class="text-muted small">Staff: {{ $staffName }}</p>
        </div>
    </div>

    @if($messages->isEmpty())
        <div class="alert alert-info">
            {{ __('ui.no_replies_yet') }}
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('ui.message') }}</th>
                        <th>{{ __('ui.customer') }}</th>
                        <th>{{ __('ui.created_on') }}</th>
                        <th>{{ __('ui.status') }}</th>
                        <th>{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($messages as $message)
                        <tr>
                            <td>{{ \Str::limit($message->message, 200) }}</td>
                            <td>{{ $message->customer->name }}</td>
                            <td>{{ \Carbon\Carbon::parse($message->created_at)->format('M d, Y H:i') }}</td>
                            <td>
                                @if($message->status === 'read')
                                    <span class="badge bg-success">Read</span>
                                @else
                                    <span class="badge bg-warning">New</span>
                                @endif
                            </td>
                            <td>
                                <form method="POST" action="{{ route('staff.inquiry.message.destroy', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id, 'message' => $message->id]) }}" style="display:inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this reply?')">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $messages->links('vendor.pagination.bootstrap-4') }}
    @endif

    <hr>

    {{-- Staff reply form --}}
    <div class="card mt-3">
        <div class="card-body">
            <form method="POST" action="{{ route('staff.inquiry.reply.store', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id]) }}" class="row g-3">
                @csrf
                <input type="hidden" name="role" value="staff">
                <div class="col-12">
                    <textarea name="message" class="form-control" rows="3" placeholder="{{ __('ui.add_reply') }}" required></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
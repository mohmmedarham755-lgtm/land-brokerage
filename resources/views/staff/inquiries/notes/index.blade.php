@extends('staff.layouts.app')

@section('content')
<div class="container mt-4">
    <div class="row mb-4">
        <div class="col-12">
            <h2>{{ __('ui.inquiry_notes') }} <small>#{{ $inquiry->id }}</small></h2>
            <p class="text-muted small">Staff: {{ $staffName }}</p>
        </div>
    </div>

    @if($notes->isEmpty())
        <div class="alert alert-info">
            {{ __('ui.no_notes_yet') }}
        </div>
    @else
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th>{{ __('ui.note') }}</th>
                        <th>{{ __('ui.author') }}</th>
                        <th>{{ __('ui.created_on') }}</th>
                        <th>{{ __('ui.actions') }}</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($notes as $note)
                        <tr>
                            <td>{{ \Str::limit($note->note, 200) }}</td>
                            <td>{{ $note->author->name }}</td>
                            <td>{{ \Carbon\Carbon::parse($note->created_at)->format('M d, Y H:i') }}</td>
                            <td>
                                <form method="POST" action="{{ route('staff.inquiry.note.destroy', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id, 'note' => $note->id]) }}" style="display:inline">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        {{ $notes->links('vendor.pagination.bootstrap-4') }}
    @endif

    <hr>

    {{-- Add Note Form --}}
    <div class="card mt-3">
        <div class="card-body">
            <form method="POST" action="{{ route('staff.inquiry.note.store', ['locale' => app()->getLocale(), 'inquiry' => $inquiry->id]) }}" class="row g-3">
                @csrf
                <div class="col-12">
                    <textarea name="note" class="form-control" rows="3" placeholder="{{ __('ui.add_note') }}" required></textarea>
                </div>
                <div class="col-12">
                    <button type="submit" class="btn btn-primary">{{ __('ui.save') }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
@endsection
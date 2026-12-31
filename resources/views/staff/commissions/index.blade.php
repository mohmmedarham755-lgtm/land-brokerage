@extends('staff.layouts.app')
@section('content')
<h1>{{ __('ui.staff_commissions') }}</h1>
<table class="table">
<tr><th>{{ __('ui.property') }}</th><th>{{ __('ui.amount') }}</th><th>{{ __('ui.status') }}</th></tr>
@foreach($commissions as $c)
<tr>
<td>{{ $c->property?->title }}</td>
<td>{{ $c->amount }} {{ $c->currency }}</td>
<td>{{ $c->status->value }}</td>
<td><a href="{{ route('staff.commissions.show',['locale'=>app()->getLocale(),'commission'=>$c->id]) }}">{{ __('ui.view') }}</a></td>
</tr>
@endforeach
</table>
{{ $commissions->links() }}
@endsection
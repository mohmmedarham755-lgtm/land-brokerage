@extends('staff.layouts.app')
@section('content')
<h1>{{ __('ui.commission_detail') }}</h1>
<p>{{ __('ui.property') }}: {{ $commission->property?->title }}</p>
<p>{{ __('ui.amount') }}: {{ $commission->amount }} {{ $commission->currency }}</p>
<p>{{ __('ui.rate') }}: {{ $commission->rate_percent }}%</p>
<p>{{ __('ui.status') }}: {{ $commission->status->value }}</p>
<p>{{ __('ui.approved_at') }}: {{ $commission->approved_at }}</p>
<p>{{ __('ui.paid_at') }}: {{ $commission->paid_at }}</p>
@endsection
@extends('customer.layouts.app')

@section('content')
<div class="container my-5">
    <div class="row">
        <div class="col-12">
            <div class="page-header mb-4">
                <h2>
                    <i class="fas fa-home me-2 text-primary"></i>
                    {{ __('ui.welcome_to_your_dashboard') }}
                </h2>
            </div>
        </div>
    </div>

    <!-- Profile Completion Status -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-left-primary py-2">
                <div class="card-body">
                    <h5 class="card-title mb-2">
                        <i class="fas fa-user-tie me-1"></i>
                        {{ __('ui.customer_profile') }}
                    </h5>

                    <p class="card-text small text-muted">
                        {{ __('ui.profile_completion_status') }}:
                        <span id="profile-status" class="badge bg-success">
                            {{ __('ui.profile_is_complete') }}
                        </span>
                    </p>
                </div>
            </div>
        </div>
    </div>

    <!-- Inquiries Summary -->
    <div class="row mb-4">
        <div class="col-12 col-md-6">
            <div class="card border-left-info py-2">
                <div class="card-body">
                    <h5 class="card-title mb-2">
                        <i class="fas fa-envelope me-1"></i>
                        {{ __('ui.total_inquiries_submitted') }}
                    </h5>
                    <h3 class="card-text mb-0">
                        <strong id="total-inquiries">{{ $totalInquiries }}</strong>
                    </h3>
                </div>
            </div>
        </div>

        <div class="col-12 col-md-6">
            <div class="card border-left-warning py-2">
                <div class="card-body">
                    <h5 class="card-title mb-2">
                        <i class="fas fa-clock me-1"></i>
                        {{ ui.recent_inquiries }}
                    </h5>
                    <p class="card-text small text-muted">
                        {{ __('ui.last_5_inquiries') }}:
                    </p>
                    <ul class="list-unstyled small" id="recent-inquiries-list">
                        @foreach ($recentInquiries as $inquiry)
                            <li>
                                <i class="fas fa-circle text-primary me-2"></i>
                                {{ $inquiry->property ? $inquiry->property->title : __('ui.unknown_property') }}
                                {{ ', ' . \Carbon\Carbon::parse($inquiry->created_at)->format('M d, Y') }}
                            </li>
                        @endforeach
                        @if ($recentInquiries->isEmpty())
                            <li class="text-muted">{{ __('ui.no_inquiries_yet') }}</li>
                        @endif
                    </ul>
                </div>
            </div>
        </div>
    </div>

    <!-- Favorites -->
    <div class="row mb-4">
        <div class="col-12">
            <div class="card border-left-success py-2">
                <div class="card-body">
                    <h5 class="card-title mb-2">
                        <i class="fas fa-heart me-1"></i>
                        {{ __('ui.favorite_properties') }} <span id="favorite-count">{{ $favoriteCount }}</span>
                    </h5>
                    <a href="{{ route('properties.index', ['locale' => app()->getLocale()]) }}"
                       class="btn btn-sm btn-outline-primary">
                        {{ __('ui.view_all_properties') }}
                    </a>
                </div>
            </div>
        </div>
    </div>

    <!-- Quick Links -->
    <div class="row">
        <div class="col-12">
            <div class="d-flex gap-2 flex-wrap">
                <a href="{{ route('customer.profile', ['locale' => app()->getLocale()]) }}"
                   class="btn btn-outline-secondary flex-fill">
                    <i class="fas fa-user me-1"></i>
                    {{ __('ui.my_profile') }}
                </a>
                <a href="{{ route('customer.dashboard', ['locale' => app()->getLocale()]) }}"
                   class="btn btn-outline-primary flex-fill">
                    <i class="fas fa-tachometer-alt me-1"></i>
                    {{ __('ui.dashboard') }}
                </a>
                @if (Auth::user()->isStaff())
                    <a href="{{ route('staff.dashboard', ['locale' => app()->getLocale()]) }}"
                       class="btn btn-outline-secondary flex-fill">
                        <i class="fas fa-tachometer me-1"></i>
                        {{ __('ui.staff_dashboard') }}
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection
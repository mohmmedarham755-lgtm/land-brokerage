@extends('frontend.layouts.app')

@section('title', __('ui.auth_register') . ' | ' . __('ui.brand'))

@section('content')
    <div class="container min-vh-100 d-flex flex-column justify-content-center align-items-center py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <span class="brand-mark d-inline-block mb-2">{{ __('ui.brand') }}</span>
                            <h2 class="h4 mb-0">{{ __('ui.auth_register') }}</h2>
                        </div>

                        @if ($errors->any())
                            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                                <strong>{{ __('ui.auth_error_title') }}</strong>
                                <ul class="mb-0 mt-2">
                                    @foreach ($errors->all() as $error)
                                        <li>{{ $error }}</li>
                                    @endforeach
                                </ul>
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
                            </div>
                        @endif

                        <form method="POST" action="{{ route('register.store', ['locale' => app()->getLocale()]) }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="name" class="form-label">{{ __('ui.name') }}</label>
                                <input type="text" name="name" id="name" class="form-control @error('name') is-invalid @enderror"
                                    value="{{ old('name') }}" placeholder="{{ __('ui.name_placeholder') }}" required>
                                @error('name')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="email" class="form-label">{{ __('ui.email') }}</label>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}" placeholder="{{ __('ui.email_placeholder') }}" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-3">
                                <label for="password" class="form-label">{{ __('ui.password') }}</label>
                                <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                                    placeholder="{{ __('ui.password_placeholder') }}" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="password_confirmation" class="form-label">{{ __('ui.password_confirm_label') }}</label>
                                <input type="password" name="password_confirmation" id="password_confirmation"
                                    class="form-control @error('password_confirmation') is-invalid @enderror"
                                    placeholder="{{ __('ui.password_confirm_placeholder') }}" required>
                                @error('password_confirmation')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">{{ __('ui.auth_register') }}</button>

                            <hr class="my-3">

                            <div class="text-center">
                                <p class="small mb-0">{{ __('ui.auth_has_account') }} <a href="{{ route('login', ['locale' => app()->getLocale()]) }}" class="text-decoration-none">{{ __('ui.auth_login') }}</a></p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

@extends('frontend.layouts.app')

@section('title', __('ui.auth_login') . ' | ' . __('ui.brand'))

@section('content')
    <div class="container min-vh-100 d-flex flex-column justify-content-center align-items-center py-5">
        <div class="row justify-content-center">
            <div class="col-md-6 col-lg-4">
                <div class="card shadow-sm border-0">
                    <div class="card-body p-4 p-md-5">
                        <div class="text-center mb-4">
                            <span class="brand-mark d-inline-block mb-2">{{ __('ui.brand') }}</span>
                            <h2 class="h4 mb-0">{{ __('ui.auth_login') }}</h2>
                        </div>

                        @if (session('status'))
                            <div class="alert alert-success alert-dismissible fade show" role="alert">
                                {{ session('status') }}
                                <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
                            </div>
                        @endif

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

                        <form method="POST" action="{{ route('login.store', ['locale' => app()->getLocale()]) }}" novalidate>
                            @csrf

                            <div class="mb-3">
                                <label for="email" class="form-label">{{ __('ui.email') }}</label>
                                <input type="email" name="email" id="email" class="form-control @error('email') is-invalid @enderror"
                                    value="{{ old('email') }}" placeholder="{{ __('ui.email_placeholder') }}" required>
                                @error('email')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="mb-4">
                                <label for="password" class="form-label">{{ __('ui.password') }}</label>
                                <input type="password" name="password" id="password" class="form-control @error('password') is-invalid @enderror"
                                    placeholder="{{ __('ui.password_placeholder') }}" required>
                                @error('password')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>

                            <div class="d-flex justify-content-between align-items-center mb-4">
                                <div class="form-check">
                                    <input type="checkbox" name="remember" id="remember" class="form-check-input">
                                    <label class="form-check-label" for="remember">{{ __('ui.remember_me') }}</label>
                                </div>
                            </div>

                            <button type="submit" class="btn btn-primary w-100 py-2 mb-3">{{ __('ui.auth_login') }}</button>

                            <hr class="my-3">

                            <div class="text-center">
                                <p class="small mb-0">{{ __('ui.auth_no_account') }} <a href="{{ route('register', ['locale' => app()->getLocale()]) }}" class="text-decoration-none">{{ __('ui.auth_register') }}</a></p>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection

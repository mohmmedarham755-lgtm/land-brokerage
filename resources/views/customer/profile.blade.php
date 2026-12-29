@extends('customer.layouts.app')

@section('content')
<div class="container my-5">
    <div class="row">
        <div class="col-12">
            <div class="page-header mb-4">
                <h2>
                    <i class="fas fa-user-edit me-2 text-primary"></i>
                    {{ __('ui.my_profile') }}
                </h2>
            </div>
        </div>
    </div>

    @if (session('success'))
        <div class="alert alert-success alert-dismissible fade show mb-3" role="alert">
            {{ session('success') }}
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
        </div>
    @endif

    @if ($errors->any())
        <div class="alert alert-danger alert-dismissible fade show mb-3" role="alert">
            <strong>{{ __('ui.validation_errors') }}</strong>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="{{ __('ui.close') }}"></button>
        </div>
    @endif

    <!-- Profile Form -->
    <form method="POST" action="{{ route('customer.profile.update', ['locale' => app()->getLocale()]) }}"
          enctype="multipart/form-data" class="needs-validation" novalidate>
        @csrf
        @method('PUT')

        <div class="row mb-3">
            <div class="col-12 col-md-6">
                <label for="full_name" class="form-label">
                    {{ __('ui.full_name') }}
                    <span class="text-danger">*</span>
                </label>
                <input type="text" name="full_name" id="full_name"
                       class="form-control @error('full_name') is-invalid @enderror"
                       value="{{ old('full_name', $profile->user->name ?? '') }}" required>
                @error('full_name')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror>
            </div>

            <div class="col-12 col-md-6">
                <label for="phone" class="form-label">
                    {{ __('ui.phone_number') }}
                </label>
                <input type="text" name="phone" id="phone"
                       class="form-control @error('phone') is-invalid @enderror"
                       value="{{ old('phone', $profile->phone ?? '') }}">
                @error('phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror>
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-12 col-md-6">
                <label for="whatsapp_phone" class="form-label">
                    {{ ui.whatsapp_phone }}
                </label>
                <input type="text" name="whatsapp_phone" id="whatsapp_phone"
                       class="form-control @error('whatsapp_phone') is-invalid @enderror"
                       value="{{ old('whatsapp_phone', $profile->whatsapp_phone ?? '') }}">
                @error('whatsapp_phone')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror>
            </div>

            <div class="col-12 col-md-6">
                <label for="address" class="form-label">
                    {{ ui.address }}
                </label>
                <textarea name="address" id="address"
                          class="form-control @error('address') is-invalid @enderror"
                          rows="3">{{ old('address', $profile->address ?? '') }}</textarea>
                @error('address')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror>
            </div>
        </div>

        <!-- Locale selector -->
        <div class="row mb-3">
            <div class="col-12">
                <label for="preferred_locale" class="form-label">
                    {{ ui.preferred_locale }}
                </label>
                <select name="preferred_locale" id="preferred_locale"
                        class="form-select @error('preferred_locale') is-invalid @enderror">
                    <option value="en" {{ old('preferred_locale') === 'en' || null ? 'selected' : '' }}>
                        {{ __('ui.english') }}
                    </option>
                    <option value="ta" {{ old('preferred_locale') === 'ta' ? 'selected' : '' }}>
                        {{ __('ui.tamil') }}
                    </option>
                    <option value="si" {{ old('preferred_locale') === 'si' ? 'selected' : '' }}>
                        {{ __('ui.sinhala') }}
                    </option>
                </select>
                @error('preferred_locale')
                    <div class="invalid-feedback">{{ $message }}</div>
                @enderror
            </div>
        </div>

        <div class="row mb-3">
            <div class="col-12">
                <button type="submit"
                        class="btn btn-primary w-100 py-2">
                    <i class="fas fa-save me-1"></i>
                    {{ __('ui.save_changes') }}
                </button>
            </div>
        </div>
    </form>
</div>
@endsection
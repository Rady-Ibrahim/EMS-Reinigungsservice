@extends('admin.layouts.app')
@section('title', __('company.edit'))

@section('content')
<h1>{{ __('company.edit') }}</h1>

<div class="card">
    <form action="{{ route('admin.companies.update', $company) }}" method="POST">
        @csrf @method('PUT')

        <div class="form-row">
            <div class="form-group">
                <label>{{ __('company.name') }}</label>
                <input type="text" name="name" value="{{ old('name', $company->name) }}" required>
                @error('name')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-group">
                <label>{{ __('company.contact_person') }}</label>
                <input type="text" name="contact_person" value="{{ old('contact_person', $company->contact_person) }}">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>{{ __('company.phone') }}</label>
                <input type="tel" name="phone" value="{{ old('phone', $company->phone) }}">
            </div>
        </div>

        <div class="form-row">
            <div class="form-group">
                <label>{{ __('company.email') }}</label>
                <input type="email" name="email" value="{{ old('email', $company->email) }}" autocomplete="off">
                @error('email')<p class="field-error">{{ $message }}</p>@enderror
            </div>
            <div class="form-group">
                <label>{{ __('company.new_password') }}</label>
                <input type="password" name="password" value="" autocomplete="new-password">
                @error('password')<p class="field-error">{{ $message }}</p>@enderror
                <small style="color:#64748b">{{ __('company.password_hint') }}</small>
            </div>
        </div>

        <div class="form-group">
            <label style="display:flex;align-items:center;gap:.5rem">
                <input type="hidden" name="is_active" value="0">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $company->is_active) ? 'checked' : '' }}>
                {{ __('company.active') }}
            </label>
        </div>

        <div class="form-group">
            <label>{{ __('company.notes') }}</label>
            <textarea name="notes" rows="3">{{ old('notes', $company->notes) }}</textarea>
        </div>

        <div style="display:flex;gap:.75rem">
            <button type="submit" class="btn btn-primary">{{ __('company.save') }}</button>
            <a href="{{ route('admin.companies.index') }}" class="btn btn-secondary">{{ __('company.cancel') }}</a>
        </div>
    </form>
</div>
@endsection

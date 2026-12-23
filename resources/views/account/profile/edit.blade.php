@extends('account.layout')

@section('title', 'Profile')

@section('account')
<h1 class="section-title mb-6">Profile</h1>

@if(session('status'))
    <x-alert type="success" class="mb-4">{{ session('status') }}</x-alert>
@endif

<div class="space-y-6">
    <div class="card p-6">
        <h2 class="font-semibold text-lg mb-4">Profile photo</h2>
        <form action="{{ route('account.profile.update') }}" method="POST" enctype="multipart/form-data" class="space-y-4 max-w-md">
            @csrf
            @method('PATCH')
            <div class="flex items-center gap-4">
                @if($user->avatarUrl())
                    <img src="{{ $user->avatarUrl() }}" alt="{{ $user->name }}" class="h-20 w-20 rounded-full object-cover border border-[var(--shop-border)]">
                @else
                    <div class="h-20 w-20 rounded-full bg-[var(--shop-surface-muted)] flex items-center justify-center text-2xl font-semibold store-text-muted">
                        {{ strtoupper(substr($user->name, 0, 1)) }}
                    </div>
                @endif
                <div class="flex-1 space-y-2">
                    <input type="file" name="avatar" accept="image/jpeg,image/png,image/webp,image/gif" class="block w-full text-sm store-text-muted file:mr-4 file:py-2 file:px-4 file:rounded-[10px] file:border file:border-[var(--shop-border)] file:text-sm file:font-medium file:bg-[var(--shop-surface-muted)] file:text-[var(--shop-text)] hover:file:border-[var(--shop-primary)] hover:file:text-[var(--shop-primary)] file:cursor-pointer file:transition">
                    <p class="text-xs store-text-muted">JPEG, PNG, WebP, or GIF. Max 5 MB.</p>
                    @if($user->avatar)
                        <label class="inline-flex items-center gap-2 text-sm store-text-secondary">
                            <input type="checkbox" name="remove_avatar" value="1">
                            Remove photo
                        </label>
                    @endif
                    @error('avatar')<p class="auth-error mt-1">{{ $message }}</p>@enderror
                </div>
            </div>
            <input type="hidden" name="name" value="{{ old('name', $user->name) }}">
            <input type="hidden" name="phone" value="{{ old('phone', $user->phone) }}">
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-[10px]">Update photo</button>
        </form>
    </div>

    <div class="card p-6">
        <h2 class="font-semibold text-lg mb-4">Personal information</h2>
        <form action="{{ route('account.profile.update') }}" method="POST" class="space-y-4 max-w-md">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-sm font-medium mb-1">Name</label>
                <input name="name" value="{{ old('name', $user->name) }}" class="input-field" required>
                @error('name')<p class="auth-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Email</label>
                <input type="email" value="{{ $user->email }}" class="input-field bg-[var(--shop-surface-muted)]" disabled>
                <p class="text-xs store-text-muted mt-1">Email cannot be changed here.</p>
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Phone <span class="stock-out">*</span></label>
                <input name="phone" value="{{ old('phone', $user->phone) }}" placeholder="98XXXXXXXX" pattern="98[0-9]{8}" class="input-field" required>
                <p class="text-xs store-text-muted mt-1">Nepal mobile (98xxxxxxxx) — used for order updates and delivery.</p>
                @error('phone')<p class="auth-error mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-[10px]">Save changes</button>
        </form>
    </div>

    <div class="card p-6">
        <h2 class="font-semibold text-lg mb-4">Password</h2>
        <form action="{{ route('account.profile.password') }}" method="POST" class="space-y-4 max-w-md">
            @csrf
            @method('PATCH')
            <div>
                <label class="block text-sm font-medium mb-1">Current password</label>
                <input type="password" name="current_password" class="input-field" required>
                @error('current_password')<p class="auth-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">New password</label>
                <input type="password" name="password" class="input-field" required>
                @error('password')<p class="auth-error mt-1">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="block text-sm font-medium mb-1">Confirm new password</label>
                <input type="password" name="password_confirmation" class="input-field" required>
            </div>
            <button type="submit" class="btn-primary px-6 py-2.5 rounded-[10px]">Update password</button>
        </form>
    </div>

    <div class="card p-6 border-[color-mix(in_srgb,var(--shop-danger,#dc2626)_28%,var(--shop-border))]">
        <h2 class="font-semibold text-lg mb-2 text-red-600 dark:text-red-400">Delete account</h2>
        <p class="text-sm store-text-secondary mb-4">Permanently delete your account and personal data. This cannot be undone.</p>
        <form action="{{ route('account.profile.destroy') }}" method="POST" class="space-y-4 max-w-md" onsubmit="return confirm('Delete your account permanently?');">
            @csrf
            @method('DELETE')
            <div>
                <label class="block text-sm font-medium mb-1">Confirm with your password</label>
                <input type="password" name="password" class="input-field" required>
                @error('password')<p class="auth-error mt-1">{{ $message }}</p>@enderror
            </div>
            <button type="submit" class="px-6 py-2.5 rounded-[10px] border border-[color-mix(in_srgb,var(--shop-danger,#dc2626)_45%,var(--shop-border))] text-red-600 dark:text-red-400 hover:bg-[color-mix(in_srgb,var(--shop-danger,#dc2626)_10%,transparent)] hover:text-red-700 dark:hover:text-red-300 font-medium transition">Delete my account</button>
        </form>
    </div>
</div>
@endsection

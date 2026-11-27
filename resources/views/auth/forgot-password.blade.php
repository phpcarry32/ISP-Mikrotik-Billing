<x-guest-layout>
    <main class="login-box">
        {{-- Logo --}}
        <div class="login-logo">
            <x-application-logo class="isp-auth-logo" />
        </div>

        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">{{ __('Forgot your password? No problem. Enter your email and we will send a reset link.') }}</p>

                @session('status')
                    <div class="alert alert-success mb-3">{{ $value }}</div>
                @endsession

                <x-validation-errors class="alert alert-danger mb-3" />

                <form action="{{ route('password.email') }}" method="POST">
                    @csrf

                    <label class="visually-hidden" for="fpEmail">{{ __('Email') }}</label>
                    <div class="input-group mb-3">
                        <input id="fpEmail" type="email" name="email" value="{{ old('email') }}"
                            class="form-control" placeholder="{{ __('Email') }}"
                            required autofocus autocomplete="username" />
                        <div class="input-group-text">
                            <span class="bi bi-envelope"></span>
                        </div>
                    </div>

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary">{{ __('Email Password Reset Link') }}</button>
                    </div>
                </form>

                <p class="mb-0 text-center">
                    <a wire:navigate.hover href="{{ route('login') }}">{{ __('Back to Login') }}</a>
                </p>
            </div>
        </div>
    </main>
</x-guest-layout>

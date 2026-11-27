<x-guest-layout>
    <main class="login-box">
        {{-- Logo --}}
        <div class="login-logo">
            <x-application-logo class="isp-auth-logo" />
        </div>

        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">{{ __('Sign in to start your session') }}</p>

                <x-validation-errors class="alert alert-danger mb-3" />

                <form action="{{ route('login') }}" method="POST">
                    @csrf

                    <label class="visually-hidden" for="loginEmail">{{ __('Email / Username') }}</label>
                    <div class="input-group mb-3">
                        <input id="loginEmail" type="email" name="email" value="{{ old('email') }}"
                            class="form-control" placeholder="{{ __('Email / Username') }}"
                            required autocomplete="username" autofocus />
                        <div class="input-group-text">
                            <span class="bi bi-person"></span>
                        </div>
                    </div>

                    <label class="visually-hidden" for="loginPassword">{{ __('Password') }}</label>
                    <div class="input-group mb-3">
                        <input id="loginPassword" type="password" name="password"
                            class="form-control" placeholder="{{ __('Password') }}"
                            required autocomplete="current-password" />
                        <div class="input-group-text">
                            <span class="bi bi-lock-fill"></span>
                        </div>
                    </div>

                    <div class="row">
                        <div class="col-8">
                            <div class="form-check">
                                <input class="form-check-input" type="checkbox" id="rememberMe" name="remember" />
                                <label class="form-check-label" for="rememberMe">{{ __('Remember Me') }}</label>
                            </div>
                        </div>
                        <div class="col-4">
                            <div class="d-grid">
                                <button type="submit" class="btn btn-primary">{{ __('Sign In') }}</button>
                            </div>
                        </div>
                    </div>
                </form>

                @if (Route::has('password.request'))
                    <p class="mb-1 mt-2 text-center">
                        <a wire:navigate.hover href="{{ route('password.request') }}">{{ __('Forgot your password?') }}</a>
                    </p>
                @endif

                @if (Route::has('register'))
                    <p class="mb-0 text-center">
                        <a wire:navigate.hover href="{{ route('register') }}">{{ __("Don't have an account? Register") }}</a>
                    </p>
                @endif

                <div class="border-top pt-3 mt-3 text-center">
                    <a href="{{ route('quick.pay.fallback') }}" class="btn btn-outline-success btn-sm w-100 fw-bold">
                        <i class="bi bi-wallet2 me-1"></i> {{ __('অনলাইন বিল পরিশোধ (Quick Pay)') }}
                    </a>
                </div>
            </div>
        </div>

    </main>
</x-guest-layout>

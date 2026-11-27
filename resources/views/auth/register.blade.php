<x-guest-layout>
    <main class="login-box" style="width: 360px;">
        {{-- Logo --}}
        <div class="login-logo">
            <x-application-logo class="isp-auth-logo" />
        </div>

        <div class="card">
            <div class="card-body login-card-body">
                <p class="login-box-msg">{{ __('Register a new account') }}</p>

                <x-validation-errors class="alert alert-danger mb-3" />

                <form action="{{ route('register') }}" method="POST">
                    @csrf

                    <label class="visually-hidden" for="regName">{{ __('Name') }}</label>
                    <div class="input-group mb-3">
                        <input id="regName" type="text" name="name" value="{{ old('name') }}"
                            class="form-control" placeholder="{{ __('Full Name') }}"
                            required autofocus autocomplete="name" />
                        <div class="input-group-text">
                            <span class="bi bi-person"></span>
                        </div>
                    </div>

                    <label class="visually-hidden" for="regEmail">{{ __('Email') }}</label>
                    <div class="input-group mb-3">
                        <input id="regEmail" type="email" name="email" value="{{ old('email') }}"
                            class="form-control" placeholder="{{ __('Email') }}"
                            required autocomplete="username" />
                        <div class="input-group-text">
                            <span class="bi bi-envelope"></span>
                        </div>
                    </div>

                    <label class="visually-hidden" for="regPassword">{{ __('Password') }}</label>
                    <div class="input-group mb-3">
                        <input id="regPassword" type="password" name="password"
                            class="form-control" placeholder="{{ __('Password') }}"
                            required autocomplete="new-password" />
                        <div class="input-group-text">
                            <span class="bi bi-lock-fill"></span>
                        </div>
                    </div>

                    <label class="visually-hidden" for="regPasswordConfirm">{{ __('Confirm Password') }}</label>
                    <div class="input-group mb-3">
                        <input id="regPasswordConfirm" type="password" name="password_confirmation"
                            class="form-control" placeholder="{{ __('Confirm Password') }}"
                            required autocomplete="new-password" />
                        <div class="input-group-text">
                            <span class="bi bi-lock"></span>
                        </div>
                    </div>

                    @if (Laravel\Jetstream\Jetstream::hasTermsAndPrivacyPolicyFeature())
                        <div class="form-check mb-3">
                            <input class="form-check-input" type="checkbox" name="terms" id="terms" required />
                            <label class="form-check-label" for="terms">
                                {!! __('I agree to the :terms_of_service and :privacy_policy', [
                                    'terms_of_service' => '<a target="_blank" href="' . route('terms.show') . '">' . __('Terms of Service') . '</a>',
                                    'privacy_policy'   => '<a target="_blank" href="' . route('policy.show') . '">' . __('Privacy Policy') . '</a>',
                                ]) !!}
                            </label>
                        </div>
                    @endif

                    <div class="d-grid mb-3">
                        <button type="submit" class="btn btn-primary">{{ __('Create an Account') }}</button>
                    </div>
                </form>

                <p class="mb-0 text-center">
                    <a wire:navigate.hover href="{{ route('login') }}">{{ __('Already have an account? Sign in') }}</a>
                </p>
            </div>
        </div>
    </main>
</x-guest-layout>

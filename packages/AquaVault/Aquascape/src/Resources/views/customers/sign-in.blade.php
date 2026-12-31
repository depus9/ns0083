<!-- SEO Meta Content -->
@push('meta')
    <meta name="description" content="@lang('shop::app.customers.login-form.page-title')"/>

    <meta name="keywords" content="@lang('shop::app.customers.login-form.page-title')"/>
@endPush

<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.customers.login-form.page-title')
    </x-slot>

    <div class="aq-auth">
        <img
            class="aq-auth-picture"
            src="{{ bagisto_asset('images/scenes/nature.webp') }}"
            alt=""
            width="1100"
            height="820"
        >

        <div class="aq-auth-form">
            {!! view_render_event('bagisto.shop.customers.login.logo.before') !!}

            {!! view_render_event('bagisto.shop.customers.login.logo.after') !!}

            <!-- Form Card -->
            <div class="w-full max-w-[460px]">
                @include('aquascape::customers.partials.auth-header', [
                    'icon' => 'icon-users',
                    'title' => trans('aquavault::app.customers.sign-in.title'),
                    'text' => trans('aquavault::app.customers.sign-in.text'),
                ])

                {!! view_render_event('bagisto.shop.customers.login.before') !!}

                <div class="av-form [&_.mt-6.flex.gap-3]:w-full [&_.mt-6.flex.gap-3]:justify-center">
                    <x-shop::form :action="route('shop.customer.session.create')">
                        {!! view_render_event('bagisto.shop.customers.login_form_controls.before') !!}

                        <!-- Email -->
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.customers.login-form.email')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="email"
                                name="email"
                                rules="required|email"
                                value=""
                                :label="trans('shop::app.customers.login-form.email')"
                                placeholder="email@example.com"
                                :aria-label="trans('shop::app.customers.login-form.email')"
                                aria-required="true"
                                autocomplete="email"
                            />

                            <x-shop::form.control-group.error control-name="email" />
                        </x-shop::form.control-group>

                        <!-- Password -->
                        <x-shop::form.control-group>
                            <div class="flex items-center justify-between gap-4">
                                <x-shop::form.control-group.label class="required">
                                    @lang('shop::app.customers.login-form.password')
                                </x-shop::form.control-group.label>

                                <a
                                    href="{{ route('shop.customers.forgot_password.create') }}"
                                    class="mb-1.5 text-sm font-semibold text-av-primary hover:underline"
                                >
                                    @lang('aquavault::app.customers.sign-in.forgot-password')
                                </a>
                            </div>

                            <x-shop::form.control-group.control
                                type="password"
                                id="password"
                                name="password"
                                rules="required|min:6"
                                value=""
                                :label="trans('shop::app.customers.login-form.password')"
                                :placeholder="trans('shop::app.customers.login-form.password')"
                                :aria-label="trans('shop::app.customers.login-form.password')"
                                aria-required="true"
                                autocomplete="current-password"
                            />

                            <x-shop::form.control-group.error control-name="password" />
                        </x-shop::form.control-group>

                        <!-- Captcha -->
                        @if (core()->getConfigData('customer.captcha.credentials.status'))
                            <x-shop::form.control-group class="mt-5">
                                {!! \Webkul\Customer\Facades\Captcha::render() !!}

                                <x-shop::form.control-group.error control-name="recaptcha_token" />
                            </x-shop::form.control-group>
                        @endif

                        <!-- Submit Button -->
                        <button
                            class="aq-button mt-2 w-full"
                            type="submit"
                        >
                            @lang('aquavault::app.customers.sign-in.button')
                        </button>

                        {!! view_render_event('bagisto.shop.customers.login_form_controls.after') !!}
                    </x-shop::form>

                    @if (
                        request()->cookie('enable-resend')
                        && request()->cookie('email-for-resend')
                    )
                        <p class="mt-4 text-center text-sm">
                            <a
                                class="font-semibold text-av-primary hover:underline"
                                href="{{ route('shop.customers.resend.verification_email', urlencode(request()->cookie('email-for-resend'))) }}"
                            >
                                @lang('shop::app.customers.login-form.resend-verification')
                            </a>
                        </p>
                    @endif
                </div>

                {!! view_render_event('bagisto.shop.customers.login.after') !!}

                <!-- Create Account -->
                <p class="mt-7 text-[17px] text-av-muted">
                    @lang('aquavault::app.customers.sign-in.new-here')

                    <a
                        class="font-bold text-av-primary hover:underline"
                        href="{{ route('shop.customers.register.index') }}"
                    >
                        @lang('aquavault::app.customers.sign-in.create-account')
                    </a>
                </p>
            </div>

            @if (core()->getConfigData('sales.checkout.shopping_cart.allow_guest_checkout'))
                <p class="mt-3 max-w-[460px] text-[15px] text-av-muted">
                        @lang('aquavault::app.customers.sign-in.guest-note')
                </p>
            @endif
        </div>
    </div>

    @push('scripts')
        {!! \Webkul\Customer\Facades\Captcha::renderJS() !!}
    @endpush
</x-shop::layouts>

<!-- SEO Meta Content -->
@push('meta')
    <meta name="description" content="@lang('shop::app.customers.forgot-password.title')"/>

    <meta name="keywords" content="@lang('shop::app.customers.forgot-password.title')"/>
@endPush

<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.customers.forgot-password.title')
    </x-slot>

    <div class="aq-auth">
        <img
            class="aq-auth-picture"
            src="{{ bagisto_asset('images/scenes/low-tech.webp') }}"
            alt=""
            width="1100"
            height="820"
        >

        <div class="aq-auth-form">
            {!! view_render_event('bagisto.shop.customers.forget_password.logo.before') !!}

            {!! view_render_event('bagisto.shop.customers.forget_password.logo.after') !!}

            <!-- Form Card -->
            <div class="w-full max-w-[460px]">
                @include('aquascape::customers.partials.auth-header', [
                    'icon' => 'icon-gdpr-safe',
                    'title' => trans('aquavault::app.customers.forgot-password.title'),
                    'text' => trans('aquavault::app.customers.forgot-password.text'),
                ])

                {!! view_render_event('bagisto.shop.customers.forget_password.before') !!}

                <div class="av-form">
                    <x-shop::form :action="route('shop.customers.forgot_password.store')">
                        {!! view_render_event('bagisto.shop.customers.forget_password_form_controls.before') !!}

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

                        {!! view_render_event('bagisto.shop.customers.forget_password_form_controls.email.after') !!}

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
                            @lang('aquavault::app.customers.forgot-password.button')
                        </button>

                        {!! view_render_event('bagisto.shop.customers.forget_password_form_controls.after') !!}
                    </x-shop::form>
                </div>

                {!! view_render_event('bagisto.shop.customers.forget_password.after') !!}

                <!-- Back To Sign In -->
                <p class="mt-7 text-[17px] text-av-muted">
                    @lang('aquavault::app.customers.forgot-password.remembered')

                    <a
                        class="font-bold text-av-primary hover:underline"
                        href="{{ route('shop.customer.session.index') }}"
                    >
                        @lang('aquavault::app.customers.sign-up.sign-in')
                    </a>
                </p>
            </div>
        </div>
    </div>

    @push('scripts')
        {!! \Webkul\Customer\Facades\Captcha::renderJS() !!}
    @endpush
</x-shop::layouts>

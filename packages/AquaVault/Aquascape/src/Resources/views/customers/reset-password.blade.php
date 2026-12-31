<!-- SEO Meta Content -->
@push('meta')
    <meta
        name="description"
        content="@lang('shop::app.customers.reset-password.title')"
    />

    <meta
        name="keywords"
        content="@lang('shop::app.customers.reset-password.title')"
    />
@endPush

<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.customers.reset-password.title')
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
            {!! view_render_event('bagisto.shop.customers.reset_password.logo.before') !!}

            {!! view_render_event('bagisto.shop.customers.reset_password.logo.after') !!}

            <!-- Form Card -->
            <div class="w-full max-w-[460px]">
                @include('aquascape::customers.partials.auth-header', [
                    'icon' => 'icon-gdpr-safe',
                    'title' => trans('aquavault::app.customers.reset-password.title'),
                    'text' => trans('aquavault::app.customers.reset-password.text'),
                ])

                {!! view_render_event('bagisto.shop.customers.reset_password.before') !!}

                <div class="av-form">
                    <x-shop::form :action="route('shop.customers.reset_password.store')" >
                        <x-shop::form.control-group.control
                            type="hidden"
                            name="token"
                            :value="$token"
                        />

                        {!! view_render_event('bagisto.shop.customers.reset_password_form_controls.before') !!}

                        <!-- Email -->
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.customers.reset-password.email')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="email"
                                id="email"
                                name="email"
                                rules="required|email"
                                :value="old('email')"
                                :label="trans('shop::app.customers.reset-password.email')"
                                placeholder="email@example.com"
                                :aria-label="trans('shop::app.customers.reset-password.email')"
                                aria-required="true"
                            />

                            <x-shop::form.control-group.error control-name="email" />
                        </x-shop::form.control-group>

                        <!-- Password -->
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.customers.reset-password.password')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="password"
                                name="password"
                                rules="required|min:6"
                                value=""
                                :label="trans('shop::app.customers.reset-password.password')"
                                :placeholder="trans('shop::app.customers.reset-password.password')"
                                ref="password"
                                :aria-label="trans('shop::app.customers.reset-password.password')"
                                aria-required="true"
                            />

                            <x-shop::form.control-group.error control-name="password" />
                        </x-shop::form.control-group>

                        <!-- Confirm Password -->
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label>
                                @lang('shop::app.customers.reset-password.confirm-password')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="password"
                                name="password_confirmation"
                                rules="confirmed:@password"
                                value=""
                                :label="trans('shop::app.customers.reset-password.confirm-password')"
                                :placeholder="trans('shop::app.customers.reset-password.confirm-password')"
                                :aria-label="trans('shop::app.customers.reset-password.confirm-password')"
                                aria-required="true"
                            />

                            <x-shop::form.control-group.error control-name="password" />
                        </x-shop::form.control-group>

                        {!! view_render_event('bagisto.shop.customers.reset_password_form_controls.after') !!}

                        {!! view_render_event('bagisto.shop.customers.reset_password.submit_button.before') !!}

                        <!-- Submit Button -->
                        <div class="mt-2">
                            <button
                                class="aq-button w-full"
                                type="submit"
                            >
                                @lang('shop::app.customers.reset-password.submit-btn-title')
                            </button>
                        </div>

                        {!! view_render_event('bagisto.shop.customers.reset_password.submit_button.after') !!}
                    </x-shop::form>
                </div>

                {!! view_render_event('bagisto.shop.customers.reset_password.after') !!}
            </div>
        </div>
    </div>
</x-shop::layouts>

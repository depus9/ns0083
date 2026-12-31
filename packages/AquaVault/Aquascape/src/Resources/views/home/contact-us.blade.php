@php
    $contact = app(\AquaVault\Theme\Support\StoreDetails::class)->contact();
@endphp

<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.home.contact.title')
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
            <div class="w-full max-w-[560px]">
                <h1 class="font-dmserif text-[clamp(38px,4vw,56px)] leading-[1.04] text-av-brand">
                    @lang('shop::app.home.contact.title')
                </h1>

                <p class="mt-3 text-[17px] leading-relaxed text-av-muted">@lang('shop::app.home.contact.about')</p>

                <!-- Other Ways To Reach The Store -->
                @if ($contact)
                    <div
                        class="mt-5 flex flex-wrap gap-x-7 gap-y-2 text-[17px]"
                        v-pre
                    >
                        @isset($contact['phone'])
                            <a
                                href="tel:{{ preg_replace('/[^0-9+]/', '', $contact['phone']) }}"
                                class="aq-link"
                            >
                                {{ $contact['phone'] }}
                            </a>
                        @endisset

                        @isset($contact['email'])
                            <a
                                href="mailto:{{ $contact['email'] }}"
                                class="aq-link break-all"
                            >
                                {{ $contact['email'] }}
                            </a>
                        @endisset

                        @isset($contact['hours'])
                            <span class="text-av-muted">{{ $contact['hours'] }}</span>
                        @endisset
                    </div>
                @endif

                <div
                    id="contact-us-form"
                    class="av-form mt-8"
                >
                    <!-- Contact Form -->
                    <x-shop::form :action="route('shop.home.contact_us.send_mail')">
                        <!-- Name -->
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.home.contact.name')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="text"
                                name="name"
                                rules="required"
                                :value="old('name')"
                                :label="trans('shop::app.home.contact.name')"
                                :placeholder="trans('shop::app.home.contact.name')"
                                :aria-label="trans('shop::app.home.contact.name')"
                                aria-required="true"
                            />

                            <x-shop::form.control-group.error control-name="name" />
                        </x-shop::form.control-group>

                        <!-- Email -->
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.home.contact.email')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="email"
                                name="email"
                                rules="required|email"
                                :value="old('email')"
                                :label="trans('shop::app.home.contact.email')"
                                :placeholder="trans('shop::app.home.contact.email')"
                                :aria-label="trans('shop::app.home.contact.email')"
                                aria-required="true"
                            />

                            <x-shop::form.control-group.error control-name="email" />
                        </x-shop::form.control-group>

                        <!-- Contact -->
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label>
                                @lang('shop::app.home.contact.phone-number')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="text"
                                name="contact"
                                rules="phone"
                                :value="old('contact')"
                                :label="trans('shop::app.home.contact.phone-number')"
                                :placeholder="trans('shop::app.home.contact.phone-number')"
                                :aria-label="trans('shop::app.home.contact.phone-number')"
                            />

                            <x-shop::form.control-group.error control-name="contact" />
                        </x-shop::form.control-group>

                        <!-- Message -->
                        <x-shop::form.control-group>
                            <x-shop::form.control-group.label class="required">
                                @lang('shop::app.home.contact.desc')
                            </x-shop::form.control-group.label>

                            <x-shop::form.control-group.control
                                type="textarea"
                                name="message"
                                rules="required"
                                :label="trans('shop::app.home.contact.message')"
                                :placeholder="trans('shop::app.home.contact.describe-here')"
                                :aria-label="trans('shop::app.home.contact.message')"
                                aria-required="true"
                                rows="6"
                            />

                            <x-shop::form.control-group.error control-name="message" />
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
                            type="submit"
                            class="aq-button mt-2 w-full"
                        >
                            @lang('shop::app.home.contact.submit')
                        </button>
                    </x-shop::form>
                </div>
            </div>
        </div>
    </div>

    @push('scripts')
        {!! \Webkul\Customer\Facades\Captcha::renderJS() !!}
    @endpush
</x-shop::layouts>

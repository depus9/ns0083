<x-shop::modal ref="contactUsModal">
    <x-slot:header>
        <h2 class="text-lg font-semibold max-md:text-base">
            @lang('shop::app.products.view.contact-us.title')
        </h2>
    </x-slot>

    <x-slot:content>
        <x-shop::form :action="route('shop.home.contact_us.send_mail')">
            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required">
                    @lang('shop::app.products.view.contact-us.name')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    name="name"
                    rules="required"
                    :value="old('name')"
                    :label="trans('shop::app.products.view.contact-us.name')"
                    :placeholder="trans('shop::app.products.view.contact-us.name')"
                    :aria-label="trans('shop::app.products.view.contact-us.name')"
                    aria-required="true"
                />

                <x-shop::form.control-group.error control-name="name" />
            </x-shop::form.control-group>

            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required">
                    @lang('shop::app.products.view.contact-us.email')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="email"
                    name="email"
                    rules="required|email"
                    :value="old('email')"
                    :label="trans('shop::app.products.view.contact-us.email')"
                    :placeholder="trans('shop::app.products.view.contact-us.email')"
                    :aria-label="trans('shop::app.products.view.contact-us.email')"
                    aria-required="true"
                />

                <x-shop::form.control-group.error control-name="email" />
            </x-shop::form.control-group>

            <x-shop::form.control-group>
                <x-shop::form.control-group.label>
                    @lang('shop::app.products.view.contact-us.phone-number')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="text"
                    name="contact"
                    rules="phone"
                    :value="old('contact')"
                    :label="trans('shop::app.products.view.contact-us.phone-number')"
                    :placeholder="trans('shop::app.products.view.contact-us.phone-number')"
                    :aria-label="trans('shop::app.products.view.contact-us.phone-number')"
                />

                <x-shop::form.control-group.error control-name="contact" />
            </x-shop::form.control-group>

            <x-shop::form.control-group>
                <x-shop::form.control-group.label class="required">
                    @lang('shop::app.products.view.contact-us.desc')
                </x-shop::form.control-group.label>

                <x-shop::form.control-group.control
                    type="textarea"
                    name="message"
                    rules="required"
                    :label="trans('shop::app.products.view.contact-us.message')"
                    :placeholder="trans('shop::app.products.view.contact-us.describe-here')"
                    :aria-label="trans('shop::app.products.view.contact-us.message')"
                    aria-required="true"
                    rows="6"
                />

                <x-shop::form.control-group.error control-name="message" />
            </x-shop::form.control-group>

            @if (core()->getConfigData('customer.captcha.credentials.status'))
                <x-shop::form.control-group class="mt-5">
                    {!! \Webkul\Customer\Facades\Captcha::render() !!}

                    <x-shop::form.control-group.error control-name="recaptcha_token" />
                </x-shop::form.control-group>
            @endif

            <div class="mt-6 flex justify-end">
                <button
                    type="submit"
                    class="primary-button rounded-2xl px-8 py-3 max-sm:rounded-lg max-sm:px-6 max-sm:py-2"
                >
                    @lang('shop::app.products.view.contact-us.submit')
                </button>
            </div>
        </x-shop::form>
    </x-slot>
</x-shop::modal>

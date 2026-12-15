{!! view_render_event('bagisto.shop.components.layouts.header.desktop.top.before') !!}

@php
    $channel = core()->getCurrentChannel();

    $hasCurrencySwitcher = $channel->currencies()->count() > 1;

    $hasLocaleSwitcher = $channel->locales()->count() > 1;
@endphp

<v-topbar>
    <!-- Shimmer Effect -->
    <div class="bg-av-brand-ink">
        <div class="container flex h-9 items-center justify-between">
            <div
                class="shimmer h-4 w-72 rounded-sm opacity-20"
                role="presentation"
            >
            </div>

            <div
                class="shimmer h-4 w-48 rounded-sm opacity-20"
                role="presentation"
            >
            </div>
        </div>
    </div>
</v-topbar>

{!! view_render_event('bagisto.shop.components.layouts.header.desktop.top.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-topbar-template"
    >
        <div class="bg-av-brand-ink text-white">
            <div class="container flex h-9 items-center justify-between gap-6 text-xs font-medium">
                <!-- Store Message -->
                <p
                    class="truncate"
                    v-pre
                >
                    <span
                        class="icon-truck align-middle text-base ltr:mr-1.5 rtl:ml-1.5"
                        role="presentation"
                    ></span>

                    {{ core()->getConfigData('general.content.header_offer.title') ?: trans('aquavault::app.header.top.default-message') }}

                    @if (core()->getConfigData('general.content.header_offer.redirection_title'))
                        <a
                            href="{{ core()->getConfigData('general.content.header_offer.redirection_link') ?: route('shop.home.index') }}"
                            class="font-semibold underline underline-offset-2"
                        >
                            {{ core()->getConfigData('general.content.header_offer.redirection_title') }}
                        </a>
                    @endif
                </p>

                <div class="flex shrink-0 items-center gap-5">
                    {!! view_render_event('bagisto.shop.components.layouts.header.desktop.top.links.before') !!}

                    <a
                        href="{{ route('shop.home.contact_us') }}"
                        class="hover:underline"
                    >
                        @lang('aquavault::app.header.top.help')
                    </a>

                    <a
                        href="{{ route('shop.customers.account.orders.index') }}"
                        class="hover:underline"
                    >
                        @lang('aquavault::app.header.top.track-order')
                    </a>

                    {!! view_render_event('bagisto.shop.components.layouts.header.desktop.top.links.after') !!}

                    {!! view_render_event('bagisto.shop.components.layouts.header.desktop.top.currency_switcher.before') !!}

                    <!-- Currency Switcher -->
                    @if ($hasCurrencySwitcher)
                        <x-shop::dropdown position="bottom-{{ core()->getCurrentLocale()->direction === 'ltr' ? 'right' : 'left' }}">
                            <x-slot:toggle>
                                <button
                                    type="button"
                                    class="flex cursor-pointer items-center gap-1"
                                    @click="currencyToggler = ! currencyToggler"
                                >
                                    <span v-pre>
                                        {{ core()->getCurrentCurrency()->symbol . ' ' . core()->getCurrentCurrencyCode() }}
                                    </span>

                                    <span
                                        class="text-base"
                                        :class="{'icon-arrow-up': currencyToggler, 'icon-arrow-down': ! currencyToggler}"
                                        role="presentation"
                                    >
                                    </span>
                                </button>
                            </x-slot>

                            <x-slot:content class="journal-scroll max-h-125 p-0! text-av-ink">
                                <v-currency-switcher></v-currency-switcher>
                            </x-slot>
                        </x-shop::dropdown>
                    @endif

                    {!! view_render_event('bagisto.shop.components.layouts.header.desktop.top.currency_switcher.after') !!}

                    {!! view_render_event('bagisto.shop.components.layouts.header.desktop.top.locale_switcher.before') !!}

                    <!-- Locales Switcher -->
                    @if ($hasLocaleSwitcher)
                        <x-shop::dropdown position="bottom-{{ core()->getCurrentLocale()->direction === 'ltr' ? 'right' : 'left' }}">
                            <x-slot:toggle>
                                <button
                                    type="button"
                                    class="flex cursor-pointer items-center gap-1.5"
                                    @click="localeToggler = ! localeToggler"
                                >
                                    <img
                                        src="{{ ! empty(core()->getCurrentLocale()->logo_url)
                                                ? core()->getCurrentLocale()->logo_url
                                                : bagisto_asset('images/default-language.svg')
                                            }}"
                                        class="h-3"
                                        alt="@lang('shop::app.components.layouts.header.desktop.top.default-locale')"
                                        width="18"
                                        height="12"
                                    />

                                    <span v-pre>
                                        {{ $channel->locales()->orderBy('name')->where('code', app()->getLocale())->value('name') }}
                                    </span>

                                    <span
                                        class="text-base"
                                        :class="{'icon-arrow-up': localeToggler, 'icon-arrow-down': ! localeToggler}"
                                        role="presentation"
                                    ></span>
                                </button>
                            </x-slot>

                            <x-slot:content class="journal-scroll max-h-125 p-0! text-av-ink">
                                <v-locale-switcher></v-locale-switcher>
                            </x-slot>
                        </x-shop::dropdown>
                    @endif

                    {!! view_render_event('bagisto.shop.components.layouts.header.desktop.top.locale_switcher.after') !!}
                </div>
            </div>
        </div>
    </script>

    <script
        type="text/x-template"
        id="v-currency-switcher-template"
    >
        <div class="my-2.5 grid gap-1 overflow-auto max-md:my-0 sm:max-h-125">
            <button
                type="button"
                class="w-full cursor-pointer px-5 py-2 text-base hover:bg-gray-100 focus-visible:bg-gray-100 focus-visible:outline-hidden ltr:text-left rtl:text-right"
                v-for="currency in currencies"
                :class="{'bg-gray-100': currency.code == '{{ core()->getCurrentCurrencyCode() }}'}"
                @click="change(currency)"
            >
                @{{ currency.symbol + ' ' + currency.code }}
            </button>
        </div>
    </script>

    <script
        type="text/x-template"
        id="v-locale-switcher-template"
    >
        <div class="my-2.5 grid gap-1 overflow-auto max-md:my-0 sm:max-h-125">
            <button
                type="button"
                class="flex w-full cursor-pointer items-center gap-2.5 px-5 py-2 text-base hover:bg-gray-100 focus-visible:bg-gray-100 focus-visible:outline-hidden ltr:text-left rtl:text-right"
                :class="{'bg-gray-100': locale.code == '{{ app()->getLocale() }}'}"
                v-for="locale in locales"
                @click="change(locale)"                  
            >
                <img
                    :src="locale.logo_url || '{{ bagisto_asset('images/default-language.svg') }}'"
                    width="24"
                    height="16"
                />

                @{{ locale.name }}
            </button>
        </div>
    </script>

    <script type="module">
        app.component('v-topbar', {
            template: '#v-topbar-template',

            data() {
                return {
                    localeToggler: '',

                    currencyToggler: '',
                };
            },
        });

        app.component('v-currency-switcher', {
            template: '#v-currency-switcher-template',

            data() {
                return {
                    currencies: @json(core()->getCurrentChannel()->currencies),
                };
            },

            methods: {
                /**
                 * Reload the page in the chosen currency.
                 */
                change(currency) {
                    let url = new URL(window.location.href);

                    url.searchParams.set('currency', currency.code);

                    window.location.href = url.href;
                }
            }
        });

        app.component('v-locale-switcher', {
            template: '#v-locale-switcher-template',

            data() {
                return {
                    locales: @json(core()->getCurrentChannel()->locales()->orderBy('name')->get()),
                };
            },

            methods: {
                /**
                 * Reload the page in the chosen locale.
                 */
                change(locale) {
                    let url = new URL(window.location.href);

                    url.searchParams.set('locale', locale.code);

                    window.location.href = url.href;
                }
            }
        });
    </script>
@endPushOnce
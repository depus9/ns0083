<!-- SEO Meta Content -->
@push('meta')
    <meta name="description" content="@lang('shop::app.checkout.onepage.index.checkout')"/>

    <meta name="keywords" content="@lang('shop::app.checkout.onepage.index.checkout')"/>
@endPush

<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.checkout.onepage.index.checkout')
    </x-slot>

    {!! view_render_event('bagisto.shop.checkout.onepage.header.before') !!}

    @include('aquascape::categories.partials.page-header', [
        'crumbs' => [
            ['title' => trans('aquascape::app.cart.title'), 'url' => route('shop.checkout.cart.index')],
            ['title' => trans('aquavault::app.checkout.onepage.title'), 'url' => null],
        ],
        'title' => trans('aquavault::app.checkout.onepage.title'),
    ])

    {!! view_render_event('bagisto.shop.checkout.onepage.header.after') !!}

    <div class="container wrap-anywhere pb-10">
        {!! view_render_event('bagisto.shop.checkout.onepage.breadcrumbs.before') !!}

        {!! view_render_event('bagisto.shop.checkout.onepage.breadcrumbs.after') !!}

        <!-- Checkout Vue Component -->
        <v-checkout>
            <div class="min-h-svh"></div>
        </v-checkout>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-checkout-template"
        >
            <div
                class="grid min-h-svh content-start gap-5"
                v-if="! cart"
            >
                <span class="shimmer h-10 w-60 rounded-full"></span>

                <span class="shimmer h-90 rounded-[24px]"></span>
            </div>

            <template v-else>
                <div class="grid grid-cols-[minmax(0,1fr)_420px] items-start gap-16 max-xl:gap-9 max-lg:grid-cols-1 max-lg:gap-7">
                    <!-- Phone Summary -->
                    <details class="group rounded-[20px] bg-av-surface-3 px-5 lg:hidden">
                        <summary class="flex min-h-15 cursor-pointer list-none items-center gap-2 text-[17px] font-bold text-av-brand [&::-webkit-details-marker]:hidden">
                            @lang('aquascape::app.checkout.summary')

                            <span
                                class="icon-arrow-down text-2xl transition-transform group-open:rotate-180"
                                role="presentation"
                            ></span>

                            <span class="ml-auto text-xl font-extrabold">@{{ cart.formatted_grand_total }}</span>
                        </summary>

                        <div class="pb-5">
                            @include('shop::checkout.onepage.summary')
                        </div>
                    </details>

                    <!-- Steps -->
                    <div
                        id="steps-container"
                        class="aq-checkout av-form min-w-0"
                    >
                        <template v-if="['address', 'shipping', 'payment', 'review'].includes(currentStep)">
                            @include('shop::checkout.onepage.address')
                        </template>

                        <template v-if="cart.have_stockable_items && ['shipping', 'payment', 'review'].includes(currentStep)">
                            @include('shop::checkout.onepage.shipping')
                        </template>

                        <h2
                            class="aq-step-title is-waiting"
                            v-if="cart.have_stockable_items && currentStep === 'address'"
                        >
                            <span>2</span>

                            @lang('aquascape::app.checkout.delivery')
                        </h2>

                        <template v-if="['payment', 'review'].includes(currentStep)">
                            @include('shop::checkout.onepage.payment')
                        </template>

                        <h2
                            class="aq-step-title is-waiting"
                            v-if="['address', 'shipping'].includes(currentStep)"
                        >
                            <span>@{{ cart.have_stockable_items ? 3 : 2 }}</span>

                            @lang('aquascape::app.checkout.payment')
                        </h2>
                    </div>

                    <!-- Summary And Place Order -->
                    <div class="sticky top-28 rounded-[32px] bg-av-surface-3 p-8 max-lg:static max-lg:bg-transparent max-lg:p-0">
                        <div class="max-lg:hidden">
                            <h2 class="mb-5 font-dmserif text-[32px] leading-tight text-av-brand">@lang('aquascape::app.checkout.summary')</h2>

                            @include('shop::checkout.onepage.summary')
                        </div>

                        <p
                            class="mt-5 text-[15px] text-av-muted max-lg:hidden"
                            v-if="! canPlaceOrder"
                        >
                            @lang('aquascape::app.checkout.finish-steps')
                        </p>

                        <div
                            class="mt-6 max-lg:mt-0"
                            :class="{ 'aq-pay-bar': isPhone }"
                            v-if="canPlaceOrder"
                        >
                            <p class="text-2xl font-extrabold leading-none text-av-ink lg:hidden">@{{ cart.formatted_grand_total }}</p>

                            <template v-if="(selectedPaymentMethod || cart.payment_method) == 'paypal_smart_button'">
                                {!! view_render_event('bagisto.shop.checkout.onepage.summary.paypal_smart_button.before') !!}

                                <!-- Paypal Smart Button Vue Component -->
                                <v-paypal-smart-button></v-paypal-smart-button>

                                {!! view_render_event('bagisto.shop.checkout.onepage.summary.paypal_smart_button.after') !!}
                            </template>

                            <template v-else>
                                <x-shop::button
                                    type="button"
                                    class="aq-button max-w-none lg:w-full"
                                    :title="trans('aquascape::app.checkout.place-order')"
                                    ::disabled="isPlacingOrder"
                                    ::loading="isPlacingOrder"
                                    @click="placeOrder"
                                />
                            </template>
                        </div>
                    </div>
                </div>
            </template>
        </script>

        <script type="module">
            app.component('v-checkout', {
                template: '#v-checkout-template',

                data() {
                    return {
                        cart: null,

                        displayTax: {
                            prices: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_prices') }}",

                            subtotal: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_subtotal') }}",
                            
                            shipping: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_shipping_amount') }}",
                        },

                        isPhone: window.innerWidth < 1024,

                        isPlacingOrder: false,

                        currentStep: 'address',

                        shippingMethods: null,

                        paymentMethods: null,

                        selectedPaymentMethod: null,

                        canPlaceOrder: false,
                    }
                },

                created() {
                    const buyNow = new URLSearchParams(window.location.search).get('buy_now');

                    if (buyNow) {
                        this.$axios.interceptors.request.use((config) => {
                            config.params = { ...(config.params || {}), buy_now: buyNow };

                            return config;
                        });
                    }
                },

                mounted() {
                    this.getCart();
                },

                methods: {
                    /**
                     * Load the cart and its totals.
                     */
                    getCart() {
                        this.$axios.get("{{ route('shop.checkout.onepage.summary') }}")
                            .then(response => {
                                this.cart = response.data.data;

                                this.scrollToCurrentStep();
                            })
                            .catch(error => {});
                    },

                    /**
                     * Open a step, clearing what it held before.
                     */
                    stepForward(step) {
                        this.currentStep = step;

                        if (step == 'review') {
                            this.canPlaceOrder = true;

                            return;
                        }

                        this.canPlaceOrder = false;

                        if (this.currentStep == 'shipping') {
                            this.shippingMethods = null;
                        } else if (this.currentStep == 'payment') {
                            this.paymentMethods = null;
                        }
                    },

                    /**
                     * Take the choices the server offers for the open step.
                     */
                    stepProcessed(data) {
                        if (this.currentStep == 'shipping') {
                            this.shippingMethods = data;
                        } else if (this.currentStep == 'payment') {
                            this.paymentMethods = data;
                        }

                        this.getCart();
                    },

                    /**
                     * Bring the step that has just opened to the top of the page.
                     */
                    scrollToCurrentStep() {
                        if (this.currentStep === 'address') {
                            return;
                        }

                        this.$nextTick(() => document
                            .getElementById(`step-${this.currentStep === 'shipping' ? 'delivery' : 'payment'}`)
                            ?.scrollIntoView({ behavior: 'smooth', block: 'start' }));
                    },

                    /**
                     * Remember the chosen payment method, which decides how the order is placed.
                     */
                    setSelectedPaymentMethod(method) {
                        this.selectedPaymentMethod = method;
                    },

                    /**
                     * Place the order, following the payment provider when it takes over.
                     */
                    placeOrder() {
                        if ((this.selectedPaymentMethod || this.cart.payment_method) == 'paypal_smart_button') {
                            return;
                        }

                        this.isPlacingOrder = true;

                        this.$axios.post('{{ route('shop.checkout.onepage.orders.store') }}')
                            .then(response => {
                                if (response.data.data.redirect) {
                                    window.location.href = response.data.data.redirect_url;
                                } else {
                                    window.location.href = '{{ route('shop.checkout.onepage.success') }}';
                                }

                                this.isPlacingOrder = false;
                            })
                            .catch(error => {
                                this.isPlacingOrder = false

                                this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                            });
                    }
                },
            });
        </script>

        <script type="module">
            window.addEventListener('pageshow', (event) => {
                if (
                    event.persisted
                    || performance.getEntriesByType('navigation')[0]?.type === 'back_forward'
                ) {
                    window.location.reload();
                }
            });
        </script>
    @endPushOnce
</x-shop::layouts>

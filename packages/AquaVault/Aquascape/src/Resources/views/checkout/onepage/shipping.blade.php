{!! view_render_event('bagisto.shop.checkout.onepage.shipping_methods.before') !!}

<v-shipping-methods
    :methods="shippingMethods"
    @processing="stepForward"
    @processed="stepProcessed"
>
    <div class="aq-step min-h-60"></div>
</v-shipping-methods>

{!! view_render_event('bagisto.shop.checkout.onepage.shipping_methods.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-shipping-methods-template"
    >
        <section
            id="step-delivery"
            class="aq-step"
        >
            <h2 class="aq-step-title">
                <span>2</span>

                @lang('aquascape::app.checkout.delivery')
            </h2>

            <div class="aq-step-body">
                <div
                    class="grid gap-3"
                    v-if="! methods"
                >
                    <span
                        class="shimmer h-19 rounded-[20px]"
                        v-for="line in 2"
                    ></span>
                </div>

                <div
                    class="grid gap-3"
                    role="radiogroup"
                    aria-label="@lang('aquascape::app.checkout.delivery')"
                    v-else
                >
                    <template v-for="method in methods">
                        {!! view_render_event('bagisto.shop.checkout.onepage.shipping_method.before') !!}

                        <label
                            class="aq-choice"
                            v-for="rate in method.rates"
                        >
                            <input
                                type="radio"
                                name="shipping_method"
                                :id="rate.method"
                                :value="rate.method"
                                @change="store(rate.method)"
                            >

                            <span class="min-w-0 flex-1">
                                <strong class="block text-[17px] text-av-brand">@{{ rate.method_title }}</strong>

                                <span class="block text-[15px] text-av-muted">@{{ rate.method_description }}</span>
                            </span>

                            <strong class="shrink-0 text-lg text-av-ink">@{{ rate.base_formatted_price }}</strong>
                        </label>

                        {!! view_render_event('bagisto.shop.checkout.onepage.shipping_method.after') !!}
                    </template>
                </div>
            </div>
        </section>
    </script>

    <script type="module">
        app.component('v-shipping-methods', {
            template: '#v-shipping-methods-template',

            props: {
                methods: {
                    type: Object,
                    required: true,
                    default: () => null,
                },
            },

            emits: ['processing', 'processed'],

            methods: {
                /**
                 * Save the choice and open the next step.
                 */
                store(selectedMethod) {
                    this.$emit('processing', 'payment');

                    this.$axios.post("{{ route('shop.checkout.onepage.shipping_methods.store') }}", {    
                            shipping_method: selectedMethod,
                        })
                        .then(response => {
                            if (response.data.redirect_url) {
                                window.location.href = response.data.redirect_url;
                            } else {
                                this.$emit('processed', response.data.payment_methods);
                            }
                        })
                        .catch(error => {
                            this.$emit('processing', 'shipping');

                            if (error.response.data.redirect_url) {
                                window.location.href = error.response.data.redirect_url;
                            }
                        });
                },
            },
        });
    </script>
@endPushOnce

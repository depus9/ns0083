{!! view_render_event('bagisto.shop.checkout.onepage.payment_methods.before') !!}

<v-payment-methods
    :methods="paymentMethods"
    :has-delivery="Boolean(cart.have_stockable_items)"
    @payment-method-selected="setSelectedPaymentMethod"
    @processing="stepForward"
    @processed="stepProcessed"
>
    <div class="aq-step min-h-60"></div>
</v-payment-methods>

{!! view_render_event('bagisto.shop.checkout.onepage.payment_methods.after') !!}

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-payment-methods-template"
    >
        <section
            id="step-payment"
            class="aq-step"
        >
            <h2 class="aq-step-title">
                <span>@{{ hasDelivery ? 3 : 2 }}</span>

                @lang('aquascape::app.checkout.payment')
            </h2>

            {!! view_render_event('bagisto.shop.checkout.onepage.payment_method.accordion.before') !!}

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
                    aria-label="@lang('aquascape::app.checkout.payment')"
                    v-else
                >
                    <template v-for="payment in methods">
                        {!! view_render_event('bagisto.shop.checkout.payment-method.before') !!}

                        <label class="aq-choice">
                            <input
                                type="radio"
                                name="payment[method]"
                                :id="payment.method"
                                :value="payment.payment"
                                @change="store(payment)"
                            >

                            <span class="min-w-0 flex-1">
                                {!! view_render_event('bagisto.shop.checkout.onepage.payment-method.title.before') !!}

                                <strong class="block text-[17px] text-av-brand">@{{ payment.method_title }}</strong>

                                {!! view_render_event('bagisto.shop.checkout.onepage.payment-method.title.after') !!}

                                {!! view_render_event('bagisto.shop.checkout.onepage.payment-method.description.before') !!}

                                <span
                                    class="block text-[15px] text-av-muted"
                                    v-if="payment.description !== payment.method_title"
                                >
                                    @{{ payment.description }}
                                </span>

                                {!! view_render_event('bagisto.shop.checkout.onepage.payment-method.description.after') !!}
                            </span>

                            {!! view_render_event('bagisto.shop.checkout.onepage.payment-method.image.before') !!}

                            <img
                                class="h-9 w-16 shrink-0 object-contain"
                                :src="payment.image"
                                alt=""
                                width="64"
                                height="36"
                            >

                            {!! view_render_event('bagisto.shop.checkout.onepage.payment-method.image.after') !!}
                        </label>

                        {!! view_render_event('bagisto.shop.checkout.payment-method.after') !!}
                    </template>
                </div>
            </div>

            {!! view_render_event('bagisto.shop.checkout.onepage.payment_method.accordion.after') !!}
        </section>
    </script>

    <script type="module">
        app.component('v-payment-methods', {
            template: '#v-payment-methods-template',

            props: {
                hasDelivery: Boolean,

                methods: {
                    type: Object,
                    required: true,
                    default: () => null,
                },
            },

            emits: ['payment-method-selected', 'processing', 'processed'],

            methods: {
                /**
                 * Save the choice and open the next step.
                 */
                store(selectedMethod) {
                    this.$emit('payment-method-selected', selectedMethod.method);

                    this.$emit('processing', 'review');

                    this.$axios.post("{{ route('shop.checkout.onepage.payment_methods.store') }}", {
                            payment: selectedMethod
                        })
                        .then(response => {
                            this.$emit('processed', response.data.cart);
                        })
                        .catch(error => {
                            this.$emit('processing', 'payment');

                            if (error.response.data.redirect_url) {
                                window.location.href = error.response.data.redirect_url;
                            }
                        });
                },
            },
        });
    </script>
@endPushOnce

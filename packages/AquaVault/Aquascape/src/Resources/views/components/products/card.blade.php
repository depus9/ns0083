<v-product-card
    {{ $attributes }}
    :product="product"
>
</v-product-card>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-product-card-template"
    >
        <article
            class="aq-card relative flex w-full flex-col"
            :style="{ '--aq-card': tint }"
        >
            <div class="relative">
                {!! view_render_event('bagisto.shop.components.products.card.image.before') !!}

                <!-- Picture -->
                <a
                    class="aq-card-picture"
                    :href="url"
                    tabindex="-1"
                    aria-hidden="true"
                    @click="$motion.keepPicture($refs.picture)"
                >
                    <span class="aq-sway block h-full w-full">
                        <img
                            ref="picture"
                            data-grow
                            :src="product.base_image.medium_image_url"
                            :srcset="`${product.base_image.medium_image_url} 300w, ${product.base_image.large_image_url} 560w`"
                            sizes="(max-width: 640px) 46vw, 300px"
                            alt=""
                            width="300"
                            height="300"
                            loading="lazy"
                        >
                    </span>
                </a>

                {!! view_render_event('bagisto.shop.components.products.card.image.after') !!}

                <!-- Labels -->
                <p
                    class="pointer-events-none absolute left-3 top-3 rounded-full bg-white px-3 py-1 text-[13px] font-bold text-av-brand"
                    v-if="! product.is_saleable || product.on_sale || product.is_new"
                >
                    <span v-if="! product.is_saleable">@lang('aquascape::app.card.sold-out')</span>

                    <span
                        class="text-av-accent"
                        v-else-if="product.on_sale"
                    >
                        @lang('aquascape::app.card.sale')
                    </span>

                    <span v-else>@lang('aquascape::app.card.new')</span>
                </p>

                {!! view_render_event('bagisto.shop.components.products.card.wishlist_option.before') !!}

                @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                    <button
                        type="button"
                        class="absolute right-2 top-2 flex h-11 w-11 cursor-pointer items-center justify-center rounded-full text-[22px] text-av-brand transition-colors hover:bg-white"
                        :class="product.is_wishlist ? 'icon-heart-fill text-av-accent' : 'icon-heart'"
                        :aria-pressed="Boolean(product.is_wishlist)"
                        aria-label="@lang('shop::app.components.products.card.add-to-wishlist')"
                        @click="addToWishlist()"
                    ></button>
                @endif

                {!! view_render_event('bagisto.shop.components.products.card.wishlist_option.after') !!}
            </div>

            <!-- Name And Needs -->
            <div class="mt-3.5 flex flex-1 flex-col">
                <p
                    class="mb-1 flex items-center gap-1.5 text-sm font-bold"
                    :class="['suits', 'helps'].includes(fit) ? 'text-av-success' : 'text-av-danger'"
                    v-if="fit"
                >
                    <span
                        :class="['suits', 'helps'].includes(fit) ? 'aq-tick' : 'icon-cancel'"
                        role="presentation"
                    ></span>

                    @{{ fitLabels[fit] }}
                </p>

                {!! view_render_event('bagisto.shop.components.products.card.name.before') !!}

                <h3 class="font-archivo text-[17px] font-bold leading-snug text-av-brand max-sm:text-base">
                    <a
                        class="wrap-anywhere hover:underline hover:decoration-2 hover:underline-offset-4"
                        :href="url"
                        @click="$motion.keepPicture($refs.picture)"
                    >
                        @{{ product.name }}
                    </a>
                </h3>

                {!! view_render_event('bagisto.shop.components.products.card.name.after') !!}

                <p
                    class="mt-0.5 text-[15px] leading-snug text-av-muted max-sm:text-sm"
                    v-if="factsLine"
                >
                    @{{ factsLine }}
                </p>

                {!! view_render_event('bagisto.shop.components.products.card.average_ratings.before') !!}

                <x-shop::products.ratings
                    class="mt-1 w-max border-0! p-0! text-xs"
                    ::average="product.ratings.average"
                    ::total="product.ratings.total"
                    ::rating="false"
                    v-if="product.ratings.total"
                />

                {!! view_render_event('bagisto.shop.components.products.card.average_ratings.after') !!}

                <!-- Price And Add -->
                <div class="mt-auto flex items-end justify-between gap-2 pt-3">
                    <div class="min-w-0">
                        {!! view_render_event('bagisto.shop.components.products.card.price.before') !!}

                        <div
                            class="flex flex-col text-lg font-extrabold leading-tight text-av-ink max-sm:text-base [&_*]:font-extrabold!"
                            v-html="product.price_html"
                        ></div>

                        {!! view_render_event('bagisto.shop.components.products.card.price.after') !!}
                    </div>

                    @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                        {!! view_render_event('bagisto.shop.components.products.card.add_to_cart.before') !!}

                        <button
                            type="button"
                            class="min-h-11 shrink-0 cursor-pointer rounded-full bg-av-brand px-5 text-[15px] font-bold text-white transition-colors hover:bg-av-primary disabled:cursor-not-allowed disabled:bg-av-surface-3 disabled:text-av-muted max-sm:px-4"
                            :disabled="! product.is_saleable || isAddingToCart"
                            :aria-label="'@lang('aquavault::app.products.card.add-to-cart-named')'.replace(':name', product.name)"
                            @click="addToCart()"
                        >
                            @lang('aquascape::app.card.add')
                        </button>

                        {!! view_render_event('bagisto.shop.components.products.card.add_to_cart.after') !!}
                    @endif
                </div>
            </div>
        </article>
    </script>

    <script type="module">
        app.component('v-product-card', {
            template: '#v-product-card-template',

            props: ['mode', 'product'],

            computed: {
                /**
                 * The address of the product's own page.
                 */
                url() {
                    return '{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', this.product.url_key);
                },

                /**
                 * The colour behind the picture, steady for each product.
                 */
                tint() {
                    return ['#e2eedc', '#dcebe6', '#eeeadb', '#e4eaee'][this.product.id % 4];
                },

                /**
                 * What the plant needs, or the store's own facts for anything that is not a plant.
                 */
                factsLine() {
                    const { light_level: light, co2_need: co2 } = this.product.facts?.needs ?? {};

                    if (! light) {
                        return (this.product.facts?.chips ?? []).join(', ') || this.product.facts?.category || '';
                    }

                    return [
                        `${light.label} @lang('aquascape::app.tank.light')`,
                        co2 && this.co2Text.replace(':need', co2.label.toLowerCase()),
                    ].filter(Boolean).join(', ');
                },

                /**
                 * How the plant would do in the shopper's tank, once they have described it.
                 */
                fit() {
                    return this.$tank.isSet ? this.$tank.verdict(this.product.facts?.needs) : null;
                },
            },

            data() {
                return {
                    co2Text: @json(trans('aquascape::app.card.co2')),

                    fitLabels: {
                        suits: @json(trans('aquascape::app.tank.suits')),

                        helps: @json(trans('aquascape::app.tank.helps-co2')),

                        light: @json(trans('aquascape::app.tank.needs-light')),

                        co2: @json(trans('aquascape::app.tank.needs-co2')),
                    },

                    isCustomer: '{{ auth()->guard('customer')->check() }}',

                    isAddingToCart: false,
                }
            },

            methods: {
                /**
                 * Toggle the product in the customer's wishlist, or send a guest to sign in.
                 */
                addToWishlist() {
                    if (this.isCustomer) {
                        this.$axios.post(`{{ route('shop.api.customers.account.wishlist.store') }}`, {
                                product_id: this.product.id
                            })
                            .then(response => {
                                this.product.is_wishlist = ! this.product.is_wishlist;

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                            })
                            .catch(error => {});
                        } else {
                            window.location.href = "{{ route('shop.customer.session.index')}}";
                        }
                },

                /**
                 * Add the product to the compare list, on the server for a customer and in the browser for a guest.
                 */
                addToCompare(productId) {
                    if (this.isCustomer) {
                        this.$axios.post('{{ route("shop.api.compare.store") }}', {
                                'product_id': productId
                            })
                            .then(response => {
                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                            })
                            .catch(error => {
                                if ([400, 422].includes(error.response.status)) {
                                    this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.data.message });

                                    return;
                                }

                                this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message});
                            });

                        return;
                    }

                    let items = this.getStorageValue() ?? [];

                    if (items.length) {
                        if (! items.includes(productId)) {
                            items.push(productId);

                            localStorage.setItem('compare_items', JSON.stringify(items));

                            this.$emitter.emit('add-flash', { type: 'success', message: "@lang('shop::app.components.products.card.add-to-compare-success')" });
                        } else {
                            this.$emitter.emit('add-flash', { type: 'warning', message: "@lang('shop::app.components.products.card.already-in-compare')" });
                        }
                    } else {
                        localStorage.setItem('compare_items', JSON.stringify([productId]));

                        this.$emitter.emit('add-flash', { type: 'success', message: "@lang('shop::app.components.products.card.add-to-compare-success')" });

                    }
                },

                /**
                 * Return the compare list kept in the browser.
                 */
                getStorageValue(key) {
                    let value = localStorage.getItem('compare_items');

                    if (! value) {
                        return [];
                    }

                    return JSON.parse(value);
                },

                /**
                 * Add one of the product to the cart and refresh the mini cart.
                 */
                addToCart() {
                    this.isAddingToCart = true;

                    this.$motion.flyToCart(this.$refs.picture);

                    this.$axios.post('{{ route("shop.api.checkout.cart.store") }}', {
                            'quantity': 1,
                            'product_id': this.product.id,
                        })
                        .then(response => {
                            if (response.data.message) {
                                this.$emitter.emit('update-mini-cart', response.data.data);
                            } else {
                                this.$emitter.emit('add-flash', { type: 'warning', message: response.data.data.message });
                            }

                            this.isAddingToCart = false;
                        })
                        .catch(error => {
                            this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });

                            if (error.response.data.redirect_uri) {
                                window.location.href = error.response.data.redirect_uri;
                            }

                            this.isAddingToCart = false;
                        });
                },
            },
        });
    </script>
@endpushOnce

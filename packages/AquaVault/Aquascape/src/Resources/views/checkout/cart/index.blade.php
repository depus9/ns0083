<!-- SEO Meta Content -->
@push('meta')
    <meta name="description" content="@lang('shop::app.checkout.cart.index.cart')"/>

    <meta name="keywords" content="@lang('shop::app.checkout.cart.index.cart')"/>
@endPush

<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.checkout.cart.index.cart')
    </x-slot>

    {!! view_render_event('bagisto.shop.checkout.cart.header.before') !!}

    {!! view_render_event('bagisto.shop.checkout.cart.logo.before') !!}

    {!! view_render_event('bagisto.shop.checkout.cart.logo.after') !!}

    @include('aquascape::categories.partials.page-header', [
        'crumbs' => [
            ['title' => trans('aquavault::app.listing.home'), 'url' => route('shop.home.index')],
            ['title' => trans('aquascape::app.cart.title'), 'url' => null],
        ],
        'title' => trans('aquascape::app.cart.title'),
    ])

    {!! view_render_event('bagisto.shop.checkout.cart.header.after') !!}

    <div class="container pb-10">
        {!! view_render_event('bagisto.shop.checkout.cart.breadcrumbs.before') !!}

        {!! view_render_event('bagisto.shop.checkout.cart.breadcrumbs.after') !!}

        @php
            $errors = \Webkul\Checkout\Facades\Cart::getErrors();
        @endphp

        @if (! empty($errors) && $errors['error_code'] === 'MINIMUM_ORDER_AMOUNT')
            <div class="mb-5 w-full rounded-xl border border-av-amber/40 bg-av-amber/10 px-5 py-3 text-sm font-medium text-av-ink">
                {{ $errors['message'] }}: {{ $errors['amount'] }}
            </div>
        @endif

        <v-cart ref="vCart">
            <div class="min-h-100"></div>
        </v-cart>
    </div>

    @if (core()->getConfigData('sales.checkout.shopping_cart.cross_sell'))
        {!! view_render_event('bagisto.shop.checkout.cart.cross_sell_carousel.before') !!}

        <!-- Cross-sell Product Carousal -->
        <x-shop::products.carousel
            :title="trans('shop::app.checkout.cart.index.cross-sell.title')"
            :src="route('shop.api.checkout.cart.cross_sell.index')"
        >
        </x-shop::products.carousel>

        {!! view_render_event('bagisto.shop.checkout.cart.cross_sell_carousel.after') !!}
    @endif

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-cart-template"
        >
            <div>
                <div
                    class="grid min-h-100 content-start gap-5"
                    v-if="isLoading"
                >
                    <span
                        class="shimmer h-32 rounded-[24px]"
                        v-for="line in 3"
                    ></span>
                </div>

                <div
                    class="grid grid-cols-[minmax(0,1fr)_400px] items-start gap-14 max-xl:gap-9 max-lg:grid-cols-1"
                    v-else-if="cart?.items?.length"
                >
                    <div>
                        {!! view_render_event('bagisto.shop.checkout.cart.cart_mass_actions.before') !!}

                        <!-- Actions For Several Items -->
                        <div class="flex min-h-11 flex-wrap items-center gap-x-6 gap-y-1 text-base text-av-muted">
                            <label class="flex cursor-pointer items-center gap-3">
                                <input
                                    type="checkbox"
                                    class="h-5 w-5 cursor-pointer accent-av-brand"
                                    v-model="allSelected"
                                    @change="selectAll"
                                >

                                @{{ selectedItemsCount ? "@lang('shop::app.checkout.cart.index.items-selected')".replace(':count', selectedItemsCount) : "@lang('shop::app.checkout.cart.index.select-all')" }}
                            </label>

                            <template v-if="selectedItemsCount">
                                <button
                                    type="button"
                                    class="aq-link min-h-11 cursor-pointer"
                                    @click="removeSelectedItems"
                                >
                                    @lang('shop::app.checkout.cart.index.remove')
                                </button>

                                @if (
                                    auth()->guard()->check()
                                    && core()->getConfigData('customer.settings.wishlist.wishlist_option')
                                )
                                    <button
                                        type="button"
                                        class="aq-link min-h-11 cursor-pointer"
                                        @click="moveToWishlistSelectedItems"
                                    >
                                        @lang('shop::app.checkout.cart.index.move-to-wishlist')
                                    </button>
                                @endif
                            </template>
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.cart.cart_mass_actions.after') !!}

                        {!! view_render_event('bagisto.shop.checkout.cart.item.listing.before') !!}

                        <!-- Items -->
                        <ul class="mt-2 divide-y divide-av-line border-y border-av-line">
                            <li
                                class="grid grid-cols-[auto_148px_minmax(0,1fr)] items-center gap-6 py-6 max-md:grid-cols-[auto_92px_minmax(0,1fr)] max-md:gap-3.5 max-md:py-5"
                                v-for="item in cart?.items"
                                :key="item.id"
                            >
                                <input
                                    type="checkbox"
                                    class="h-5 w-5 cursor-pointer accent-av-brand"
                                    :aria-label="`@lang('shop::app.checkout.cart.index.select-cart-item'): ${item.name}`"
                                    v-model="item.selected"
                                    @change="updateAllSelected"
                                >

                                <div>
                                    {!! view_render_event('bagisto.shop.checkout.cart.item_image.before') !!}

                                    <a
                                        class="aq-card-picture"
                                        :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key)"
                                        tabindex="-1"
                                        aria-hidden="true"
                                    >
                                        <img
                                            :src="item.base_image.medium_image_url"
                                            alt=""
                                            width="148"
                                            height="148"
                                        >
                                    </a>

                                    {!! view_render_event('bagisto.shop.checkout.cart.item_image.after') !!}
                                </div>

                                <div>
                                    <div class="flex items-start justify-between gap-4 max-md:flex-col max-md:gap-0.5">
                                        <div class="min-w-0">
                                            {!! view_render_event('bagisto.shop.checkout.cart.item_name.before') !!}

                                            <a
                                                class="wrap-anywhere font-dmserif text-[27px] leading-tight text-av-brand hover:underline hover:decoration-2 hover:underline-offset-4 max-md:text-xl"
                                                :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key)"
                                            >
                                                @{{ item.name }}
                                            </a>

                                            {!! view_render_event('bagisto.shop.checkout.cart.item_name.after') !!}

                                            {!! view_render_event('bagisto.shop.checkout.cart.item_details.before') !!}

                                            <p
                                                class="mt-0.5 text-[15px] text-av-muted"
                                                v-for="attribute in item.options"
                                            >
                                                @{{ attribute.attribute_name }}:

                                                <a
                                                    class="underline"
                                                    :href="attribute.file_url"
                                                    :download="attribute.file_name"
                                                    v-if="attribute?.attribute_type === 'file'"
                                                >
                                                    @{{ attribute.file_name }}
                                                </a>

                                                <template v-else>@{{ attribute.option_label }}</template>
                                            </p>

                                            {!! view_render_event('bagisto.shop.checkout.cart.item_details.after') !!}
                                        </div>

                                        {!! view_render_event('bagisto.shop.checkout.cart.total.before') !!}

                                        <p class="shrink-0 text-right text-xl font-extrabold text-av-ink max-md:text-left max-md:text-base">
                                            <template v-if="displayTax.prices == 'including_tax'">@{{ item.formatted_total_incl_tax }}</template>

                                            <template v-else-if="displayTax.prices == 'both'">
                                                @{{ item.formatted_total_incl_tax }}

                                                <span class="block text-sm font-normal text-av-muted">
                                                    @lang('shop::app.checkout.cart.index.excl-tax') @{{ item.formatted_total }}
                                                </span>
                                            </template>

                                            <template v-else>@{{ item.formatted_total }}</template>
                                        </p>

                                        {!! view_render_event('bagisto.shop.checkout.cart.total.after') !!}
                                    </div>

                                    <div class="mt-4 flex items-center gap-5 max-md:mt-2.5 max-md:justify-between max-md:gap-3">
                                        {!! view_render_event('bagisto.shop.checkout.cart.quantity_changer.before') !!}

                                        <x-shop::quantity-changer
                                            v-if="item.can_change_qty"
                                            ::key="'qty-' + item.id + '-' + refreshKey"
                                            class="h-11 w-max gap-x-4 rounded-full border-av-line! px-4"
                                            name="quantity"
                                            ::value="item?.quantity"
                                            :removable="true"
                                            @change="saveQuantity(item.id, $event)"
                                            @remove="removeItem(item.id)"
                                        />

                                        {!! view_render_event('bagisto.shop.checkout.cart.quantity_changer.after') !!}

                                        {!! view_render_event('bagisto.shop.checkout.cart.remove_button.before') !!}

                                        <button
                                            type="button"
                                            class="min-h-11 cursor-pointer text-[15px] font-semibold text-av-muted underline underline-offset-4 hover:text-av-danger"
                                            :aria-label="`@lang('shop::app.checkout.cart.index.remove') ${item.name}`"
                                            @click="removeItem(item.id)"
                                        >
                                            @lang('shop::app.checkout.cart.index.remove')
                                        </button>

                                        {!! view_render_event('bagisto.shop.checkout.cart.remove_button.after') !!}
                                    </div>
                                </div>
                            </li>
                        </ul>

                        {!! view_render_event('bagisto.shop.checkout.cart.item.listing.after') !!}

                        {!! view_render_event('bagisto.shop.checkout.cart.controls.before') !!}

                        {!! view_render_event('bagisto.shop.checkout.cart.continue_shopping.before') !!}

                        <a
                            href="{{ route('shop.search.index') }}"
                            class="aq-link mt-6 inline-block text-[17px]"
                        >
                            @lang('aquascape::app.cart.continue')
                        </a>

                        {!! view_render_event('bagisto.shop.checkout.cart.continue_shopping.after') !!}

                        {!! view_render_event('bagisto.shop.checkout.cart.controls.after') !!}
                    </div>

                    {!! view_render_event('bagisto.shop.checkout.cart.summary.before') !!}

                    @include('shop::checkout.cart.summary')

                    {!! view_render_event('bagisto.shop.checkout.cart.summary.after') !!}
                </div>

                <!-- Empty Cart -->
                <div
                    class="grid grid-cols-2 items-center gap-12 rounded-[36px] bg-av-surface-3 px-14 pt-8 max-lg:grid-cols-1 max-lg:gap-4 max-lg:rounded-[24px] max-lg:px-6 max-lg:text-center"
                    v-else
                >
                    <div class="py-10 max-lg:pb-2 max-lg:pt-6">
                        <h2 class="aq-title">@lang('aquascape::app.cart.empty-title')</h2>

                        <p class="mt-3 max-w-100 text-lg text-av-ink max-lg:mx-auto">@lang('aquascape::app.cart.empty-text')</p>

                        <a
                            href="{{ route('shop.search.index') }}"
                            class="aq-button mt-7"
                        >
                            @lang('aquascape::app.nav.shop-all')
                        </a>
                    </div>

                    <img
                        class="mx-auto h-100 w-auto max-lg:h-72"
                        src="{{ bagisto_asset('images/vessels/java-fern.webp') }}"
                        alt=""
                        width="782"
                        height="800"
                    >
                </div>
            </div>
        </script>

        <script type="module">
            app.component("v-cart", {
                template: '#v-cart-template',

                data() {
                    return  {
                        refreshKey: 0,

                        cart: [],

                        allSelected: false,

                        applied: {
                            quantity: {},
                        },

                        displayTax: {
                            prices: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_prices') }}",

                            subtotal: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_subtotal') }}",

                            shipping: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_shipping_amount') }}",
                        },

                        isLoading: true,

                        isStoring: false,
                    };
                },

                mounted() {
                    this.getCart();
                },

                computed: {
                    selectedItemsCount() {
                        return this.cart.items.filter(item => item.selected).length;
                    },
                },

                methods: {
                    /**
                     * Save a changed quantity once the shopper stops pressing the buttons.
                     */
                    saveQuantity(itemId, quantity) {
                        this.setItemQuantity(itemId, quantity);

                        clearTimeout(this.saveTimer);

                        this.saveTimer = setTimeout(() => this.update(), 500);
                    },

                    getCart() {
                        this.$axios.get('{{ route('shop.api.checkout.cart.index') }}')
                            .then(response => {
                                this.cart = response.data.data;

                                this.isLoading = false;

                                if (response.data.message) {
                                    this.$emitter.emit('add-flash', { type: 'info', message: response.data.message });
                                }
                            })
                            .catch(error => {});
                    },

                    setCart(cart) {
                        this.cart = cart;
                    },

                    selectAll() {
                        for (let item of this.cart.items) {
                            item.selected = this.allSelected;
                        }
                    },

                    updateAllSelected() {
                        this.allSelected = this.cart.items.every(item => item.selected);
                    },

                    update() {
                        this.isStoring = true;

                        this.$axios.put('{{ route('shop.api.checkout.cart.update') }}', { qty: this.applied.quantity })
                            .then(response => {
                                if (response.data.data?.items !== undefined) {
                                    this.cart = response.data.data;

                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                                } else {
                                    /**
                                     * On failure the endpoint returns `{ data: { message } }`
                                     * — the server-thrown reason is inside `data`, not at
                                     * the top level. Read from `data.message` first so the
                                     * flash actually shows (e.g. "inventory-warning").
                                     */
                                    this.$emitter.emit('add-flash', {
                                        type: 'warning',
                                        message: response.data.data?.message || response.data.message,
                                    });
                                }

                                this.isStoring = false;

                                /**
                                 * Bump the key to force the quantity-changers to
                                 * remount from the server's current values. On a
                                 * rejected update the `value` prop stays the same,
                                 * so the component's internal watch never fires
                                 * and the locally-incremented count would stick
                                 * on screen otherwise.
                                 */
                                this.applied.quantity = {};
                                this.refreshKey++;
                            })
                            .catch(error => {
                                this.isStoring = false;

                                this.applied.quantity = {};
                                this.refreshKey++;
                            });
                    },

                    setItemQuantity(itemId, quantity) {
                        this.applied.quantity[itemId] = quantity;
                    },

                    removeItem(itemId) {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                this.$axios.post('{{ route('shop.api.checkout.cart.destroy') }}', {
                                        '_method': 'DELETE',
                                        'cart_item_id': itemId,
                                    })
                                    .then(response => {
                                        this.cart = response.data.data;

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                    })
                                    .catch(error => {});
                            }
                        });
                    },

                    removeSelectedItems() {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                const selectedItemsIds = this.cart.items.flatMap(item => item.selected ? item.id : []);

                                this.$axios.post('{{ route('shop.api.checkout.cart.destroy_selected') }}', {
                                        '_method': 'DELETE',
                                        'ids': selectedItemsIds,
                                    })
                                    .then(response => {
                                        this.cart = response.data.data;

                                        this.$emitter.emit('update-mini-cart', response.data.data );

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                    })
                                    .catch(error => {});
                            }
                        });
                    },

                    moveToWishlistSelectedItems() {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                const selectedItemsIds = this.cart.items.flatMap(item => item.selected ? item.id : []);

                                const selectedItemsQty = this.cart.items.filter(item => item.selected).map(item => this.applied.quantity[item.id] ?? item.quantity);

                                this.$axios.post('{{ route('shop.api.checkout.cart.move_to_wishlist') }}', {
                                        'ids': selectedItemsIds,
                                        'qty': selectedItemsQty
                                    })
                                    .then(response => {
                                        this.cart = response.data.data;

                                        this.$emitter.emit('update-mini-cart', response.data.data );

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                    })
                                    .catch(error => {});
                            }
                        });
                    },
                }
            });
        </script>
    @endpushOnce
</x-shop::layouts>

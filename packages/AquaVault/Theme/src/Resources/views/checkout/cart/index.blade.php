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

    <!-- Page Header -->
    <div class="border-b border-av-line bg-white pb-6">
        @include('aquavault::categories.partials.page-header', [
            'crumbs' => [
                ['title' => trans('aquavault::app.listing.home'), 'url' => route('shop.home.index')],
                ['title' => trans('aquavault::app.checkout.cart.title'), 'url' => null],
            ],
            'title' => trans('aquavault::app.checkout.cart.title'),
        ])
    </div>

    {!! view_render_event('bagisto.shop.checkout.cart.header.after') !!}

    <div class="flex-auto">
        <div class="container pb-16 pt-8 max-md:pb-10 max-md:pt-5">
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
                <!-- Cart Shimmer Effect -->
                <x-shop::shimmer.checkout.cart :count="3" />
            </v-cart>
        </div>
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
                <!-- Cart Shimmer Effect -->
                <template v-if="isLoading">
                    <x-shop::shimmer.checkout.cart :count="3" />
                </template>

                <!-- Cart Information -->
                <template v-else>
                    <div
                        class="flex items-start gap-8 max-1060:flex-col max-md:gap-6"
                        v-if="cart?.items?.length"
                    >
                        <div class="flex w-full min-w-0 flex-1 flex-col gap-5">
                            <div class="overflow-hidden rounded-2xl border border-av-line bg-white">

                                {!! view_render_event('bagisto.shop.checkout.cart.cart_mass_actions.before') !!}

                                <!-- Cart Mass Action Container -->
                                <div class="flex items-center justify-between border-b border-av-line bg-av-surface-2 px-5 py-3">
                                    <div class="flex select-none items-center">
                                        <input
                                            type="checkbox"
                                            id="select-all"
                                            class="peer hidden"
                                            v-model="allSelected"
                                            @change="selectAll"
                                        >

                                        <label
                                            class="icon-uncheck peer-checked:icon-check-box cursor-pointer text-2xl text-av-primary peer-checked:text-av-primary"
                                            for="select-all"
                                            tabindex="0"
                                            aria-label="@lang('shop::app.checkout.cart.index.select-all')"
                                            aria-labelledby="select-all-label"
                                        >
                                        </label>

                                        <span
                                            class="text-[15px] font-semibold text-av-ink ltr:ml-2.5 rtl:mr-2.5"
                                            role="heading"
                                            aria-level="2"
                                        >
                                            @{{ "@lang('shop::app.checkout.cart.index.items-selected')".replace(':count', selectedItemsCount) }}
                                        </span>
                                    </div>

                                    <div v-if="selectedItemsCount">
                                        <span
                                            class="cursor-pointer text-base font-semibold text-av-primary hover:underline max-sm:text-xs"
                                            role="button"
                                            tabindex="0"
                                            @click="removeSelectedItems"
                                        >
                                            @lang('shop::app.checkout.cart.index.remove')
                                        </span>

                                        @if (
                                            auth()->guard()->check()
                                            && core()->getConfigData('customer.settings.wishlist.wishlist_option')
                                        )
                                            <span class="mx-2.5 border-r-2 border-zinc-200"></span>

                                            <span
                                                class="cursor-pointer text-base font-semibold text-av-primary hover:underline max-sm:text-xs"
                                                role="button"
                                                tabindex="0"
                                                @click="moveToWishlistSelectedItems"
                                            >
                                                @lang('shop::app.checkout.cart.index.move-to-wishlist')
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                {!! view_render_event('bagisto.shop.checkout.cart.cart_mass_actions.after') !!}

                                {!! view_render_event('bagisto.shop.checkout.cart.item.listing.before') !!}

                                <!-- Cart Item Listing Container -->
                                <div
                                    class="grid border-b border-av-line last:border-b-0"
                                    v-for="item in cart?.items"
                                >
                                    <div class="flex justify-between gap-x-2.5 px-5 py-5 max-sm:px-4">
                                        <div class="flex gap-x-5">
                                            <div class="mt-9 select-none max-md:mt-7">
                                                <input
                                                    type="checkbox"
                                                    :id="'item_' + item.id"
                                                    class="peer hidden"
                                                    v-model="item.selected"
                                                    @change="updateAllSelected"
                                                >

                                                <label
                                                    class="icon-uncheck peer-checked:icon-check-box cursor-pointer text-2xl text-av-primary peer-checked:text-av-primary"
                                                    :for="'item_' + item.id"
                                                    tabindex="0"
                                                    aria-label="@lang('shop::app.checkout.cart.index.select-cart-item')"
                                                    aria-labelledby="select-item-label"
                                                ></label>
                                            </div>

                                            {!! view_render_event('bagisto.shop.checkout.cart.item_image.before') !!}

                                            <!-- Cart Item Image -->
                                            <a :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key)">
                                                <x-shop::media.images.lazy
                                                    class="h-24 max-w-24 rounded-xl border border-av-line max-md:h-20 max-md:max-w-20"
                                                    ::src="item.base_image.small_image_url"
                                                    ::alt="item.base_image.alt"
                                                    width="110"
                                                    height="110"
                                                    ::key="item.id"
                                                    ::index="item.id"
                                                />
                                            </a>

                                            {!! view_render_event('bagisto.shop.checkout.cart.item_image.after') !!}

                                            <!-- Cart Item Options Container -->
                                            <div class="grid place-content-start gap-y-2.5 max-md:gap-y-0">
                                                {!! view_render_event('bagisto.shop.checkout.cart.item_name.before') !!}

                                                <a :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key)">
                                                    <p class="text-base font-bold text-av-ink wrap-anywhere hover:text-av-primary max-sm:text-sm">
                                                        @{{ item.name }}
                                                    </p>
                                                </a>

                                                {!! view_render_event('bagisto.shop.checkout.cart.item_name.after') !!}

                                                {!! view_render_event('bagisto.shop.checkout.cart.item_details.before') !!}

                                                <!-- Cart Item Options Container -->
                                                <div
                                                    class="grid select-none gap-x-2.5 gap-y-1.5"
                                                    v-if="item.options.length"
                                                >
                                                    <!-- Details Toggler -->
                                                    <div class="">
                                                        <p
                                                            class="flex cursor-pointer items-center gap-x-4 text-base max-md:gap-x-1.5 max-sm:text-xs"
                                                            @click="item.option_show = ! item.option_show"
                                                        >
                                                            @lang('shop::app.checkout.cart.index.see-details')

                                                            <span
                                                                class="text-2xl max-md:text-lg"
                                                                :class="{'icon-arrow-up': item.option_show, 'icon-arrow-down': ! item.option_show}"
                                                            ></span>
                                                        </p>
                                                    </div>

                                                    <!-- Option Details -->
                                                    <div
                                                        class="grid gap-2"
                                                        v-show="item.option_show"
                                                    >
                                                        <template v-for="attribute in item.options">
                                                            <div class="max-md:grid max-md:gap-0.5">
                                                                <p class="text-sm font-medium text-zinc-500 max-md:font-normal max-sm:text-xs">
                                                                    @{{ attribute.attribute_name + ':' }}
                                                                </p>

                                                                <p class="text-sm max-sm:text-xs">
                                                                    <template v-if="attribute?.attribute_type === 'file'">
                                                                        <a
                                                                            :href="attribute.file_url"
                                                                            class="font-semibold text-av-primary hover:underline"
                                                                            target="_blank"
                                                                            :download="attribute.file_name"
                                                                        >
                                                                            @{{ attribute.file_name }}
                                                                        </a>
                                                                    </template>

                                                                    <template v-else>
                                                                        @{{ attribute.option_label }}
                                                                    </template>
                                                                </p>
                                                            </div>
                                                        </template>
                                                    </div>
                                                </div>

                                                {!! view_render_event('bagisto.shop.checkout.cart.item_details.after') !!}

                                                {!! view_render_event('bagisto.shop.checkout.cart.formatted_total.before') !!}

                                                <div class="md:hidden">
                                                    <p class="text-lg font-semibold max-md:text-sm">
                                                        <template v-if="displayTax.prices == 'including_tax'">
                                                                @{{ item.formatted_total_incl_tax }}
                                                        </template>

                                                        <template v-else-if="displayTax.prices == 'both'">

                                                            @{{ item.formatted_total_incl_tax }}
                                                            <span class="text-xs font-normal">
                                                                @lang('shopTheme::app.checkout.cart.index.excl-tax')
                                                                <span class="font-medium">@{{ item.formatted_total }}</span>
                                                            </span>

                                                        </template>

                                                        <template v-else>
                                                                @{{ item.formatted_total }}
                                                        </template>
                                                    </p>

                                                    <span
                                                        class="cursor-pointer text-base font-semibold text-av-primary hover:underline max-md:hidden"
                                                        role="button"
                                                        tabindex="0"
                                                        @click="removeItem(item.id)"
                                                    >
                                                        @lang('shop::app.checkout.cart.index.remove')
                                                    </span>
                                                </div>

                                                {!! view_render_event('bagisto.shop.checkout.cart.formatted_total.after') !!}

                                                {!! view_render_event('bagisto.shop.checkout.cart.quantity_changer.before') !!}

                                                <div class="flex items-center gap-2.5 max-md:mt-2.5">
                                                    <x-shop::quantity-changer
                                                        v-if="item.can_change_qty"
                                                        ::key="'qty-' + item.id + '-' + refreshKey"
                                                        class="flex max-w-max items-center gap-x-2.5 rounded-full border border-av-line! bg-white px-3.5 py-1.5 max-md:gap-x-1.5 max-md:px-1 max-md:py-0.5"
                                                        name="quantity"
                                                        ::value="item?.quantity"
                                                        :removable="true"
                                                        @change="setItemQuantity(item.id, $event)"
                                                        @remove="removeItem(item.id)"
                                                    />

                                                    <!-- For Mobile view Remove Button -->
                                                    <span
                                                        class="hidden cursor-pointer text-sm font-semibold text-av-primary hover:underline max-md:block"
                                                        role="button"
                                                        tabindex="0"
                                                        @click="removeItem(item.id)"
                                                    >
                                                        @lang('shop::app.checkout.cart.index.remove')
                                                    </span>
                                                </div>

                                                {!! view_render_event('bagisto.shop.checkout.cart.quantity_changer.after') !!}
                                            </div>
                                        </div>

                                        <div class="shrink-0 text-right text-av-ink max-md:hidden">
                                            {!! view_render_event('bagisto.shop.checkout.cart.total.before') !!}

                                            <template v-if="displayTax.prices == 'including_tax'">
                                                <p class="text-lg font-semibold">
                                                    @{{ item.formatted_total_incl_tax }}
                                                </p>
                                            </template>

                                            <template v-else-if="displayTax.prices == 'both'">
                                                <p class="flex flex-col text-lg font-semibold">
                                                    @{{ item.formatted_total_incl_tax }}

                                                    <span class="text-xs font-normal">
                                                        @lang('shop::app.checkout.cart.index.excl-tax')

                                                        <span class="font-medium">@{{ item.formatted_total }}</span>
                                                    </span>
                                                </p>
                                            </template>

                                            <template v-else>
                                                <p class="text-lg font-semibold">
                                                    @{{ item.formatted_total }}
                                                </p>
                                            </template>

                                            {!! view_render_event('bagisto.shop.checkout.cart.total.after') !!}

                                            {!! view_render_event('bagisto.shop.checkout.cart.remove_button.before') !!}

                                            <!-- Cart Item Remove Button -->
                                            <span
                                                class="cursor-pointer text-base font-semibold text-av-primary hover:underline"
                                                role="button"
                                                tabindex="0"
                                                @click="removeItem(item.id)"
                                            >
                                                @lang('shop::app.checkout.cart.index.remove')
                                            </span>

                                            {!! view_render_event('bagisto.shop.checkout.cart.remove_button.after') !!}
                                        </div>
                                    </div>
                                </div>

                            </div>

                            {!! view_render_event('bagisto.shop.checkout.cart.item.listing.after') !!}

                            {!! view_render_event('bagisto.shop.checkout.cart.controls.before') !!}

                            <!-- Cart Item Actions -->
                            <div class="flex flex-wrap justify-between gap-3">
                                {!! view_render_event('bagisto.shop.checkout.cart.continue_shopping.before') !!}

                                <a
                                    class="secondary-button h-11 rounded-[10px] px-5 py-0 text-[15px]"
                                    href="{{ route('shop.home.index') }}"
                                >
                                    @lang('shop::app.checkout.cart.index.continue-shopping')
                                </a>

                                {!! view_render_event('bagisto.shop.checkout.cart.continue_shopping.after') !!}

                                {!! view_render_event('bagisto.shop.checkout.cart.update_cart.before') !!}

                                <x-shop::button
                                    class="secondary-button h-11 rounded-[10px] px-5 py-0 text-[15px]"
                                    :title="trans('shop::app.checkout.cart.index.update-cart')"
                                    ::loading="isStoring"
                                    ::disabled="isStoring"
                                    @click="update()"
                                />

                                {!! view_render_event('bagisto.shop.checkout.cart.update_cart.after') !!}
                            </div>

                            {!! view_render_event('bagisto.shop.checkout.cart.controls.after') !!}
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.cart.summary.before') !!}

                        <!-- Cart Summary Blade File -->
                        @include('shop::checkout.cart.summary')

                        {!! view_render_event('bagisto.shop.checkout.cart.summary.after') !!}
                    </div>

                    <!-- Empty Cart Section -->
                    <div
                        class="rounded-2xl border border-dashed border-av-line bg-white px-6 py-16 text-center"
                        v-else
                    >
                        <span class="icon-cart mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-av-primary-soft text-3xl text-av-primary"></span>

                        <p
                            class="mt-4 text-xl font-extrabold text-av-ink"
                            role="heading"
                            aria-level="2"
                        >
                            @lang('aquavault::app.checkout.cart.empty-title')
                        </p>

                        <p class="mt-1 text-[15px] text-av-muted">
                            @lang('aquavault::app.checkout.cart.empty-text')
                        </p>

                        <a
                            href="{{ route('shop.search.index') }}"
                            class="primary-button mx-auto mt-6 h-12 px-8 py-0 text-base font-bold"
                        >
                            @lang('aquavault::app.checkout.cart.start-shopping')
                        </a>
                    </div>
                </template>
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

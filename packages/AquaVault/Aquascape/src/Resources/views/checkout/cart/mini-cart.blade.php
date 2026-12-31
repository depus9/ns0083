<!-- Mini Cart Vue Component -->
<v-mini-cart>
    <a
        href="{{ route('shop.checkout.cart.index') }}"
        class="icon-cart flex text-[26px] text-av-brand"
        aria-label="@lang('aquascape::app.nav.cart')"
    ></a>
</v-mini-cart>

@pushOnce('scripts')
    <script
        type="text/x-template"
        id="v-mini-cart-template"
    >
        {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.before') !!}

        @if (core()->getConfigData('sales.checkout.mini_cart.display_mini_cart'))
            <x-shop::drawer
                ref="drawer"
                width="460px"
            >
                <!-- Cart Button -->
                <x-slot:toggle>
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.toggle.before') !!}

                    <button
                        type="button"
                        class="relative flex h-11 w-11 cursor-pointer items-center justify-center text-av-brand"
                        :aria-label="openTemplate.replace(':count', cart?.items_qty ?? 0)"
                        @click="getCart"
                    >
                        <span
                            class="icon-cart text-[26px]"
                            role="presentation"
                        ></span>

                        @php
                            $countField = core()->getConfigData('sales.checkout.mini_cart.summary') == 'display_item_quantity' ? 'items_qty' : 'items_count';
                        @endphp

                        <span
                            class="absolute right-0 top-0 flex h-5 min-w-5 items-center justify-center rounded-full bg-av-accent px-1 text-xs font-bold leading-none text-white"
                            v-if="cart?.{{ $countField }}"
                        >
                            @{{ cart.{!! $countField !!} }}
                        </span>
                    </button>

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.toggle.after') !!}
                </x-slot>

                <!-- Drawer Header -->
                <x-slot:header class="border-b-0! px-7! pb-3! pt-6! max-md:px-5!">
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.header.before') !!}

                    <h2 class="font-dmserif text-[34px] leading-tight text-av-brand">@lang('aquascape::app.cart.title')</h2>

                    @if (filled(core()->getConfigData('sales.checkout.mini_cart.offer_info')))
                        <p class="text-base text-av-muted">{{ core()->getConfigData('sales.checkout.mini_cart.offer_info') }}</p>
                    @endif

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.header.after') !!}
                </x-slot>

                <!-- Drawer Content -->
                <x-slot:content class="px-7! max-md:px-5!">
                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.before') !!}

                    <!-- Free Delivery -->
                    <div
                        class="mb-5"
                        role="status"
                        v-if="freeDeliveryFrom && cart?.items?.length"
                    >
                        <p class="text-[15px] font-bold text-av-brand">
                            <span v-if="freeDeliveryRemaining > 0">@{{ freeDeliveryAwayText }}</span>

                            <span v-else>@lang('aquavault::app.checkout.cart.free-delivery.unlocked')</span>
                        </p>

                        <div
                            class="relative mt-3 h-1.5 rounded-full bg-av-surface-3"
                            aria-hidden="true"
                        >
                            <div
                                class="h-full rounded-full bg-av-primary transition-[width] duration-700"
                                :style="{ width: freeDeliveryProgress + '%' }"
                            ></div>

                            <img
                                class="absolute -top-1.5 h-4 w-8 -translate-x-1/2 object-contain transition-[left] duration-700"
                                :style="{ left: `clamp(16px, ${freeDeliveryProgress}%, calc(100% - 16px))` }"
                                src="{{ bagisto_asset('images/fish.webp') }}"
                                alt=""
                            >
                        </div>
                    </div>

                    <!-- Items -->
                    <ul
                        class="divide-y divide-av-line"
                        v-if="cart?.items?.length"
                    >
                        <li
                            class="grid grid-cols-[92px_minmax(0,1fr)] gap-4 py-4"
                            v-for="item in cart.items"
                            :key="item.id"
                        >
                            {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.image.before') !!}

                            <a
                                class="aq-card-picture h-23 w-23 rounded-[18px]!"
                                :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key)"
                                tabindex="-1"
                                aria-hidden="true"
                            >
                                <img
                                    :src="item.base_image.small_image_url"
                                    alt=""
                                    width="92"
                                    height="92"
                                >
                            </a>

                            {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.image.after') !!}

                            <div class="min-w-0">
                                <div class="flex items-start justify-between gap-3">
                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.name.before') !!}

                                    <a
                                        class="wrap-anywhere text-[17px] font-bold leading-snug text-av-brand hover:underline"
                                        :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', item.product_url_key)"
                                    >
                                        @{{ item.name }}
                                    </a>

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.name.after') !!}

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.price.before') !!}

                                    <p class="shrink-0 text-[17px] font-extrabold text-av-ink">
                                    <template v-if="displayTax.prices == 'including_tax' || displayTax.prices == 'both'">
                                        @{{ item.formatted_total_incl_tax }}
                                    </template>

                                    <template v-else>
                                        @{{ item.formatted_total }}
                                    </template>
                                    </p>

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.price.after') !!}
                                </div>

                                {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.product_details.before') !!}

                                <p
                                    class="mt-0.5 text-sm text-av-muted"
                                    v-for="attribute in item.options"
                                >
                                    @{{ attribute.attribute_name }}:

                                    <a
                                        class="underline"
                                        :href="attribute.file_url"
                                        :download="attribute.file_name"
                                        v-if="attribute.attribute_type === 'file'"
                                    >
                                        @{{ attribute.file_name }}
                                    </a>

                                    <template v-else>@{{ attribute.option_label }}</template>
                                </p>

                                {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.product_details.after') !!}

                                <div class="mt-3 flex items-center justify-between gap-3">
                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.quantity_changer.before') !!}

                                    <x-shop::quantity-changer
                                        v-if="item.can_change_qty"
                                        ::key="'qty-' + item.id + '-' + refreshKey"
                                        class="h-11 w-max gap-x-4 rounded-full border-av-line! px-4"
                                        name="quantity"
                                        ::value="item?.quantity"
                                        :removable="true"
                                        @change="updateItem($event, item)"
                                        @remove="removeItem(item.id)"
                                    />

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.quantity_changer.after') !!}

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.remove_button.before') !!}

                                    <button
                                        type="button"
                                        class="min-h-11 cursor-pointer text-[15px] font-semibold text-av-muted underline underline-offset-4 hover:text-av-danger"
                                        @click="removeItem(item.id)"
                                    >
                                        @lang('shop::app.checkout.cart.mini-cart.remove')
                                    </button>

                                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.remove_button.after') !!}
                                </div>
                            </div>
                        </li>
                    </ul>

                    <!-- Empty Cart -->
                    <div
                        class="pt-10 text-center"
                        v-else
                    >
                        <img
                            class="mx-auto h-56 w-auto"
                            src="{{ bagisto_asset('images/vessels/java-fern.webp') }}"
                            alt=""
                            width="880"
                            height="900"
                            loading="lazy"
                        >

                        <h3 class="mt-4 font-dmserif text-3xl text-av-brand">@lang('aquascape::app.cart.empty-title')</h3>

                        <p class="mx-auto mt-2 max-w-72 text-base text-av-muted">@lang('aquascape::app.cart.empty-text')</p>

                        <a
                            href="{{ route('shop.search.index') }}"
                            class="aq-button mt-6"
                        >
                            @lang('aquascape::app.nav.shop-all')
                        </a>
                    </div>

                    {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.content.after') !!}
                </x-slot>

                <!-- Drawer Footer -->
                <x-slot:footer class="pb-0!">
                    <div
                        class="border-t border-av-line px-7 pb-6 pt-5 transition-opacity max-md:px-5 max-md:pb-5"
                        :class="{ 'opacity-50': isLoading }"
                        v-if="cart?.items?.length"
                    >
                        {!! view_render_event('bagisto.shop.checkout.mini-cart.subtotal.before') !!}

                        <div class="flex items-baseline justify-between text-av-ink">
                            <p class="text-[17px] font-bold">@lang('aquascape::app.cart.subtotal')</p>

                            <p class="text-2xl font-extrabold">
                                <template v-if="displayTax.subtotal == 'including_tax' || displayTax.subtotal == 'both'">
                                    @{{ cart.formatted_sub_total_incl_tax }}
                                </template>

                                <template v-else>@{{ cart.formatted_sub_total }}</template>
                            </p>
                        </div>

                        <p
                            class="text-right text-sm text-av-muted"
                            v-if="displayTax.subtotal == 'both'"
                        >
                            @lang('shop::app.checkout.cart.mini-cart.excl-tax') @{{ cart.formatted_sub_total }}
                        </p>

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.subtotal.after') !!}

                        <p class="mt-1 text-[15px] text-av-muted">@lang('aquascape::app.cart.delivery-note')</p>

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.action.before') !!}

                        <div class="mt-4 grid gap-3 text-center">
                            {!! view_render_event('bagisto.shop.checkout.mini-cart.continue_to_checkout.before') !!}

                            <a
                                href="{{ route('shop.checkout.onepage.index') }}"
                                class="aq-button"
                            >
                                @lang('aquascape::app.cart.checkout')
                            </a>

                            {!! view_render_event('bagisto.shop.checkout.mini-cart.continue_to_checkout.after') !!}

                            <a
                                href="{{ route('shop.checkout.cart.index') }}"
                                class="aq-link py-1"
                            >
                                @lang('aquascape::app.cart.view')
                            </a>
                        </div>

                        {!! view_render_event('bagisto.shop.checkout.mini-cart.action.after') !!}
                    </div>
                </x-slot>
            </x-shop::drawer>
        @else
            <a
                href="{{ route('shop.checkout.cart.index') }}"
                class="relative flex h-11 w-11 items-center justify-center text-av-brand"
                :aria-label="openTemplate.replace(':count', cart?.items_qty ?? 0)"
            >
                <span
                    class="icon-cart text-[26px]"
                    aria-hidden="true"
                ></span>

                <span
                    class="absolute right-0 top-0 flex h-5 min-w-5 items-center justify-center rounded-full bg-av-accent px-1 text-xs font-bold leading-none text-white"
                    v-if="cart?.items_qty"
                >
                    @{{ cart.items_qty }}
                </span>
            </a>
        @endif

        <!-- Just Added -->
        <teleport to="body">
            <div
                class="aq-added"
                :class="{ 'is-visible': addedItem }"
                role="status"
            >
                <template v-if="addedItem">
                    <img
                        class="h-16 w-16 shrink-0 rounded-2xl bg-av-surface-3 object-cover"
                        :src="addedItem.base_image.small_image_url"
                        alt=""
                        width="64"
                        height="64"
                    >

                    <p class="min-w-0 flex-1 text-[15px] font-bold leading-snug text-av-brand">@{{ addedTemplate.replace(':name', addedItem.name) }}</p>

                    <a
                        href="{{ route('shop.checkout.onepage.index') }}"
                        class="flex min-h-11 shrink-0 items-center rounded-full bg-av-accent px-5 text-[15px] font-bold text-white hover:bg-av-danger"
                    >
                        @lang('aquascape::app.cart.checkout')
                    </a>

                    <button
                        type="button"
                        class="icon-cancel flex h-11 w-8 shrink-0 cursor-pointer items-center justify-center text-xl text-av-muted"
                        aria-label="@lang('aquascape::app.cart.close')"
                        @click="addedItem = null"
                    ></button>
                </template>
            </div>
        </teleport>

        {!! view_render_event('bagisto.shop.checkout.mini-cart.drawer.after') !!}
    </script>

    @php
        $hasCartItems = (bool) \Webkul\Checkout\Facades\Cart::getCart()?->items->isNotEmpty();

        $freeDeliveryThreshold = \AquaVault\Theme\Carriers\FreeAboveThreshold::threshold();

        $freeDeliveryFrom = $freeDeliveryThreshold && core()->getConfigData('sales.carriers.free.active')
            ? core()->convertPrice($freeDeliveryThreshold)
            : null;

        $willResponseBeCached = \Webkul\FPC\FullPageCache::willCache();
    @endphp

    <script type="module">
        app.component("v-mini-cart", {
            template: '#v-mini-cart-template',

            data() {
                @if ($willResponseBeCached)
                    let miniCart = '<bagisto-response-cache-mini-cart>';
                @else
                    let miniCart = {!! $hasCartItems ? 'null' : json_encode(['items_qty' => 0, 'items' => []]) !!};
                @endif

                return  {
                    refreshKey: 0,

                    cart: miniCart,

                    isLoading:false,

                    freeDeliveryFrom: @json($freeDeliveryFrom),

                    freeDeliveryAwayTemplate: @json(trans('aquavault::app.checkout.cart.free-delivery.away')),

                    opensOnAdd: @json(! request()->routeIs('shop.checkout.*')),

                    addedItem: null,

                    addedTimer: null,

                    addedTemplate: @json(trans('aquascape::app.cart.added')),

                    openTemplate: @json(trans('aquascape::app.cart.open')),

                    displayTax: {
                        prices: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_prices') }}",
                        subtotal: "{{ core()->getConfigData('sales.taxes.shopping_cart.display_subtotal') }}",
                    },
                };
            },

            computed: {
                /**
                 * How much more the cart needs before free delivery is offered.
                 */
                freeDeliveryRemaining() {
                    return Math.max(0, this.freeDeliveryFrom - Number(this.cart?.sub_total ?? 0));
                },

                /**
                 * How far the cart is towards free delivery, as a percentage.
                 */
                freeDeliveryProgress() {
                    return Math.min(100, Math.round(Number(this.cart?.sub_total ?? 0) / this.freeDeliveryFrom * 100));
                },

                /**
                 * The "you're A$X away" line, with the remaining amount in the shopper's currency.
                 */
                freeDeliveryAwayText() {
                    return this.freeDeliveryAwayTemplate.replace(':amount', this.$shop.formatPrice(this.freeDeliveryRemaining));
                },
            },

            watch: {
                cart() {
                    this.shareCart();
                },
            },

            mounted() {
                if (typeof this.cart === 'string') {
                    this.cart = null;
                }

                if (! this.cart) {
                    this.getCart();
                }

                this.$emitter.on('update-mini-cart', (cart) => {
                    this.announceAdded(this.cart, cart);

                    this.cart = cart;
                });

                this.$emitter.on('aquavault:cart-request', this.shareCart);

                this.shareCart();
            },

            methods: {
                /**
                 * Show what has just gone into the cart, for long enough to act on it.
                 */
                announceAdded(before, after) {
                    if (! this.opensOnAdd) {
                        return;
                    }

                    const previous = Object.fromEntries((before?.items ?? []).map((item) => [item.id, item.quantity]));

                    this.addedItem = (after?.items ?? []).find((item) => item.quantity > (previous[item.id] ?? 0)) ?? null;

                    clearTimeout(this.addedTimer);

                    this.addedTimer = setTimeout(() => this.addedItem = null, 7000);
                },

                /**
                 * Tell the compact header the cart's item count and total, once the cart is known.
                 */
                shareCart() {
                    if (! this.cart) {
                        return;
                    }

                    this.$emitter.emit('aquavault:cart', {
                        qty: this.cart.items_qty ?? 0,
                        total: this.cart.formatted_sub_total ?? '',
                    });
                },

                /**
                 * Fetch the current cart into the drawer.
                 */
                getCart() {
                    this.$axios.get('{{ route('shop.api.checkout.cart.index') }}')
                        .then(response => {
                            this.cart = response.data.data;
                        })
                        .catch(error => {});
                },

                /**
                 * Change an item's quantity, warning when the cart refuses it.
                 */
                updateItem(quantity, item) {
                    this.isLoading = true;

                    let qty = {};

                    qty[item.id] = quantity;

                    this.$axios.put('{{ route('shop.api.checkout.cart.update') }}', { qty })
                        .then(response => {
                            this.isLoading = false;

                            const payload = response.data.data;

                            if (payload && payload.items !== undefined) {
                                this.cart = payload;
                            } else {
                                this.$emitter.emit('add-flash', {
                                    type: 'warning',
                                    message: payload?.message || response.data.message,
                                });
                            }

                            this.refreshKey++;
                        })
                        .catch(error => {
                            this.isLoading = false;

                            this.$emitter.emit('add-flash', {
                                type: 'error',
                                message: error.response?.data?.message || error.message,
                            });

                            this.refreshKey++;
                        });
                },

                /**
                 * Remove an item from the cart once the customer confirms.
                 */
                removeItem(itemId) {
                    this.$emitter.emit('open-confirm-modal', {
                        agree: () => {
                            this.isLoading = true;

                            this.$axios.post('{{ route('shop.api.checkout.cart.destroy') }}', {
                                '_method': 'DELETE',
                                'cart_item_id': itemId,
                            })
                            .then(response => {
                                this.cart = response.data.data;

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                this.isLoading = false;
                            })
                            .catch(error => {
                                this.$emitter.emit('add-flash', { type: 'error', message: error.response?.data?.message || error.message });

                                this.isLoading = false;
                            });
                        }
                    });
                },
            },
        });
    </script>
@endpushOnce

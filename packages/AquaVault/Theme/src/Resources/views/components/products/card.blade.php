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
        <!-- Grid Card -->
        <div
            class="group flex w-full flex-col overflow-hidden rounded-2xl border border-av-line bg-white transition-shadow duration-300 hover:shadow-[0_12px_30px_-12px_rgba(20,18,58,.25)]"
            v-if="mode != 'list'"
        >
            <div class="relative overflow-hidden bg-av-surface-3">
                {!! view_render_event('bagisto.shop.components.products.card.image.before') !!}

                <!-- Product Image -->
                <a
                    :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', product.url_key)"
                    :aria-label="product.name"
                >
                    <x-shop::media.images.lazy
                        class="after:content-[' '] relative bg-av-surface-3 transition-all duration-300 after:block after:pb-[100%] group-hover:scale-105"
                        ::src="product.base_image.medium_image_url"
                        ::srcset="`
                            ${product.base_image.small_image_url} 150w,
                            ${product.base_image.medium_image_url} 300w,
                        `"
                        sizes="(max-width: 768px) 150px, (max-width: 1200px) 300px, 600px"
                        ::key="product.id"
                        ::index="product.id"
                        width="291"
                        height="291"
                        ::alt="product.base_image.alt"
                    />
                </a>

                {!! view_render_event('bagisto.shop.components.products.card.image.after') !!}

                <!-- Product Badges -->
                <div class="absolute top-3 flex flex-col items-start gap-1.5 ltr:left-3 rtl:right-3">
                    <span
                        class="rounded-full bg-av-danger px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-white"
                        v-if="product.on_sale"
                    >
                        @lang('aquavault::app.products.card.on-special')
                    </span>

                    <span
                        class="rounded-full bg-av-primary px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-white"
                        v-if="product.is_new"
                    >
                        @lang('shop::app.components.products.card.new')
                    </span>

                    <span
                        class="rounded-full bg-av-ink/80 px-2.5 py-1 text-[11px] font-bold uppercase tracking-wide text-white"
                        v-if="! product.is_saleable"
                    >
                        @lang('aquavault::app.products.card.out-of-stock')
                    </span>
                </div>

                <!-- Product Quick Actions -->
                <div class="absolute top-3 flex flex-col gap-2 ltr:right-3 rtl:left-3">
                    {!! view_render_event('bagisto.shop.components.products.card.wishlist_option.before') !!}

                    @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                        <span
                            class="flex h-9 w-9 cursor-pointer items-center justify-center rounded-full bg-white text-xl shadow-sm transition hover:text-av-danger"
                            role="button"
                            aria-label="@lang('shop::app.components.products.card.add-to-wishlist')"
                            tabindex="0"
                            :class="product.is_wishlist ? 'icon-heart-fill text-av-danger' : 'icon-heart'"
                            @click="addToWishlist()"
                        >
                        </span>
                    @endif

                    {!! view_render_event('bagisto.shop.components.products.card.wishlist_option.after') !!}

                    {!! view_render_event('bagisto.shop.components.products.card.compare_option.before') !!}

                    @if (core()->getConfigData('catalog.products.settings.compare_option'))
                        <span
                            class="icon-compare flex h-9 w-9 cursor-pointer items-center justify-center rounded-full bg-white text-xl opacity-0 shadow-sm transition group-hover:opacity-100 hover:text-av-primary max-lg:opacity-100"
                            role="button"
                            aria-label="@lang('shop::app.components.products.card.add-to-compare')"
                            tabindex="0"
                            @click="addToCompare(product.id)"
                        >
                        </span>
                    @endif

                    {!! view_render_event('bagisto.shop.components.products.card.compare_option.after') !!}
                </div>
            </div>

            <!-- Product Information Section -->
            <div class="av-glow flex flex-1 flex-col p-4 max-sm:p-3">
                <p
                    class="mb-1 truncate text-[11px] font-bold uppercase tracking-[.08em] text-av-primary"
                    v-if="product.facts?.category"
                >
                    <span class="av-grad-text">@{{ product.facts.category }}</span>
                </p>

                {!! view_render_event('bagisto.shop.components.products.card.name.before') !!}

                <a
                    :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', product.url_key)"
                    class="line-clamp-2 wrap-anywhere text-[15px] font-bold leading-5 text-av-ink hover:text-av-primary max-sm:text-sm"
                >
                    @{{ product.name }}
                </a>

                {!! view_render_event('bagisto.shop.components.products.card.name.after') !!}

                <!-- Care Chips -->
                <ul
                    class="mt-2 flex flex-wrap gap-1.5"
                    aria-label="@lang('aquavault::app.products.card.care')"
                    v-if="product.facts?.chips?.length"
                >
                    <li
                        class="av-badge"
                        v-for="chip in product.facts.chips"
                    >
                        @{{ chip }}
                    </li>
                </ul>

                <!-- Product Ratings -->
                {!! view_render_event('bagisto.shop.components.products.card.average_ratings.before') !!}

                <div class="mt-2">
                    @if (core()->getConfigData('catalog.products.review.summary') == 'star_counts')
                        <x-shop::products.ratings
                            class="w-max border-0! p-0! text-xs"
                            ::average="product.ratings.average"
                            ::total="product.ratings.total"
                            ::rating="false"
                            v-if="product.ratings.total"
                        />
                    @else
                        <x-shop::products.ratings
                            class="w-max border-0! p-0! text-xs"
                            ::average="product.ratings.average"
                            ::total="product.reviews.total"
                            ::rating="false"
                            v-if="product.reviews.total"
                        />
                    @endif
                </div>

                {!! view_render_event('bagisto.shop.components.products.card.average_ratings.after') !!}

                <div class="mt-auto flex items-end justify-between gap-3 pt-3">
                    <div class="min-w-0">
                        <!-- Pricing -->
                        {!! view_render_event('bagisto.shop.components.products.card.price.before') !!}

                        <div
                            class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-lg font-extrabold text-av-ink max-sm:text-base"
                            v-html="product.price_html"
                        >
                        </div>

                        {!! view_render_event('bagisto.shop.components.products.card.price.after') !!}

                        <!-- Stock -->
                        <p
                            class="mt-1 flex items-center gap-1.5 text-xs font-semibold"
                            :class="product.is_saleable ? 'text-av-success' : 'text-av-danger'"
                        >
                            <span
                                class="h-2 w-2 rounded-full"
                                :class="product.is_saleable ? 'bg-av-success' : 'bg-av-danger'"
                                role="presentation"
                            ></span>

                            <template v-if="product.is_saleable">
                                @lang('aquavault::app.products.card.in-stock')
                            </template>

                            <template v-else>
                                @lang('aquavault::app.products.card.out-of-stock')
                            </template>
                        </p>
                    </div>

                    <!-- Product Actions Section -->
                    @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                        {!! view_render_event('bagisto.shop.components.products.card.add_to_cart.before') !!}

                        <div class="av-card-add-wrap">
                            <button
                                type="button"
                                class="av-card-add"
                                :class="{ 'animate-pulse': isAddingToCart }"
                                :aria-label="'@lang('aquavault::app.products.card.add-to-cart-named')'.replace(':name', product.name)"
                                :disabled="! product.is_saleable || isAddingToCart"
                                @click="addToCart()"
                            >
                                <span
                                    class="icon-plus text-2xl"
                                    role="presentation"
                                ></span>
                            </button>

                            <span
                                class="av-card-add-tip"
                                aria-hidden="true"
                                v-text="product.is_saleable ? '@lang('aquavault::app.products.card.add-to-cart')' : '@lang('aquavault::app.products.card.out-of-stock')'"
                            ></span>
                        </div>

                        {!! view_render_event('bagisto.shop.components.products.card.add_to_cart.after') !!}
                    @endif
                </div>
            </div>
        </div>

        <!-- List Card -->
        <div
            class="relative flex max-w-max grid-cols-2 gap-4 overflow-hidden rounded-sm max-sm:flex-wrap"
            v-else
        >
            <div class="group relative max-h-64.5 max-w-62.5 overflow-hidden">

                {!! view_render_event('bagisto.shop.components.products.card.image.before') !!}

                <a :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', product.url_key)">
                    <x-shop::media.images.lazy
                        class="after:content-[' '] relative min-w-62.5 bg-zinc-100 transition-all duration-300 after:block after:pb-[calc(100%+9px)] group-hover:scale-105"
                        ::src="product.base_image.medium_image_url"
                        ::key="product.id"
                        ::index="product.id"
                        width="291"
                        height="300"
                        ::alt="product.base_image.alt"
                    />
                </a>

                {!! view_render_event('bagisto.shop.components.products.card.image.after') !!}

                <div class="action-items bg-black">
                    <p
                        class="absolute top-5 inline-block rounded-full bg-red-500 px-2.5 text-sm text-white ltr:left-5 max-sm:ltr:left-2 rtl:right-5"
                        v-if="product.on_sale"
                    >
                        @lang('shop::app.components.products.card.sale')
                    </p>

                    <p
                        class="absolute top-5 inline-block rounded-full bg-navyBlue px-2.5 text-sm text-white ltr:left-5 max-sm:ltr:left-2 rtl:right-5"
                        v-else-if="product.is_new"
                    >
                        @lang('shop::app.components.products.card.new')
                    </p>

                    <div class="opacity-0 transition-all duration-300 group-hover:bottom-0 group-hover:opacity-100 max-sm:opacity-100">

                        {!! view_render_event('bagisto.shop.components.products.card.wishlist_option.before') !!}

                        @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                            <span
                                class="absolute top-5 flex h-7.5 w-7.5 cursor-pointer items-center justify-center rounded-md bg-white text-2xl ltr:right-5 rtl:left-5"
                                role="button"
                                aria-label="@lang('shop::app.components.products.card.add-to-wishlist')"
                                tabindex="0"
                                :class="product.is_wishlist ? 'icon-heart-fill text-red-600' : 'icon-heart'"
                                @click="addToWishlist()"
                            >
                            </span>
                        @endif

                        {!! view_render_event('bagisto.shop.components.products.card.wishlist_option.after') !!}

                        {!! view_render_event('bagisto.shop.components.products.card.compare_option.before') !!}

                        @if (core()->getConfigData('catalog.products.settings.compare_option'))
                            <span
                                class="icon-compare absolute top-16 flex h-7.5 w-7.5 cursor-pointer items-center justify-center rounded-md bg-white text-2xl ltr:right-5 rtl:left-5"
                                role="button"
                                aria-label="@lang('shop::app.components.products.card.add-to-compare')"
                                tabindex="0"
                                @click="addToCompare(product.id)"
                            >
                            </span>
                        @endif

                        {!! view_render_event('bagisto.shop.components.products.card.compare_option.after') !!}
                    </div>
                </div>
            </div>

            <div class="grid content-start gap-4">

                {!! view_render_event('bagisto.shop.components.products.card.name.before') !!}

                <p class="text-base wrap-anywhere">
                    @{{ product.name }}
                </p>

                {!! view_render_event('bagisto.shop.components.products.card.name.after') !!}

                {!! view_render_event('bagisto.shop.components.products.card.price.before') !!}

                <div
                    class="flex flex-wrap items-center gap-x-2.5 gap-y-0.5 text-lg font-semibold"
                    v-html="product.price_html"
                >
                </div>

                {!! view_render_event('bagisto.shop.components.products.card.price.after') !!}

                {!! view_render_event('bagisto.shop.components.products.card.average_ratings.before') !!}

                <p class="text-sm text-zinc-500">
                    <template v-if="! product.ratings.total">
                        <p class="text-sm text-zinc-500">
                            @lang('shop::app.components.products.card.review-description')
                        </p>
                    </template>

                    <template v-else>
                        @if (core()->getConfigData('catalog.products.review.summary') == 'star_counts')
                            <x-shop::products.ratings
                                ::average="product.ratings.average"
                                ::total="product.ratings.total"
                                ::rating="false"
                            />
                        @else
                            <x-shop::products.ratings
                                ::average="product.ratings.average"
                                ::total="product.reviews.total"
                                ::rating="false"
                            />
                        @endif
                    </template>
                </p>

                {!! view_render_event('bagisto.shop.components.products.card.average_ratings.after') !!}

                @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))

                    {!! view_render_event('bagisto.shop.components.products.card.add_to_cart.before') !!}

                    <x-shop::button
                        class="primary-button av-action-button whitespace-nowrap px-8 py-2.5"
                        :title="trans('shop::app.components.products.card.add-to-cart')"
                        ::loading="isAddingToCart"
                        ::disabled="! product.is_saleable || isAddingToCart"
                        @click="addToCart()"
                    />

                    {!! view_render_event('bagisto.shop.components.products.card.add_to_cart.after') !!}

                @endif
            </div>
        </div>
    </script>

    <script type="module">
        app.component('v-product-card', {
            template: '#v-product-card-template',

            props: ['mode', 'product'],

            data() {
                return {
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

                    this.$axios.post('{{ route("shop.api.checkout.cart.store") }}', {
                            'quantity': 1,
                            'product_id': this.product.id,
                        })
                        .then(response => {
                            if (response.data.message) {
                                this.$emitter.emit('update-mini-cart', response.data.data );

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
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

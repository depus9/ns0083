<x-shop::layouts.account>
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.customers.account.wishlist.page-title')
    </x-slot>

    <!-- Breadcrumbs -->
    @if ((core()->getConfigData('general.general.breadcrumbs.shop')))
        @section('breadcrumbs')
            <x-shop::breadcrumbs name="wishlist" />
        @endSection
    @endif

    <div class="max-md:hidden">
        <x-shop::layouts.account.navigation />
    </div>

    <div class="mx-4 flex-auto">
        <!-- Wishlist Vue Component -->
        <v-wishlist-products>
            <!-- Wishlist Shimmer Effect -->
            <x-shop::shimmer.customers.account.wishlist :count="4" />
        </v-wishlist-products>
    </div>

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-wishlist-products-template"
        >
            <div>
                <!-- Wishlist Shimmer Effect -->
                <template v-if="isLoading">
                    <x-shop::shimmer.customers.account.wishlist :count="4" />
                </template>

                {!! view_render_event('bagisto.shop.customers.account.wishlist.list.before') !!}

                <!-- Wishlist Information -->
                <template v-else>
                    <div class="flex items-center justify-between">
                        <div class="flex items-center">
                            <!-- Back Button -->
                            <a
                                class="grid md:hidden"
                                href="{{ route('shop.customers.account.index') }}"
                            >
                                <span class="icon-arrow-left rtl:icon-arrow-right text-2xl"></span>
                            </a>

                            <h2 class="text-2xl font-medium max-md:text-xl max-sm:text-base ltr:ml-2.5 md:ltr:ml-0 rtl:mr-2.5 md:rtl:mr-0">
                                @lang('shop::app.customers.account.wishlist.page-title')
                            </h2>
                        </div>

                        {!! view_render_event('bagisto.shop.customers.account.wishlist.delete_all.before') !!}

                        <button
                            type="button"
                            class="secondary-button border-zinc-200 px-5 py-3 font-normal max-md:rounded-lg max-md:py-2 max-sm:py-1.5 max-sm:text-sm focus-visible:ring-2 focus-visible:ring-navyBlue focus-visible:outline-hidden rounded-2xl"
                            @click="removeAll"
                            v-if="wishlistItems.length"
                        >
                            @lang('shop::app.customers.account.wishlist.delete-all')
                        </button>

                        {!! view_render_event('bagisto.shop.customers.account.wishlist.delete_all.after') !!}
                    </div>

                    <!-- Wishlist Items -->
                    <template v-if="wishlistItems.length">
                        <div class="mt-8 grid grid-cols-4 gap-x-6 gap-y-10 max-xl:grid-cols-3 max-md:mt-5 max-md:grid-cols-2 max-md:gap-x-3.5 max-md:gap-y-7">
                            <v-wishlist-products-item
                                v-for="(wishlist, index) in wishlistItems"
                                :wishlist="wishlist"
                                :key="wishlist.id"
                                @wishlist-items="(items) => wishlistItems = items"
                            >
                                </v-wishlist-products-item>
                        </div>
                    </template>

                    <!-- Empty Wishlist -->
                    <template v-else>
                        <div class="m-auto grid w-full place-content-center items-center justify-items-center py-32 text-center">
                            <img
                                class="max-md:h-25 max-md:w-25"
                                src="{{ bagisto_asset('images/wishlist.png') }}"
                                alt="Empty wishlist"
                            >

                            <p
                                class="text-xl max-md:text-sm"
                                role="heading"
                            >
                                @lang('shop::app.customers.account.wishlist.empty')
                            </p>
                        </div>
                    </template>
                </template>

                {!! view_render_event('bagisto.shop.customers.account.wishlist.list.after') !!}
            </div>
        </script>

        <script
            type="text/x-template"
            id="v-wishlist-products-item-template"
        >
            <article class="flex flex-col">
                <div class="relative">
                    {!! view_render_event('bagisto.shop.customers.account.wishlist.image.before') !!}

                    <a
                        class="aq-card-picture"
                        :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', wishlist.product.url_key)"
                        tabindex="-1"
                        aria-hidden="true"
                    >
                        <img
                            :src="wishlist.product.base_image.medium_image_url"
                            alt=""
                            width="300"
                            height="300"
                        >
                    </a>

                    {!! view_render_event('bagisto.shop.customers.account.wishlist.image.after') !!}

                    {!! view_render_event('bagisto.shop.customers.account.wishlist.remove_button.before') !!}

                    <button
                        type="button"
                        class="icon-cancel absolute right-2 top-2 flex h-11 w-11 cursor-pointer items-center justify-center rounded-full bg-white text-xl text-av-brand transition-colors hover:bg-av-brand hover:text-white"
                        :aria-label="`@lang('shop::app.customers.account.wishlist.remove') ${wishlist.product.name}`"
                        @click="remove"
                    ></button>

                    {!! view_render_event('bagisto.shop.customers.account.wishlist.remove_button.after') !!}
                </div>

                <h3 class="mt-3.5 font-archivo text-[17px] font-bold leading-snug text-av-brand max-sm:text-base">
                    <a
                        class="wrap-anywhere hover:underline hover:decoration-2 hover:underline-offset-4"
                        :href="'{{ route('shop.product_or_category.index', ':slug') }}'.replace(':slug', wishlist.product.url_key)"
                    >
                        @{{ wishlist.product.name }}
                    </a>
                </h3>

                <!-- Chosen Options -->
                <p
                    class="mt-0.5 text-sm text-av-muted"
                    v-for="option in wishlist.options?.attributes"
                >
                    @{{ option.attribute_name }}:

                    <a
                        class="underline"
                        :href="option.file_url"
                        :download="option.file_name"
                        v-if="option?.attribute_type === 'file'"
                    >
                        @{{ option.file_name }}
                    </a>

                    <template v-else>@{{ option.option_label }}</template>
                </p>

                <div
                    class="mt-1 text-lg font-extrabold text-av-ink [&_*]:font-extrabold!"
                    v-html="wishlist.product.price_html"
                ></div>

                {!! view_render_event('bagisto.shop.customers.account.wishlist.perform_actions.before') !!}

                <div class="mt-auto flex flex-wrap items-center gap-2 pt-3">
                    <x-shop::quantity-changer
                        name="quantity"
                        ::value="wishlist.options.quantity ?? 1"
                        class="h-11 w-max gap-x-3 rounded-full border-av-line! px-3"
                        :removable="true"
                        @change="(qty) => wishlist.quantity = qty"
                        @remove="remove"
                    />

                    @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                        <x-shop::button
                            class="aq-button min-h-11! flex-1 whitespace-nowrap px-4! text-[15px]!"
                            :title="trans('shop::app.customers.account.wishlist.move-to-cart')"
                            ::loading="movingToCart"
                            ::disabled="movingToCart"
                            @click="moveToCart"
                        />
                    @endif
                </div>

                {!! view_render_event('bagisto.shop.customers.account.wishlist.perform_actions.after') !!}
            </article>
        </script>

        <script type="module">
            app.component("v-wishlist-products", {
                template: '#v-wishlist-products-template',

                data() {
                    return {
                        isLoading: true,

                        wishlistItems: [],
                    };
                },

                mounted() {
                    this.get();
                },

                methods: {
                    /**
                     * Load the saved products.
                     */
                    get() {
                        this.$axios.get("{{ route('shop.api.customers.account.wishlist.index') }}")
                            .then(response => {
                                this.isLoading = false;

                                this.wishlistItems = response.data.data;
                            })
                            .catch(error => {});
                    },

                    /**
                     * Empty the wishlist once the customer confirms.
                     */
                    removeAll() {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                this.$axios.post("{{ route('shop.api.customers.account.wishlist.destroy_all') }}", {
                                        '_method': 'DELETE',
                                    })
                                    .then(response => {
                                        this.wishlistItems = [];

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                                    })
                                    .catch(error => {});
                            },
                        });
                    },
                },
            });

            app.component('v-wishlist-products-item', {
                template: '#v-wishlist-products-item-template',

                props: ['wishlist'],

                emits: ['wishlist-items'],

                data() {
                    return {
                        movingToCart: false,
                    };
                },

                methods: {
                    /**
                     * Take the product off the wishlist once the customer confirms.
                     */
                    remove() {
                        this.$emitter.emit('open-confirm-modal', {
                            agree: () => {
                                this.$axios
                                    .delete('{{ route('shop.api.customers.account.wishlist.destroy', ':id') }}'.replace(':id', this.wishlist.id))
                                    .then(response => {
                                        this.$emit('wishlist-items', response.data.data);

                                        this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });
                                    })
                                    .catch(error => {});
                            },
                        });
                    },

                    /**
                     * Move the product into the cart, or to its page when it needs options.
                     */
                    moveToCart() {
                        this.movingToCart = true;

                        const endpoint = `{{ route('shop.api.customers.account.wishlist.move_to_cart', ':wishlistId:') }}`.replace(':wishlistId:', this.wishlist.id);

                        this.$axios.post(endpoint, {
                                quantity: (this.wishlist.quantity ?? this.wishlist.options.quantity) ?? 1,
                                product_id: this.wishlist.product.id,
                            })
                            .then(response => {
                                if (response.data?.redirect) {
                                    this.$emitter.emit('add-flash', { type: 'warning', message: response.data.message });

                                    window.location.href = response.data.data;

                                    return;
                                }

                                this.$emit('wishlist-items', response.data.data?.wishlist);

                                this.$emitter.emit('update-mini-cart', response.data.data.cart);

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                this.movingToCart = false;
                            })
                            .catch(error => {
                                this.movingToCart = false;

                                this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.message });
                            });
                    },
                },
            });
        </script>
    @endpushOnce
</x-shop::layouts.account>

@inject ('reviewHelper', \Webkul\Product\Helpers\Review::class)
@inject ('productViewHelper', \Webkul\Product\Helpers\View::class)

@php
    $avgRatings = $reviewHelper->getAverageRating($product);

    $percentageRatings = $reviewHelper->getPercentageRating($product);

    $totalRatings = $reviewHelper->getTotalFeedback($product);

    $customAttributeValues = $productViewHelper->getAdditionalData($product);

    $attributeData = collect($customAttributeValues)->filter(fn ($item) => ! empty($item['value']));

    $typeInstance = $product->getTypeInstance();

    $isSaleable = $product->isSaleable();

    $stockQuantity = in_array($product->type, ['simple', 'virtual']) && $product->manage_stock
        ? (int) $typeInstance->totalQuantity()
        : null;

    $channelRootId = core()->getCurrentChannel()->root_category_id;

    $primaryCategory = $product->categories
        ->where('status', 1)
        ->sortByDesc(fn ($category) => $category->parent_id !== $channelRootId)
        ->first();

    $crumbs = [['title' => trans('aquavault::app.listing.home'), 'url' => route('shop.home.index')]];

    if (
        $primaryCategory
        && $primaryCategory->parent
        && $primaryCategory->parent->parent_id
    ) {
        $crumbs[] = ['title' => $primaryCategory->parent->name, 'url' => $primaryCategory->parent->url];
    }

    if ($primaryCategory) {
        $crumbs[] = ['title' => $primaryCategory->name, 'url' => $primaryCategory->url];
    }

    $crumbs[] = ['title' => $product->name, 'url' => null];

    $alsoLikeSource = $product->related_products()->exists() || ! $primaryCategory
        ? route('shop.api.products.related.index', ['id' => $product->id])
        : route('shop.api.products.index', ['category_id' => $primaryCategory->id, 'sort' => 'name-asc', 'limit' => 9]);
@endphp

<!-- SEO Meta Content -->
@push('meta')
    <meta name="description" content="{{ trim($product->meta_description) != "" ? $product->meta_description : \Illuminate\Support\Str::limit(strip_tags($product->description), 120, '') }}"/>

    <meta name="keywords" content="{{ $product->meta_keywords }}"/>

    @if (core()->getConfigData('catalog.rich_snippets.products.enable'))
        <script type="application/ld+json">
            {!! app(\Webkul\Product\Helpers\SEO::class)->getProductJsonLd($product) !!}
        </script>
    @endif

    <?php $productBaseImage = product_image()->getProductBaseImage($product); ?>

    <meta name="twitter:card" content="summary_large_image" />

    <meta name="twitter:title" content="{{ $product->name }}" />

    <meta name="twitter:description" content="{!! htmlspecialchars(trim(strip_tags($product->description))) !!}" />

    <meta name="twitter:image:alt" content="" />

    <meta name="twitter:image" content="{{ $productBaseImage['medium_image_url'] }}" />

    <meta property="og:type" content="og:product" />

    <meta property="og:title" content="{{ $product->name }}" />

    <meta property="og:image" content="{{ $productBaseImage['medium_image_url'] }}" />

    <meta property="og:description" content="{!! htmlspecialchars(trim(strip_tags($product->description))) !!}" />

    <meta property="og:url" content="{{ route('shop.product_or_category.index', $product->url_key) }}" />
@endPush

<!-- Page Layout -->
<x-shop::layouts>
    <!-- Page Title -->
    <x-slot:title>
        {{ trim($product->meta_title) != "" ? $product->meta_title : $product->name }}
    </x-slot>

    {!! view_render_event('bagisto.shop.products.view.before', ['product' => $product]) !!}

    <!-- Breadcrumb -->
    <div class="border-b border-av-line bg-white">
        <nav
            class="container py-4"
            aria-label="@lang('aquavault::app.listing.breadcrumb')"
        >
            <ol
                class="flex flex-wrap items-center gap-x-2 gap-y-1 text-sm text-av-muted"
                v-pre
            >
                @foreach ($crumbs as $crumb)
                    @if (! $loop->last)
                        <li class="flex items-center gap-x-2">
                            <a
                                href="{{ $crumb['url'] }}"
                                class="transition hover:text-av-primary"
                            >
                                {{ $crumb['title'] }}
                            </a>

                            <span
                                class="icon-arrow-right text-base rtl:icon-arrow-left"
                                role="presentation"
                            ></span>
                        </li>
                    @else
                        <li
                            class="line-clamp-1 font-medium text-av-ink"
                            aria-current="page"
                        >
                            {{ $crumb['title'] }}
                        </li>
                    @endif
                @endforeach
            </ol>
        </nav>
    </div>

    <!-- Product Information Vue Component -->
    <v-product>
        <x-shop::shimmer.products.view />
    </v-product>

    <!-- Product Associations -->
    <div class="pb-16 max-md:pb-10">
        <x-shop::products.carousel
            :title="trans('aquavault::app.products.view.you-might-also-like')"
            :src="$alsoLikeSource"
            :exclude-id="$product->id"
        />

        <x-shop::products.carousel
            :title="trans('aquavault::app.products.view.worth-a-look')"
            :src="route('shop.api.products.up_sell.index', ['id' => $product->id])"
        />
    </div>

    {!! view_render_event('bagisto.shop.products.view.after', ['product' => $product]) !!}

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-product-template"
        >
            <div class="container mt-8 max-1180:mt-0 max-1180:px-0">
                <div class="grid gap-10 max-1180:gap-6 1180:grid-cols-[minmax(0,1fr)_minmax(0,1fr)] 1180:grid-rows-[auto_1fr] 1180:gap-x-12">
                    <!-- Gallery Blade Inclusion -->
                    <div class="min-w-0 1180:col-start-1 1180:row-start-1">
                        @include('shop::products.view.gallery')
                    </div>

                    <!-- Purchase Panel -->
                    <div class="min-w-0 max-1180:px-5 max-sm:px-4 1180:col-start-2 1180:row-span-2 1180:row-start-1">
                        <div class="1180:sticky 1180:top-22">
                            @include('aquavault::products.view.purchase-panel')
                        </div>
                    </div>

                    <!-- Product Information -->
                    <div class="min-w-0 max-1180:px-5 max-sm:px-4 1180:col-start-1 1180:row-start-2">
                        @include('aquavault::products.view.information')
                    </div>
                </div>
            </div>

            <!-- Contact Us Modal -->
            @include('aquavault::products.view.contact-modal')

            <!-- Share Modal -->
            @include('aquavault::products.view.share-modal')
        </script>

        <script type="module">
            app.component('v-product', {
                template: '#v-product-template',

                data() {
                    return {
                        isWishlist: false,

                        isCustomer: '{{ auth()->guard('customer')->check() }}',

                        is_buy_now: 0,

                        isStoring: {
                            addToCart: false,

                            buyNow: false,
                        },

                        isDescriptionLong: false,

                        isDescriptionExpanded: false,

                        isLinkCopied: false,

                        canNativeShare: Boolean(navigator.share),

                        isBuyBarVisible: false,

                        buyRowObserver: null,
                    }
                },

                mounted() {
                    this.checkWishlistStatus();

                    this.$nextTick(() => this.measureDescription());

                    this.watchBuyRow();
                },

                watch: {
                    isBuyBarVisible(isVisible) {
                        document.body.classList.toggle('av-has-buy-bar', isVisible);
                    },
                },

                beforeUnmount() {
                    this.buyRowObserver?.disconnect();

                    document.body.classList.remove('av-has-buy-bar');
                },

                methods: {
                    /**
                     * Show the mobile buy bar once the main add-to-cart row has scrolled up out of view.
                     */
                    watchBuyRow() {
                        if (
                            ! this.$refs.buyRow
                            || ! ('IntersectionObserver' in window)
                        ) {
                            return;
                        }

                        this.buyRowObserver = new IntersectionObserver(([entry]) => {
                            this.isBuyBarVisible = ! entry.isIntersecting
                                && entry.boundingClientRect.top < 0;
                        });

                        this.buyRowObserver.observe(this.$refs.buyRow);
                    },

                    /**
                     * Add the product to the cart, or buy it now when the buy-now button sent the form.
                     */
                    addToCart(params) {
                        const operation = this.is_buy_now ? 'buyNow' : 'addToCart';

                        this.isStoring[operation] = true;

                        let formData = new FormData(this.$refs.formData);

                        this.ensureQuantity(formData);

                        this.$axios.post('{{ route("shop.api.checkout.cart.store") }}', formData, {
                                headers: {
                                    'Content-Type': 'multipart/form-data'
                                }
                            })
                            .then(response => {
                                if (response.data.message) {
                                    this.$emitter.emit('update-mini-cart', response.data.data);

                                    this.$emitter.emit('add-flash', { type: 'success', message: response.data.message });

                                    if (response.data.redirect) {
                                        window.location.href = response.data.redirect;
                                    }
                                } else {
                                    this.$emitter.emit('add-flash', { type: 'warning', message: response.data.data.message });
                                }

                                this.isStoring[operation] = false;
                            })
                            .catch(error => {
                                this.isStoring[operation] = false;

                                this.$emitter.emit('add-flash', { type: 'warning', message: error.response.data.message });
                            });
                    },

                    /**
                     * Read the wishlist from the API, because the full page cache cannot carry a per-customer flag.
                     */
                    checkWishlistStatus() {
                        if (! this.isCustomer) {
                            return;
                        }

                        this.$axios.get('{{ route('shop.api.customers.account.wishlist.index') }}')
                            .then(response => {
                                const wishlistItems = response.data.data || [];

                                this.isWishlist = Boolean(wishlistItems.find(item => item.product.id == "{{ $product->id }}")?.product?.is_wishlist);
                            })
                            .catch(error => {});
                    },

                    /**
                     * Toggle the product on the customer's wishlist, sending a guest to sign in.
                     */
                    addToWishlist() {
                        if (! this.isCustomer) {
                            window.location.href = "{{ route('shop.customer.session.index') }}";

                            return;
                        }

                        this.$axios.post('{{ route('shop.api.customers.account.wishlist.store') }}', {
                                product_id: "{{ $product->id }}"
                            })
                            .then(response => {
                                this.isWishlist = ! this.isWishlist;

                                this.$emitter.emit('add-flash', { type: 'success', message: response.data.data.message });
                            })
                            .catch(error => {});
                    },

                    /**
                     * Add the product to compare, on the account for a customer and in local storage for a guest.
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

                                    this.$emitter.emit('add-flash', { type: 'error', message: error.response.data.message });
                                });

                            return;
                        }

                        let existingItems = this.getStorageValue(this.getCompareItemsStorageKey()) ?? [];

                        if (existingItems.includes(productId)) {
                            this.$emitter.emit('add-flash', { type: 'warning', message: "@lang('shop::app.products.view.already-in-compare')" });

                            return;
                        }

                        existingItems.push(productId);

                        this.setStorageValue(this.getCompareItemsStorageKey(), existingItems);

                        this.$emitter.emit('add-flash', { type: 'success', message: "@lang('shop::app.products.view.add-to-compare')" });
                    },

                    /**
                     * Open the share dialog.
                     */
                    share() {
                        this.isLinkCopied = false;

                        this.$refs.shareModal.open();
                    },

                    /**
                     * Copy the product link to the clipboard and confirm it on the copy button.
                     */
                    copyShareLink() {
                        navigator.clipboard?.writeText(@js(route('shop.product_or_category.index', $product->url_key)))
                            .then(() => {
                                this.isLinkCopied = true;

                                this.$emitter.emit('add-flash', { type: 'success', message: "@lang('aquavault::app.products.view.share.link-copied')" });
                            })
                            .catch(() => {});
                    },

                    /**
                     * Hand the link to the device's own share sheet.
                     */
                    nativeShare() {
                        navigator.share({
                            title: @js($product->name),
                            url: @js(route('shop.product_or_category.index', $product->url_key)),
                        }).catch(() => {});
                    },

                    /**
                     * The local storage key guest compare items are kept under.
                     */
                    getCompareItemsStorageKey() {
                        return 'compare_items';
                    },

                    /**
                     * Store a value in local storage as JSON.
                     */
                    setStorageValue(key, value) {
                        localStorage.setItem(key, JSON.stringify(value));
                    },

                    /**
                     * Read a JSON value from local storage.
                     */
                    getStorageValue(key) {
                        let value = localStorage.getItem(key);

                        if (value) {
                            value = JSON.parse(value);
                        }

                        return value;
                    },

                    /**
                     * Open the reviews panel and bring it into view.
                     */
                    scrollToReview() {
                        const panel = document.querySelector('#product-reviews');

                        if (! panel) {
                            return;
                        }

                        panel.open = true;

                        panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
                    },

                    /**
                     * Decide whether the description is tall enough to fold behind a see-more toggle.
                     */
                    measureDescription() {
                        const description = this.$refs.description;

                        this.isDescriptionLong = Boolean(description && description.scrollHeight > 260);
                    },

                    /**
                     * Send a quantity of one when the product type shows no quantity box.
                     */
                    ensureQuantity(formData) {
                        if (! formData.has('quantity')) {
                            formData.append('quantity', 1);
                        }
                    },
                },
            });
        </script>

        @if (core()->getConfigData('customer.captcha.credentials.status'))
            {!! \Webkul\Customer\Facades\Captcha::renderJS() !!}
        @endif
    @endPushOnce
</x-shop::layouts>

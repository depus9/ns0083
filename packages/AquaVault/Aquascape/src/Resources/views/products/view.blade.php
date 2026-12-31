@inject ('reviewHelper', \Webkul\Product\Helpers\Review::class)
@inject ('productViewHelper', \Webkul\Product\Helpers\View::class)
@inject ('plantFacts', \AquaVault\Aquascape\Support\PlantFacts::class)

@php
    $avgRatings = $reviewHelper->getAverageRating($product);

    $percentageRatings = $reviewHelper->getPercentageRating($product);

    $totalRatings = $reviewHelper->getTotalFeedback($product);

    $customAttributeValues = $productViewHelper->getAdditionalData($product);

    $attributeData = collect($customAttributeValues)->filter(fn ($item) => ! empty($item['value']));

    $needs = $plantFacts->needsOf($product);

    $isPlant = isset($needs['light_level']);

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

    $hasRelated = $product->related_products()->exists();

    $alsoLikeSource = $hasRelated || ! $primaryCategory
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

    @php
        $stageImage = product_image()->getGalleryImages($product)[0]['large_image_url'] ?? $productBaseImage['large_image_url'];
    @endphp

    {!! view_render_event('bagisto.shop.products.view.before', ['product' => $product]) !!}

    <!-- Product Information Vue Component -->
    <v-product>
        <div class="aq-product">
            @include('aquascape::products.view.crumbs')

            <div class="aq-product-gallery">
                <div class="aq-frame">
                    <img
                        src="{{ $stageImage }}"
                        style="view-transition-name: product-picture"
                        alt="{{ $product->name }}"
                        width="800"
                        height="800"
                        fetchpriority="high"
                    >
                </div>
            </div>
        </div>
    </v-product>

    <!-- Product Associations -->
    <x-shop::products.carousel
        :title="trans($hasRelated ? 'aquascape::app.product.more' : 'aquascape::app.product.similar')"
        :src="$alsoLikeSource"
        :exclude-id="$product->id"
    />

    <x-shop::products.carousel
        :title="trans('aquavault::app.products.view.worth-a-look')"
        :src="route('shop.api.products.up_sell.index', ['id' => $product->id])"
    />

    {!! view_render_event('bagisto.shop.products.view.after', ['product' => $product]) !!}

    @pushOnce('scripts')
        <script
            type="text/x-template"
            id="v-product-template"
        >
            <div>
                <div class="aq-product">
                    @include('aquascape::products.view.crumbs')

                    <!-- Pictures Stay In View While The Details Scroll -->
                    <div class="aq-product-gallery">
                        @include('shop::products.view.gallery')
                    </div>

                    <!-- Buying And Details -->
                    <div class="grid min-w-0 gap-14 max-lg:gap-11">
                        <div>
                            @include('aquascape::products.view.purchase-panel')
                        </div>

                        @if ($isPlant)
                            @include('aquascape::products.view.needs')
                        @endif

                        @include('aquascape::products.view.information')
                    </div>
                </div>

                <!-- Reviews -->
                <section
                    id="product-reviews"
                    class="mx-auto max-w-[1400px] scroll-mt-28 px-12 pt-20 max-lg:px-5 max-lg:pt-14"
                >
                    <h2 class="aq-title text-[clamp(28px,3vw,42px)]">@lang('aquascape::app.product.reviews')</h2>

                    <div class="mt-6 [&_.w-125]:max-w-full [&_.container]:max-w-none! [&_.container]:px-0! [&_h3]:font-[inherit]! [&_h3]:text-xl! [&_h3]:font-extrabold! [&_.h-119]:h-auto! [&_.h-119]:gap-3 [&_.h-119]:rounded-2xl [&_.h-119]:border [&_.h-119]:border-av-line [&_.h-119]:bg-white [&_.h-119]:py-8 [&_.h-119_img]:h-16! [&_.h-119_img]:w-16! [&_.h-119_p]:text-base! [&_.h-119_p]:text-av-muted">
                        @include('shop::products.view.reviews')
                    </div>
                </section>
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

                        needs: @json($needs ?: null),

                        verdicts: {
                            suits: @json(trans('aquascape::app.tank.verdict-suits')),

                            helps: @json(trans('aquascape::app.tank.verdict-helps')),

                            light: @json(trans('aquascape::app.tank.verdict-light')),

                            co2: @json(trans('aquascape::app.tank.verdict-co2')),
                        },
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

                computed: {
                    /**
                     * How this plant would do in the shopper's tank.
                     */
                    verdict() {
                        return this.$tank.verdict(this.needs);
                    },
                },

                methods: {
                    /**
                     * Show the buy bar whenever the main add-to-cart row is out of view.
                     */
                    watchBuyRow() {
                        if (
                            ! this.$refs.buyRow
                            || ! ('IntersectionObserver' in window)
                        ) {
                            return;
                        }

                        this.buyRowObserver = new IntersectionObserver(([entry]) => {
                            this.isBuyBarVisible = ! entry.isIntersecting;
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
                                    this.$motion.flyToCart(document.querySelector('.aq-frame img'));

                                    this.$emitter.emit('update-mini-cart', response.data.data);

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
                     * Bring the reviews into view.
                     */
                    scrollToReview() {
                        document.querySelector('#product-reviews')?.scrollIntoView({ behavior: 'smooth', block: 'start' });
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

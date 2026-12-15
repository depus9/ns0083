<x-shop::form
    v-slot="{ meta, errors, handleSubmit }"
    as="div"
>
    <form
        ref="formData"
        @submit="handleSubmit($event, addToCart)"
    >
        <input
            type="hidden"
            name="product_id"
            value="{{ $product->id }}"
        >

        <input
            type="hidden"
            name="is_buy_now"
            v-model="is_buy_now"
        >

        {!! view_render_event('bagisto.shop.products.name.before', ['product' => $product]) !!}

        <!-- Category -->
        @if ($primaryCategory)
            <a
                href="{{ $primaryCategory->url }}"
                class="av-badge mb-3 px-3 py-1 text-xs font-bold uppercase tracking-[.1em] transition hover:bg-av-brand hover:text-white"
                v-pre
            >
                {{ $primaryCategory->name }}
            </a>
        @endif

        <!-- Title and Share -->
        <div class="flex items-start justify-between gap-4">
            <h1
                class="wrap-anywhere text-[34px] font-extrabold leading-tight tracking-tight text-av-ink max-md:text-[26px]"
                v-pre
            >
                {{ $product->name }}
            </h1>

            <button
                type="button"
                class="icon-share flex h-11 w-11 shrink-0 items-center justify-center rounded-full border border-av-line bg-white text-xl text-av-ink transition hover:border-av-primary hover:text-av-primary"
                aria-label="@lang('aquavault::app.products.view.share.button')"
                @click="share"
            ></button>
        </div>

        {!! view_render_event('bagisto.shop.products.name.after', ['product' => $product]) !!}

        <!-- Rating and SKU -->
        {!! view_render_event('bagisto.shop.products.rating.before', ['product' => $product]) !!}

        <div class="mt-2 flex flex-wrap items-center gap-x-4 gap-y-2 text-sm">
            @if ($totalRatings)
                <button
                    type="button"
                    class="flex items-center gap-1.5 text-av-ink"
                    @click="scrollToReview"
                >
                    <span class="flex text-base text-av-amber">
                        @for ($star = 1; $star <= 5; $star++)
                            <span class="{{ $avgRatings >= $star ? 'icon-star-fill' : 'icon-star' }}"></span>
                        @endfor
                    </span>

                    <span class="font-semibold">{{ $avgRatings }}</span>

                    <span class="text-av-muted underline underline-offset-2">
                        @lang('aquavault::app.products.view.review-count', ['count' => $totalRatings])
                    </span>
                </button>
            @endif

            <span
                class="flex items-center gap-1.5 text-av-muted"
                v-pre
            >
                <span class="icon-product text-base"></span>

                @lang('aquavault::app.products.view.sku', ['sku' => $product->sku])
            </span>
        </div>

        {!! view_render_event('bagisto.shop.products.rating.after', ['product' => $product]) !!}

        <!-- Pricing -->
        <div class="mt-5">
            {!! view_render_event('bagisto.shop.products.price.before', ['product' => $product]) !!}

            <div class="flex flex-row-reverse flex-wrap items-baseline justify-end gap-x-3 gap-y-1 text-4xl font-extrabold tracking-tight text-av-ink max-sm:text-3xl [&_.line-through]:text-lg [&_.line-through]:font-semibold [&_.line-through]:text-av-muted">
                {!! $typeInstance->getPriceHtml() !!}
            </div>

            <!-- Price And Stock Pills -->
            <div class="mt-3 flex flex-wrap items-center gap-2 text-xs font-bold">
                @if (\Webkul\Tax\Facades\Tax::isInclusiveTaxProductPrices())
                    <span class="av-badge px-3 py-1.5 text-xs font-bold">
                        @lang('aquavault::app.products.view.price-includes-gst')
                    </span>
                @endif

                @if ($isSaleable)
                    <span class="flex items-center gap-1.5 rounded-full bg-av-success/10 px-3 py-1.5 text-av-success">
                        <span
                            class="h-2 w-2 rounded-full bg-av-success"
                            role="presentation"
                        ></span>

                        @if (
                            $stockQuantity !== null
                            && $stockQuantity <= 5
                        )
                            @lang('aquavault::app.products.view.stock.low', ['count' => $stockQuantity])
                        @else
                            @lang('aquavault::app.products.card.in-stock')
                        @endif
                    </span>
                @else
                    <span class="flex items-center gap-1.5 rounded-full bg-av-danger/10 px-3 py-1.5 text-av-danger">
                        <span
                            class="h-2 w-2 rounded-full bg-av-danger"
                            role="presentation"
                        ></span>

                        @lang('aquavault::app.products.view.stock.out')
                    </span>
                @endif
            </div>

            @if (count($typeInstance->getCustomerGroupPricingOffers()))
                <div class="mt-3 grid gap-1.5 text-sm">
                    @foreach ($typeInstance->getCustomerGroupPricingOffers() as $offer)
                        <p class="text-av-muted [&>*]:text-av-ink">
                            {!! $offer !!}
                        </p>
                    @endforeach
                </div>
            @endif

            {!! view_render_event('bagisto.shop.products.price.after', ['product' => $product]) !!}

            {!! app(\Webkul\Omnibus\Services\OmnibusPriceManager::class)->getOmnibusPriceHtml($product) !!}
        </div>

        <!-- Care At A Glance -->
        @php
            $careCodes = array_keys(\AquaVault\Theme\Database\Seeders\FishCareAttributesSeeder::ATTRIBUTES);

            $careFacts = $attributeData
                ->whereIn('code', $careCodes)
                ->sortBy(fn ($item) => array_search($item['code'], $careCodes));
        @endphp

        @if ($careFacts->isNotEmpty())
            <dl
                @class([
                    'av-glow-cycle mt-6 grid gap-px overflow-hidden rounded-2xl border border-av-line bg-av-line',
                    'grid-cols-1' => $careFacts->count() === 1,
                    'grid-cols-2' => $careFacts->count() === 2,
                    'grid-cols-3' => $careFacts->count() === 3,
                    'grid-cols-4 max-sm:grid-cols-2' => $careFacts->count() >= 4,
                ])
                aria-label="@lang('aquavault::app.products.view.care-summary')"
            >
                @foreach ($careFacts as $fact)
                    <div class="av-glow px-4 py-3">
                        <dt class="text-[11px] font-bold uppercase tracking-[.08em] text-av-muted">
                            {{ $fact['label'] }}
                        </dt>

                        <dd class="mt-0.5 text-sm font-bold text-av-ink">
                            {{ $fact['value'] }}
                        </dd>
                    </div>
                @endforeach
            </dl>
        @endif

        <!-- Short Description -->
        {!! view_render_event('bagisto.shop.products.short_description.before', ['product' => $product]) !!}

        @if (
            trim(strip_tags((string) $product->short_description)) !== ''
            && trim(strip_tags((string) $product->short_description)) !== trim(strip_tags((string) $product->description))
        )
            <div class="rich-text mt-5 text-[15px] leading-7 text-av-ink/85">
                {!! $product->short_description !!}
            </div>
        @endif

        {!! view_render_event('bagisto.shop.products.short_description.after', ['product' => $product]) !!}

        <!-- Product Type Options -->
        <div class="[&_select]:rounded-xl [&_select]:border-av-line">
            @include('shop::products.view.types.simple')

            @include('shop::products.view.types.configurable')

            @include('shop::products.view.types.grouped')

            @include('shop::products.view.types.bundle')

            @include('shop::products.view.types.downloadable')

            @include('shop::products.view.types.booking')
        </div>

        <!-- Delivery Card -->
        @include('aquavault::products.view.delivery')

        <!-- Quantity, Add To Cart and Wishlist -->
        <div
            class="mt-5 flex gap-3 max-sm:flex-wrap"
            ref="buyRow"
        >
            {!! view_render_event('bagisto.shop.products.view.quantity.before', ['product' => $product]) !!}

            @if ($typeInstance->showQuantityBox())
                <x-shop::quantity-changer
                    name="quantity"
                    value="1"
                    class="h-13 shrink-0 gap-x-5 rounded-full border-av-line! bg-white px-5 text-av-ink"
                />
            @endif

            {!! view_render_event('bagisto.shop.products.view.quantity.after', ['product' => $product]) !!}

            @if (core()->getConfigData('sales.checkout.shopping_cart.cart_page'))
                {!! view_render_event('bagisto.shop.products.view.add_to_cart.before', ['product' => $product]) !!}

                <x-shop::button
                    type="submit"
                    class="flex h-13 min-w-40 flex-1 items-center justify-center gap-2 rounded-full bg-av-action px-6 text-base font-bold text-white shadow-[0_10px_20px_-10px_rgb(200_16_46/.7)] transition hover:bg-av-action-dark disabled:cursor-not-allowed disabled:bg-av-line disabled:text-av-muted disabled:shadow-none"
                    :loading="false"
                    :title="$isSaleable ? trans('shop::app.products.view.add-to-cart') : trans('aquavault::app.products.card.out-of-stock')"
                    :disabled="! $product->isSaleable(1)"
                    ::loading="isStoring.addToCart"
                    ::disabled="isStoring.addToCart"
                    @click="is_buy_now=0;"
                />

                {!! view_render_event('bagisto.shop.products.view.add_to_cart.after', ['product' => $product]) !!}
            @else
                <button
                    type="button"
                    class="flex h-13 flex-1 items-center justify-center rounded-full bg-av-action px-6 text-base font-bold text-white transition hover:bg-av-action-dark"
                    @click="$refs.contactUsModal.open()"
                >
                    @lang('shop::app.components.layouts.footer.contact-us')
                </button>
            @endif

            @if (core()->getConfigData('customer.settings.wishlist.wishlist_option'))
                <button
                    type="button"
                    class="flex h-13 w-13 shrink-0 items-center justify-center rounded-full border border-av-line bg-white text-2xl transition hover:border-av-danger hover:text-av-danger"
                    aria-label="@lang('shop::app.products.view.add-to-wishlist')"
                    :aria-pressed="isWishlist"
                    :class="isWishlist ? 'icon-heart-fill text-av-danger' : 'icon-heart text-av-ink'"
                    @click="addToWishlist"
                ></button>
            @endif

            @if (core()->getConfigData('catalog.products.settings.compare_option'))
                {!! view_render_event('bagisto.shop.products.view.compare.before', ['product' => $product]) !!}

                <button
                    type="button"
                    class="icon-compare flex h-13 w-13 shrink-0 items-center justify-center rounded-full border border-av-line bg-white text-2xl text-av-ink transition hover:border-av-primary hover:text-av-primary"
                    aria-label="@lang('shop::app.products.view.compare')"
                    @click="is_buy_now=0; addToCompare({{ $product->id }})"
                ></button>

                {!! view_render_event('bagisto.shop.products.view.compare.after', ['product' => $product]) !!}
            @endif
        </div>

        <!-- Buy Now Button -->
        @if (
            core()->getConfigData('sales.checkout.shopping_cart.cart_page')
            && core()->getConfigData('catalog.products.product_view_page.buy_now_button_display')
        )
            {!! view_render_event('bagisto.shop.products.view.buy_now.before', ['product' => $product]) !!}

            <x-shop::button
                type="submit"
                class="mt-3 flex h-13 w-full items-center justify-center rounded-full border-2 border-av-brand bg-white px-6 text-base font-bold text-av-brand transition hover:bg-av-brand hover:text-white disabled:cursor-not-allowed disabled:border-av-line disabled:text-av-muted"
                :title="trans('shop::app.products.view.buy-now')"
                :disabled="! $product->isSaleable(1)"
                ::loading="isStoring.buyNow"
                ::disabled="isStoring.buyNow"
                @click="is_buy_now=1;"
            />

            {!! view_render_event('bagisto.shop.products.view.buy_now.after', ['product' => $product]) !!}
        @endif

        {!! view_render_event('bagisto.shop.products.view.additional_actions.before', ['product' => $product]) !!}

        <!-- Featured Pick -->
        @if ($product->featured && $primaryCategory)
            <div class="av-grad-deep mt-5 flex items-center gap-3 rounded-2xl px-5 py-4 text-[15px] text-white/85 [&_.font-bold]:text-white">
                <span class="icon-star-fill flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-white/15 text-xl text-av-amber"></span>

                <p v-pre>
                    <span class="font-bold">@lang('aquavault::app.products.view.featured-title')</span>

                    @lang('aquavault::app.products.view.featured-text', ['category' => $primaryCategory->name])
                </p>
            </div>
        @endif

        {!! view_render_event('bagisto.shop.products.view.additional_actions.after', ['product' => $product]) !!}

        <!-- Mobile Buy Bar -->
        @if ($isSaleable)
            <div
                class="av-buy-bar md:hidden"
                :class="{ 'is-visible': isBuyBarVisible }"
                v-bind="isBuyBarVisible ? {} : { inert: '', 'aria-hidden': 'true' }"
            >
                <div class="min-w-0 flex-1">
                    <p class="truncate text-sm font-semibold text-av-ink">
                        {{ $product->name }}
                    </p>

                    <p class="text-lg font-extrabold leading-tight text-av-ink">
                        {{ core()->currency($typeInstance->getMinimalPrice()) }}
                    </p>
                </div>

                @if (in_array($product->type, ['simple', 'virtual']))
                    <button
                        type="submit"
                        class="flex h-12 shrink-0 items-center gap-2 rounded-full bg-av-action px-5 font-bold text-white transition hover:bg-av-action-dark disabled:opacity-60"
                        :disabled="isStoring.addToCart"
                        @click="is_buy_now=0;"
                    >
                        <span
                            class="icon-cart text-xl"
                            role="presentation"
                        ></span>

                        @lang('shop::app.products.view.add-to-cart')
                    </button>
                @else
                    <button
                        type="button"
                        class="flex h-12 shrink-0 items-center rounded-full bg-av-action px-5 font-bold text-white transition hover:bg-av-action-dark"
                        @click="$refs.buyRow.scrollIntoView({ behavior: 'smooth', block: 'center' })"
                    >
                        @lang('aquavault::app.products.view.choose-options')
                    </button>
                @endif
            </div>
        @endif
    </form>
</x-shop::form>

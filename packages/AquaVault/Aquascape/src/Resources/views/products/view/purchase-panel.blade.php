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

        <h1
            class="wrap-anywhere font-dmserif text-[clamp(34px,3.4vw,50px)] leading-[1.04] text-av-brand"
            v-pre
        >
            {{ $product->name }}
        </h1>

        @php
            $scientificName = $attributeData->firstWhere('code', 'scientific_name')['value'] ?? null;
        @endphp

        @if ($scientificName)
            <p
                class="mt-1 text-lg italic text-av-muted"
                v-pre
            >
                {{ $scientificName }}
            </p>
        @endif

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
        </div>

        {!! view_render_event('bagisto.shop.products.rating.after', ['product' => $product]) !!}

        <!-- Pricing -->
        <div class="mt-5">
            {!! view_render_event('bagisto.shop.products.price.before', ['product' => $product]) !!}

            <div class="flex flex-row-reverse flex-wrap items-baseline justify-end gap-x-3 gap-y-1 text-[34px] font-extrabold tracking-tight text-av-ink max-sm:text-3xl [&_*]:font-extrabold! [&_.line-through]:text-lg [&_.line-through]:text-av-muted">
                {!! $typeInstance->getPriceHtml() !!}
            </div>

            <!-- Stock -->
            <p class="mt-1.5 text-base font-bold {{ $isSaleable ? 'text-av-success' : 'text-av-danger' }}">
                @if (! $isSaleable)
                    @lang('aquascape::app.product.sold-out')
                @elseif (
                    $stockQuantity !== null
                    && $stockQuantity <= 5
                )
                    @lang('aquascape::app.product.low-stock', ['count' => $stockQuantity])
                @else
                    @lang('aquascape::app.product.in-stock')
                @endif

                @if (\Webkul\Tax\Facades\Tax::isInclusiveTaxProductPrices())
                    <span class="ml-2 font-normal text-av-muted">@lang('aquavault::app.products.view.price-includes-gst')</span>
                @endif
            </p>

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

        <!-- Needs In A Line -->
        @if ($isPlant)
            <p
                class="mt-5 flex flex-wrap gap-x-5 gap-y-1 border-y border-av-line py-4 text-[17px]"
                v-pre
            >
                @foreach ($needs as $code => $need)
                    <span class="text-av-muted">
                        {{ $attributeData->firstWhere('code', $code)['label'] ?? '' }}

                        <strong class="text-av-brand">{{ $need['label'] }}</strong>
                    </span>
                @endforeach
            </p>
        @endif

        <!-- Short Description -->
        {!! view_render_event('bagisto.shop.products.short_description.before', ['product' => $product]) !!}

        @if (
            trim(strip_tags((string) $product->short_description)) !== ''
            && trim(strip_tags((string) $product->short_description)) !== trim(strip_tags((string) $product->description))
        )
            <div class="rich-text mt-5 text-[17px] leading-relaxed text-av-ink">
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

        <!-- Quantity, Add To Cart and Wishlist -->
        <div
            class="mt-5 flex flex-wrap gap-3"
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
                    class="flex h-13 min-w-40 flex-1 items-center justify-center gap-2 rounded-full bg-av-brand px-6 text-base font-bold text-white transition hover:bg-av-action-dark disabled:cursor-not-allowed disabled:bg-av-line disabled:text-av-muted disabled:shadow-none"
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

        <button
            type="button"
            class="aq-link mt-5 cursor-pointer text-[15px]"
            @click="share"
        >
            @lang('aquascape::app.product.share')
        </button>

        {!! view_render_event('bagisto.shop.products.view.additional_actions.after', ['product' => $product]) !!}

        <!-- Buy Bar, Shown While The Main Button Is Out Of View -->
        @if ($isSaleable)
            <div
                class="av-buy-bar aq-buy-bar"
                :class="{ 'is-visible': isBuyBarVisible }"
                v-bind="isBuyBarVisible ? {} : { inert: '', 'aria-hidden': 'true' }"
            >
                <img
                    class="h-14 w-14 shrink-0 rounded-full bg-av-surface-3 object-cover max-md:hidden"
                    src="{{ product_image()->getProductBaseImage($product)['small_image_url'] }}"
                    alt=""
                    width="56"
                    height="56"
                    loading="lazy"
                >

                <div class="min-w-0 flex-1 md:flex md:items-center md:justify-between md:gap-6 md:pr-2">
                    <p class="truncate text-sm font-semibold text-av-ink md:text-lg md:font-bold md:text-av-brand">
                        {{ $product->name }}
                    </p>

                    <p class="shrink-0 text-lg font-extrabold leading-tight text-av-ink md:text-xl">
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

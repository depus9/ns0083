<div class="sticky top-28 rounded-[32px] bg-av-surface-3 p-8 max-lg:static max-lg:rounded-[24px] max-lg:p-6">
    {!! view_render_event('bagisto.shop.checkout.cart.summary.title.before') !!}

    <h2 class="font-dmserif text-[32px] leading-tight text-av-brand">@lang('aquascape::app.checkout.summary')</h2>

    {!! view_render_event('bagisto.shop.checkout.cart.summary.title.after') !!}

    <div class="aq-totals mt-5 grid gap-3 text-av-ink">
        <!-- Estimate Tax and Shipping -->
        @if (core()->getConfigData('sales.checkout.shopping_cart.estimate_shipping'))
            <template v-if="cart.have_stockable_items">
                @include('shop::checkout.cart.summary.estimate-shipping')
            </template>
        @endif

        <!-- Sub Total -->
        {!! view_render_event('bagisto.shop.checkout.cart.summary.sub_total.before') !!}

        <template v-if="displayTax.subtotal == 'including_tax'">
            <div class="flex justify-between text-right">
                <p class="text-base">
                    @lang('shop::app.checkout.cart.summary.sub-total')
                </p>

                <p class="text-base font-medium">
                    @{{ cart.formatted_sub_total_incl_tax }}
                </p>
            </div>
        </template>

        <template v-else-if="displayTax.subtotal == 'both'">
            <div class="flex justify-between text-right">
                <p class="text-base">
                    @lang('shop::app.checkout.cart.summary.sub-total')
                </p>

                <div>
                    <p class="text-base font-medium">
                        @{{ cart.formatted_sub_total_incl_tax }}
                    </p>

                    <p class="text-xs italic text-gray-500 dark:text-gray-400">
                        @lang('shop::app.checkout.cart.summary.excl-tax') @{{ cart.formatted_sub_total }}
                    </p>
                </div>
            </div>
        </template>

        <template v-else>
            <div class="flex justify-between text-right">
                <p class="text-base">
                    @lang('shop::app.checkout.cart.summary.sub-total')
                </p>

                <p class="text-base font-medium">
                    @{{ cart.formatted_sub_total }}
                </p>
            </div>
        </template>

        {!! view_render_event('bagisto.shop.checkout.cart.summary.sub_total.after') !!}

        <!-- Discount -->
        {!! view_render_event('bagisto.shop.checkout.cart.summary.discount_amount.before') !!}

        <template v-if="cart.discount_amount && parseFloat(cart.discount_amount) > 0">
            <!-- Single Source: Simple line. -->
            <div
                class="flex justify-between text-right"
                v-if="parseFloat(cart.items_discount_amount || 0) <= 0 || parseFloat(cart.shipping_discount_amount || 0) <= 0"
            >
                <p class="text-base text-av-danger">
                    @lang('shop::app.checkout.cart.summary.discount-amount')
                </p>

                <p class="text-base font-medium text-av-danger">
                    - @{{ cart.formatted_discount_amount }}
                </p>
            </div>

            <!-- Multi Source: Expandable breakdown. -->
            <div
                class="flex flex-col gap-2 border-y py-2"
                v-else
            >
                <div
                    class="flex cursor-pointer justify-between text-right"
                    @click="cart.show_discount_breakdown = ! cart.show_discount_breakdown"
                >
                    <p class="text-base text-av-danger">
                        @lang('shop::app.checkout.cart.summary.discount-amount')
                    </p>

                    <p class="flex items-center gap-1 text-base font-medium text-av-danger">
                        - @{{ cart.formatted_discount_amount }}

                        <span
                            class="text-xl"
                            :class="{'icon-arrow-up': cart.show_discount_breakdown, 'icon-arrow-down': ! cart.show_discount_breakdown}"
                        ></span>
                    </p>
                </div>

                <div
                    class="flex flex-col gap-1"
                    v-show="cart.show_discount_breakdown"
                >
                    <div class="flex justify-between gap-1 text-right">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('shop::app.checkout.cart.summary.items-discount')
                        </p>

                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            - @{{ cart.formatted_items_discount_amount }}
                        </p>
                    </div>

                    <div class="flex justify-between gap-1 text-right">
                        <p class="text-sm text-gray-500 dark:text-gray-400">
                            @lang('shop::app.checkout.cart.summary.shipping-discount')
                        </p>

                        <p class="text-sm font-medium text-gray-500 dark:text-gray-400">
                            - @{{ cart.formatted_shipping_discount_amount }}
                        </p>
                    </div>
                </div>
            </div>
        </template>

        {!! view_render_event('bagisto.shop.checkout.cart.summary.discount_amount.after') !!}

        <!-- Apply Coupon -->
        {!! view_render_event('bagisto.shop.checkout.cart.summary.coupon.before') !!}

        @include('shop::checkout.coupon')

        {!! view_render_event('bagisto.shop.checkout.cart.summary.coupon.after') !!}

        <!-- Shipping Rates -->
        {!! view_render_event('bagisto.shop.checkout.onepage.summary.delivery_charges.before') !!}
    
        <template v-if="displayTax.shipping == 'including_tax'">
            <div class="flex justify-between text-right">
                <p class="text-base">
                    @lang('shop::app.checkout.cart.summary.delivery-charges')
                </p>

                <p class="text-base font-medium">
                    + @{{ cart.formatted_shipping_amount_incl_tax }}
                </p>
            </div>
        </template>

        <template v-else-if="displayTax.shipping == 'both'">
            <div class="flex justify-between text-right">
                <p class="text-base">
                    @lang('shop::app.checkout.cart.summary.delivery-charges')
                </p>

                <div>
                    <p class="text-base font-medium">
                        + @{{ cart.formatted_shipping_amount_incl_tax }}
                    </p>

                    <p class="text-xs italic text-gray-500 dark:text-gray-400">
                        @lang('shop::app.checkout.cart.summary.excl-tax') @{{ cart.formatted_shipping_amount }}
                    </p>
                </div>
            </div>
        </template>

        <template v-else>
            <div class="flex justify-between text-right">
                <p class="text-base">
                    @lang('shop::app.checkout.cart.summary.delivery-charges')
                </p>

                <p class="text-base font-medium">
                    + @{{ cart.formatted_shipping_amount }}
                </p>
            </div>
        </template>

        {!! view_render_event('bagisto.shop.checkout.onepage.summary.delivery_charges.after') !!}

        <!-- Taxes -->
        {!! view_render_event('bagisto.shop.checkout.cart.summary.tax.before') !!}

        @php
            $showTaxBreakdown = (bool) core()->getConfigData('sales.taxes.shopping_cart.show_tax_breakdown');
        @endphp

        <div
            class="flex justify-between text-right"
            v-if="! cart.tax_total"
        >
            <p class="text-base max-md:font-normal">
                @lang('shop::app.checkout.cart.summary.tax')
            </p>

            <p class="text-lg font-semibold">
                + @{{ cart.formatted_tax_total }}
            </p>
        </div>

        @if ($showTaxBreakdown)
            <div
                class="flex flex-col gap-2 border-y py-2"
                v-else
            >
                <button
                    type="button"
                    class="flex w-full cursor-pointer items-center justify-between gap-2 rounded-sm text-right focus-visible:ring-2 focus-visible:ring-navyBlue focus-visible:outline-hidden"
                    @click="cart.show_taxes = ! cart.show_taxes"
                >
                    <p class="text-base max-md:font-normal">
                        @lang('shop::app.checkout.cart.summary.tax')
                    </p>

                    <p class="flex items-center gap-1.5 text-base font-medium max-md:font-medium">
                        <template v-if="displayTax.subtotal === 'including_tax' || displayTax.subtotal === 'both'">
                            @{{ cart.formatted_tax_total }}

                            <span class="text-xs italic font-normal text-gray-500 dark:text-gray-400">
                                (@lang('shop::app.checkout.cart.summary.included'))
                            </span>
                        </template>

                        <template v-else>+ @{{ cart.formatted_tax_total }}</template>

                        <span
                            class="text-xl"
                            :class="{'icon-arrow-up': cart.show_taxes, 'icon-arrow-down': ! cart.show_taxes}"
                        ></span>
                    </p>
                </button>

                <div
                    class="flex flex-col gap-2"
                    v-show="cart.show_taxes"
                >
                    <div
                        class="flex flex-col gap-1"
                        v-for="taxLine in cart.applied_taxes_breakdown"
                    >
                        <p class="text-sm font-medium text-gray-600 dark:text-gray-300">
                            @{{ taxLine.rate }}
                        </p>

                        <div
                            class="flex items-center justify-between gap-2 pl-3"
                            v-for="product in taxLine.items"
                        >
                            <p class="truncate text-xs text-gray-400 dark:text-gray-500">
                                @{{ product.name }}
                            </p>

                            <p class="shrink-0 whitespace-nowrap text-xs text-gray-400 dark:text-gray-500">
                                <template v-if="displayTax.subtotal === 'including_tax' || displayTax.subtotal === 'both'">@{{ product.tax_amount }}</template>

                                <template v-else>+ @{{ product.tax_amount }}</template>

                                <span class="italic">(@{{ product.taxable_amount }})</span>
                            </p>
                        </div>
                    </div>
                </div>
            </div>
        @else
            <div
                class="flex justify-between text-right"
                v-else
            >
                <p class="text-base max-md:font-normal">
                    @lang('shop::app.checkout.cart.summary.tax')
                </p>

                <p class="flex items-center justify-end gap-1.5 text-lg font-semibold">
                    <template v-if="displayTax.subtotal === 'including_tax' || displayTax.subtotal === 'both'">
                        @{{ cart.formatted_tax_total }}

                        <span class="text-xs italic font-normal text-gray-500 dark:text-gray-400">
                            (@lang('shop::app.checkout.cart.summary.included'))
                        </span>
                    </template>

                    <template v-else>+ @{{ cart.formatted_tax_total }}</template>
                </p>
            </div>
        @endif

        {!! view_render_event('bagisto.shop.checkout.cart.summary.tax.after') !!}

        {!! view_render_event('bagisto.shop.checkout.cart.summary.grand_total.before') !!}

        <div class="mt-2 flex items-baseline justify-between border-t-2 border-av-brand pt-4 text-av-brand">
            <p class="text-lg font-bold">@lang('shop::app.checkout.cart.summary.grand-total')</p>

            <p class="text-[32px] font-extrabold leading-none">@{{ cart.formatted_grand_total }}</p>
        </div>

        {!! view_render_event('bagisto.shop.checkout.cart.summary.grand_total.after') !!}

        {!! view_render_event('bagisto.shop.checkout.cart.summary.proceed_to_checkout.before') !!}

        <a
            href="{{ route('shop.checkout.onepage.index') }}"
            class="aq-button mt-3 w-full"
        >
            @lang('aquascape::app.cart.checkout')
        </a>

        {!! view_render_event('bagisto.shop.checkout.cart.summary.proceed_to_checkout.after') !!}

        <p class="text-center text-[15px] text-av-muted">@lang('aquavault::app.checkout.cart.secure-checkout')</p>
    </div>

    <!-- Phone Checkout Bar -->
    <div class="aq-pay-bar lg:hidden">
        <p class="text-2xl font-extrabold leading-none text-av-ink">@{{ cart.formatted_grand_total }}</p>

        <a
            href="{{ route('shop.checkout.onepage.index') }}"
            class="aq-button px-9"
        >
            @lang('aquascape::app.cart.checkout')
        </a>
    </div>
</div>

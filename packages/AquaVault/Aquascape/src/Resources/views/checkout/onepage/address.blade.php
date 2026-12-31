{!! view_render_event('bagisto.shop.checkout.onepage.address.before') !!}

<section
    id="step-address"
    class="aq-step"
>
    <h2 class="aq-step-title">
        <span>1</span>

        @lang('aquascape::app.checkout.address')
    </h2>

    <div class="aq-step-body">
        <template v-if="cart.is_guest">
            @include('shop::checkout.onepage.address.guest')
        </template>

        <template v-else>
            @include('shop::checkout.onepage.address.customer')
        </template>
    </div>
</section>

{!! view_render_event('bagisto.shop.checkout.onepage.address.after') !!}

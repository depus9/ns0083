<!-- Phone Tab Bar -->
<nav
    class="aq-tabbar"
    aria-label="@lang('aquascape::app.nav.main')"
>
    @foreach ([
        'home' => [route('shop.home.index'), 'icon-product', request()->routeIs('shop.home.index')],
        'plants' => [route('shop.search.index'), 'icon-grid-view', request()->routeIs('shop.product_or_category.index')],
        'wishlist' => [route('shop.customers.account.wishlist.index'), 'icon-heart', request()->routeIs('shop.customers.account.wishlist.*')],
        'account' => [route('shop.customers.account.index'), 'icon-users', request()->routeIs('shop.customers.account.index')],
    ] as $key => [$url, $icon, $isCurrent])
        <a
            href="{{ $url }}"
            @if ($isCurrent)
                aria-current="page"
            @endif
        >
            <span
                class="{{ $icon }} text-2xl"
                role="presentation"
            ></span>

            @lang('aquascape::app.nav.'.$key)
        </a>
    @endforeach
</nav>

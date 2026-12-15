<div class="container pb-16">
    <div class="mt-6 flex items-start gap-8 max-lg:gap-5 max-md:mt-4">
        <!-- Desktop Filter Shimmer Effect -->
        <div class="w-72 shrink-0 max-xl:w-64 max-md:hidden">
            <x-shop::shimmer.categories.filters />
        </div>

        <div class="min-w-0 flex-1">
            <!-- Desktop Toolbar Shimmer Effect -->
            <div class="max-md:hidden">
                <x-shop::shimmer.categories.toolbar />
            </div>

            <!-- Product Card Container -->
            @if (request()->query('mode') == 'list')
                <div class="mt-6 grid grid-cols-1 gap-5">
                    <x-shop::shimmer.products.cards.list count="12" />
                </div>
            @else
                <div class="mt-6 grid grid-cols-4 gap-5 max-xl:grid-cols-3 max-1060:grid-cols-2 max-md:mt-4 max-md:gap-3">
                    <x-shop::shimmer.products.cards.grid count="12" />
                </div>
            @endif
        </div>
    </div>
</div>

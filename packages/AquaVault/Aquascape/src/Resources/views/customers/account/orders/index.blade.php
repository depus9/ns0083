<x-shop::layouts.account>
    <!-- Page Title -->
    <x-slot:title>
        @lang('shop::app.customers.account.orders.title')
    </x-slot>

    <!-- Breadcrumbs -->
    @if ((core()->getConfigData('general.general.breadcrumbs.shop')))
        @section('breadcrumbs')
            <x-shop::breadcrumbs name="orders" />
        @endSection
    @endif

    <div class="max-md:hidden">
        <x-shop::layouts.account.navigation />
    </div>

    <div class="mx-4 flex-auto max-md:mx-6 max-sm:mx-4">
        <div class="mb-8 flex items-center max-sm:mb-5">
            <!-- Back Button -->
            <a
                class="grid md:hidden"
                href="{{ route('shop.customers.account.index') }}"
            >
                <span class="icon-arrow-left rtl:icon-arrow-right text-2xl"></span>
            </a>

            <h2 class="text-2xl font-medium ltr:ml-2.5 rtl:mr-2.5 max-sm:text-base md:ltr:ml-0 md:rtl:mr-0">
                @lang('shop::app.customers.account.orders.title')
            </h2>
        </div>

        {!! view_render_event('bagisto.shop.customers.account.orders.list.before') !!}

        <x-shop::datagrid :src="route('shop.customers.account.orders.index')">
            <!-- The Rows Say What Each Value Is, So There Is No Header -->
            <template #header>
                <div class="hidden"></div>
            </template>

            <template #body="{ isLoading, available }">
                <template v-if="isLoading">
                    <span
                        class="shimmer mb-3 block h-22 rounded-[20px]"
                        v-for="line in 3"
                    ></span>
                </template>

                <p
                    class="py-10 text-lg text-av-muted"
                    v-else-if="! available.records.length"
                >
                    @lang('aquavault::app.account.no-orders')
                </p>

                <ul
                    class="divide-y divide-av-line border-y border-av-line"
                    v-else
                >
                    <li v-for="record in available.records">
                        <a
                            class="group grid grid-cols-[minmax(0,1.4fr)_minmax(0,1fr)_auto_auto] items-center gap-6 py-6 max-md:grid-cols-[minmax(0,1fr)_auto] max-md:gap-x-4 max-md:gap-y-2 max-md:py-5"
                            :href="record.actions[0].url"
                        >
                            <span class="font-dmserif text-[27px] leading-tight text-av-brand underline-offset-4 group-hover:underline group-hover:decoration-2 max-md:text-2xl">
                                @{{ "@lang('aquavault::app.account.order-number')".replace(':number', record.increment_id) }}

                                <span class="block font-archivo text-base text-av-muted">@{{ record.created_at }}</span>
                            </span>

                            <span
                                class="justify-self-start max-md:justify-self-end"
                                v-html="record.status"
                            ></span>

                            <strong class="text-xl font-extrabold text-av-ink">@{{ record.grand_total }}</strong>

                            <span
                                class="icon-arrow-right text-2xl text-av-brand rtl:icon-arrow-left max-md:justify-self-end"
                                role="presentation"
                            ></span>
                        </a>
                    </li>
                </ul>
            </template>
        </x-shop::datagrid>

        {!! view_render_event('bagisto.shop.customers.account.orders.list.after') !!}
    </div>
</x-shop::layouts.account>

<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        {{ $title ?? '' }}
    </x-slot>

    <!-- Page Content -->
    <div class="av-account container pb-16 max-md:px-4 max-md:pb-10">
        <div class="av-account-crumbs">
            <x-shop::layouts.account.breadcrumb />
        </div>

        <div class="av-account-body mt-6 flex items-start gap-8 max-lg:gap-5 max-md:mt-4 max-md:grid max-md:gap-5">
            {{ $slot }}
        </div>
    </div>
</x-shop::layouts>

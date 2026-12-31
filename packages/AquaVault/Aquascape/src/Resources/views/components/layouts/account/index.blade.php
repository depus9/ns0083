<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        {{ $title ?? '' }}
    </x-slot>

    <!-- Page Content -->
    <div class="av-account container pb-10 pt-9 max-lg:pt-5">
        <div class="av-account-body aq-account">
            {{ $slot }}
        </div>
    </div>
</x-shop::layouts>

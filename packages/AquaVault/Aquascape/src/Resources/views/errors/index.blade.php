<x-shop::layouts
    :has-header="false"
    :has-feature="false"
    :has-footer="false"
>
    <!-- Page Title -->
    <x-slot:title>
        @lang("shop::app.errors.{$errorCode}.title")
    </x-slot>

    <section class="grid min-h-dvh grid-cols-2 items-center bg-[#cfe4d6] max-lg:grid-cols-1 max-lg:content-center">
        <img
            class="mx-auto h-[min(680px,76vh)] w-auto max-lg:h-[44vh]"
            src="{{ bagisto_asset('images/vessels/amazon-frogbit.webp') }}"
            alt=""
            width="782"
            height="800"
        >

        <div class="max-w-140 px-5 py-10 max-lg:mx-auto max-lg:text-center">
            <h1 class="font-dmserif text-[clamp(40px,5vw,76px)] leading-[1] tracking-[-.018em] text-av-brand">
                @lang("shop::app.errors.{$errorCode}.title")
            </h1>

            <p class="mt-5 text-lg leading-relaxed text-av-ink">
                {{
                    $errorCode === 503 && core()->getCurrentChannel()->maintenance_mode_text != ""
                    ? core()->getCurrentChannel()->maintenance_mode_text : trans("shop::app.errors.{$errorCode}.description")
                }}
            </p>

            <div class="mt-7 flex flex-wrap items-center gap-x-7 gap-y-3 max-lg:justify-center">
                <a
                    href="{{ route('shop.home.index') }}"
                    class="aq-button"
                >
                    @lang('shop::app.errors.go-to-home')
                </a>

                <a
                    href="{{ route('shop.search.index') }}"
                    class="aq-link text-[17px]"
                >
                    @lang('aquascape::app.nav.shop-all')
                </a>
            </div>
        </div>
    </section>
</x-shop::layouts>

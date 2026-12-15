@php
    $shareUrl = route('shop.product_or_category.index', $product->url_key);

    $shareImage = product_image()->getProductBaseImage($product);

    $shareText = trans('aquavault::app.products.view.share.text', ['name' => $product->name]);

    $shareTargets = [
        [
            'key' => 'whatsapp',
            'class' => 'bg-[#25d366] text-white',
            'href' => 'https://wa.me/?text='.rawurlencode($shareText.' '.$shareUrl),
            'icon' => '<path d="M12 3a9 9 0 0 0-7.8 13.5L3 21l4.6-1.2A9 9 0 1 0 12 3Z" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/><path d="M9.2 7.8c.3-.3.7-.3.9 0l1 1.6c.2.3.1.6-.1.9l-.5.5c.5 1.1 1.4 2 2.5 2.6l.5-.5c.3-.2.6-.3.9-.1l1.6 1c.3.2.3.6 0 .9l-.7.8c-.4.4-1 .5-1.6.3a8.4 8.4 0 0 1-5-5c-.2-.6-.1-1.2.3-1.6Z" fill="currentColor"/>',
        ],
        [
            'key' => 'facebook',
            'class' => 'bg-[#1877f2] text-white',
            'href' => 'https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($shareUrl),
            'icon' => '<path d="M13.5 21v-7.5H16l.4-3h-2.9V8.7c0-.9.3-1.5 1.5-1.5h1.5V4.6A20 20 0 0 0 14.3 4.5c-2.2 0-3.8 1.4-3.8 3.9v2.1H8v3h2.5V21Z" fill="currentColor"/>',
        ],
        [
            'key' => 'x',
            'class' => 'bg-black text-white',
            'href' => 'https://twitter.com/intent/tweet?url='.rawurlencode($shareUrl).'&text='.rawurlencode($shareText),
            'icon' => '<path d="M4.5 4h4.2l10.8 16h-4.2Z" fill="currentColor"/><path d="M19 4 5 20" stroke="currentColor" stroke-width="1.8" stroke-linecap="round"/>',
        ],
        [
            'key' => 'messages',
            'class' => 'bg-[#34c759] text-white',
            'href' => 'sms:?&body='.rawurlencode($shareText.' '.$shareUrl),
            'icon' => '<path d="M12 4c-4.7 0-8.5 3.1-8.5 7 0 2.2 1.2 4.2 3.2 5.5L6 20l3.6-2.2c.8.2 1.6.2 2.4.2 4.7 0 8.5-3.1 8.5-7S16.7 4 12 4Z" fill="currentColor"/>',
        ],
        [
            'key' => 'email',
            'class' => 'bg-[#5f6b85] text-white',
            'href' => 'mailto:?subject='.rawurlencode($product->name).'&body='.rawurlencode($shareText.' '.$shareUrl),
            'icon' => '<rect x="3.5" y="5.5" width="17" height="13" rx="2" fill="none" stroke="currentColor" stroke-width="1.8"/><path d="m4 7 8 6 8-6" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round"/>',
        ],
        [
            'key' => 'pinterest',
            'class' => 'bg-[#e60023] text-white',
            'href' => 'https://pinterest.com/pin/create/button/?url='.rawurlencode($shareUrl).'&media='.rawurlencode($shareImage['large_image_url'] ?? '').'&description='.rawurlencode($product->name),
            'icon' => '<path d="M12.3 3.5c-4.6 0-7 3.1-7 5.9 0 1.6.6 3.1 2 3.6.2.1.4 0 .5-.2l.2-.8c.1-.2 0-.3-.1-.5a3.2 3.2 0 0 1-.7-2.1c0-2.7 2-5.1 5.3-5.1 2.9 0 4.5 1.8 4.5 4.1 0 3.1-1.4 5.7-3.4 5.7-1.1 0-2-.9-1.7-2.1.3-1.4 1-2.9 1-3.9 0-.9-.5-1.6-1.5-1.6-1.2 0-2.1 1.2-2.1 2.8 0 1 .4 1.7.4 1.7l-1.4 6c-.4 1.8-.1 3.9 0 4.2h.2c.1-.2 1.4-1.7 1.8-3.3l.7-2.7c.4.7 1.4 1.3 2.5 1.3 3.3 0 5.6-3 5.6-7.1 0-3.1-2.6-5.9-6.6-5.9Z" fill="currentColor"/>',
        ],
        [
            'key' => 'telegram',
            'class' => 'bg-[#229ed9] text-white',
            'href' => 'https://t.me/share/url?url='.rawurlencode($shareUrl).'&text='.rawurlencode($shareText),
            'icon' => '<path d="M20.5 4.2 3.4 10.8c-.9.4-.9 1.5 0 1.8l4.3 1.4 1.7 5c.2.7 1.1.9 1.6.3l2.4-2.3 4.3 3.1c.6.4 1.4.1 1.6-.6L22 5.4c.2-.9-.7-1.6-1.5-1.2Zm-3.6 3.7-7.2 6.5-.3 3-1.2-3.6 8.2-5.6c.4-.3.8.1.5.4Z" fill="currentColor"/>',
        ],
    ];
@endphp

<x-shop::modal
    ref="shareModal"
    panel-class="max-w-[700px] rounded-2xl!"
>
    <x-slot:header class="relative justify-center! border-0! px-6! pb-2! pt-5! [&>button]:absolute [&>button]:top-3.5 [&>button]:flex [&>button]:h-9 [&>button]:w-9 [&>button]:items-center [&>button]:justify-center [&>button]:rounded-full! [&>button]:bg-av-surface-3! [&>button]:text-xl! ltr:[&>button]:right-4 rtl:[&>button]:left-4">
        <h2 class="text-lg font-bold text-av-ink">
            @lang('aquavault::app.products.view.share.title')
        </h2>
    </x-slot>

    <x-slot:content class="px-5! pb-5! pt-2!">
        <!-- Product Summary -->
        <div
            class="flex items-center gap-3 rounded-xl bg-av-surface-3 p-3"
            v-pre
        >
            <img
                class="h-12 w-12 rounded-lg object-cover"
                src="{{ $shareImage['small_image_url'] }}"
                alt=""
                width="48"
                height="48"
            />

            <div class="min-w-0">
                <p class="truncate text-[15px] font-bold text-av-ink">
                    {{ $product->name }}
                </p>

                <p class="text-sm text-av-muted">
                    {{ core()->currency($typeInstance->getMinimalPrice()) }}
                </p>
            </div>
        </div>

        <!-- Share Targets -->
        <ul class="scrollbar-hide -mx-1 mt-4 flex gap-1 overflow-x-auto pb-1">
            <li class="shrink-0">
                <button
                    type="button"
                    class="flex w-18 flex-col items-center gap-1.5 rounded-xl py-1 text-xs text-av-muted transition hover:text-av-ink"
                    @click="copyShareLink"
                >
                    <span class="flex h-13 w-13 items-center justify-center rounded-full border border-av-line bg-white text-av-ink">
                        <svg
                            class="h-6 w-6"
                            viewBox="0 0 24 24"
                            aria-hidden="true"
                        >
                            <path
                                d="M10 14a4 4 0 0 0 5.7 0l3-3a4 4 0 0 0-5.7-5.7l-1 1M14 10a4 4 0 0 0-5.7 0l-3 3a4 4 0 0 0 5.7 5.7l1-1"
                                fill="none"
                                stroke="currentColor"
                                stroke-width="1.8"
                                stroke-linecap="round"
                            />
                        </svg>
                    </span>

                    @lang('aquavault::app.products.view.share.copy-link')
                </button>
            </li>

            @foreach ($shareTargets as $target)
                <li class="shrink-0">
                    <a
                        href="{{ $target['href'] }}"
                        class="flex w-18 flex-col items-center gap-1.5 rounded-xl py-1 text-xs text-av-muted transition hover:text-av-ink"
                        target="_blank"
                        rel="noopener noreferrer"
                    >
                        <span class="{{ $target['class'] }} flex h-13 w-13 items-center justify-center rounded-full transition hover:opacity-90">
                            <svg
                                class="h-6 w-6"
                                viewBox="0 0 24 24"
                                aria-hidden="true"
                            >
                                {!! $target['icon'] !!}
                            </svg>
                        </span>

                        @lang('aquavault::app.products.view.share.'.$target['key'])
                    </a>
                </li>
            @endforeach

            <li
                class="shrink-0"
                v-if="canNativeShare"
            >
                <button
                    type="button"
                    class="flex w-18 flex-col items-center gap-1.5 rounded-xl py-1 text-xs text-av-muted transition hover:text-av-ink"
                    @click="nativeShare"
                >
                    <span class="flex h-13 w-13 items-center justify-center rounded-full border border-av-line bg-white text-av-ink">
                        <span class="icon-more text-2xl"></span>
                    </span>

                    @lang('aquavault::app.products.view.share.more')
                </button>
            </li>
        </ul>

        <!-- Link Field -->
        <div class="mt-4 flex items-center gap-2 rounded-xl border border-av-line bg-av-surface-3 p-1.5 ltr:pl-4 rtl:pr-4">
            <input
                type="text"
                class="min-w-0 flex-1 bg-transparent text-sm text-av-ink outline-none"
                value="{{ $shareUrl }}"
                aria-label="@lang('aquavault::app.products.view.share.link-label')"
                readonly
                @focus="$event.target.select()"
            />

            <button
                type="button"
                class="shrink-0 rounded-lg border border-av-line bg-white px-4 py-2 text-sm font-bold text-av-ink transition hover:border-av-primary hover:text-av-primary"
                @click="copyShareLink"
            >
                <span v-if="isLinkCopied">
                    @lang('aquavault::app.products.view.share.copied')
                </span>

                <span v-else>
                    @lang('aquavault::app.products.view.share.copy')
                </span>
            </button>
        </div>
    </x-slot>
</x-shop::modal>

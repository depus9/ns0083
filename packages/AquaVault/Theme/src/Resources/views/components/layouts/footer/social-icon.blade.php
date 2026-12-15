@props(['network'])

<svg
    {{ $attributes->merge(['class' => 'h-[18px] w-[18px]']) }}
    viewBox="0 0 24 24"
    aria-hidden="true"
    focusable="false"
>
    @switch($network)
        @case('facebook')
            <path
                fill="currentColor"
                d="M14 8h2.5V4.5H14c-2.8 0-4.5 1.8-4.5 4.6V11H7v3.5h2.5V21H13v-6.5h2.8l.5-3.5H13V9.2c0-.7.4-1.2 1-1.2z"
            />
            @break

        @case('instagram')
            <g
                fill="none"
                stroke="currentColor"
                stroke-width="2"
            >
                <rect
                    x="3.5"
                    y="3.5"
                    width="17"
                    height="17"
                    rx="5"
                />

                <circle
                    cx="12"
                    cy="12"
                    r="4"
                />
            </g>

            <circle
                cx="17.2"
                cy="6.8"
                r="1.2"
                fill="currentColor"
            />
            @break

        @case('youtube')
            <rect
                x="2.5"
                y="5.5"
                width="19"
                height="13"
                rx="4"
                fill="currentColor"
            />

            <path
                d="M10 9.2v5.6l4.8-2.8z"
                class="fill-av-brand"
            />
            @break

        @case('tiktok')
            <path
                fill="currentColor"
                d="M16.5 3c.4 2.3 1.9 3.8 4 4v3.2a7.4 7.4 0 0 1-4-1.3v6.4a5.7 5.7 0 1 1-5.7-5.7c.3 0 .6 0 .9.1v3.3a2.5 2.5 0 1 0 1.6 2.3V3h3.2z"
            />
            @break
    @endswitch
</svg>

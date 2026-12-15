<!-- Price Range Filter -->
<div
    class="px-1"
    v-if="filter.type === 'price'"
>
    <v-price-filter
        :key="refreshKey"
        :default-price-range="appliedValues"
        :default-attribute-code="filter.code"
        @set-price-range="applyValue($event)"
    >
    </v-price-filter>
</div>

<!-- Checkbox Filter Options -->
<template v-else>
    <!-- Search Box For Options -->
    <div
        class="mb-2"
        v-if="hasOptionSearch"
    >
        <div class="relative">
            <span
                class="icon-search pointer-events-none absolute top-2.5 text-lg text-av-muted ltr:left-3 rtl:right-3"
                role="presentation"
            ></span>

            <input
                type="text"
                class="block h-10 w-full rounded-lg border border-av-line bg-av-surface-2 text-sm text-av-ink transition placeholder:text-av-muted focus:border-av-primary focus:bg-white focus:outline-hidden ltr:pl-9 ltr:pr-3 rtl:pl-3 rtl:pr-9"
                :placeholder="searchPlaceholder"
                :aria-label="searchPlaceholder"
                v-model="searchQuery"
                v-debounce:500="searchOptions"
            />
        </div>

        <p
            class="mt-1.5 text-xs text-av-muted ltr:text-right rtl:text-left"
            v-text="
                '@lang('shop::app.categories.filters.search.results-info', ['currentCount' => 'currentCount', 'totalCount' => 'totalCount'])'
                    .replace('currentCount', options.length)
                    .replace('totalCount', meta.total)
            "
            v-if="meta && meta.total > 0"
        >
        </p>
    </div>

    <!-- Filter Options -->
    <ul class="grid gap-0.5">
        <template v-if="options.length">
            <li
                :key="`${filter.id}_${option.id}`"
                v-for="(option, optionIndex) in options"
            >
                <div class="relative flex select-none items-center gap-x-2.5 rounded-lg px-2 transition hover:bg-av-surface-3">
                    <input
                        type="checkbox"
                        :id="`filter_${filter.id}_option_${option.id}`"
                        class="peer sr-only"
                        :value="option.id"
                        v-model="appliedValues"
                        @change="applyValue"
                    />

                    <label
                        class="icon-uncheck peer-checked:icon-check-box cursor-pointer rounded-sm text-xl text-av-muted peer-checked:text-av-primary peer-focus-visible:ring-2 peer-focus-visible:ring-av-primary peer-focus-visible:ring-offset-2"
                        :for="`filter_${filter.id}_option_${option.id}`"
                    >
                    </label>

                    <label
                        class="w-full cursor-pointer py-2 text-sm text-av-ink peer-checked:font-semibold"
                        :for="`filter_${filter.id}_option_${option.id}`"
                    >
                        @{{ option.name }}
                    </label>
                </div>
            </li>
        </template>

        <template v-else>
            <li
                class="py-2 text-sm text-av-muted"
                v-if="! isLoadingMore"
            >
                @lang('shop::app.categories.filters.search.no-options-available')
            </li>

            <li
                class="grid gap-2 py-1"
                v-else
            >
                <div class="flex items-center gap-x-2.5 px-2">
                    <div class="shimmer h-5 w-5 rounded-sm"></div>

                    <div class="shimmer h-4 w-28 rounded-sm"></div>
                </div>

                <div class="flex items-center gap-x-2.5 px-2">
                    <div class="shimmer h-5 w-5 rounded-sm"></div>

                    <div class="shimmer h-4 w-24 rounded-sm"></div>
                </div>

                <div class="flex items-center gap-x-2.5 px-2">
                    <div class="shimmer h-5 w-5 rounded-sm"></div>

                    <div class="shimmer h-4 w-20 rounded-sm"></div>
                </div>
            </li>
        </template>
    </ul>

    <!-- Load More Button -->
    <button
        type="button"
        class="mt-1 cursor-pointer px-2 text-sm font-semibold text-av-primary hover:underline disabled:cursor-wait disabled:text-av-muted"
        :disabled="isLoadingMore"
        @click="loadMoreOptions"
        v-if="meta && meta.current_page < meta.last_page"
    >
        <span v-if="isLoadingMore">
            @lang('shop::app.categories.filters.search.loading')
        </span>

        <span v-else>
            @lang('shop::app.categories.filters.search.load-more')
        </span>
    </button>
</template>

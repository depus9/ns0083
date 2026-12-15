<!-- For large screens greater than 1180px. -->
<div class="flex items-start gap-4 max-1180:hidden">
    <!-- Thumbnails -->
    <div
        ref="swiperContainer"
        class="scrollbar-hide flex max-h-160 w-20 shrink-0 flex-col gap-3 overflow-y-auto scroll-smooth"
        v-show="[...media.images, ...media.videos].length > 1"
    >
        <template v-for="(media, index) in [...media.images, ...media.videos]">
            <button
                type="button"
                class="h-20 w-20 shrink-0 overflow-hidden rounded-2xl border-2 bg-white transition"
                :class="isActiveMedia(index) ? 'border-av-brand' : 'border-av-line hover:border-av-muted'"
                :aria-label="media.alt"
                :aria-pressed="isActiveMedia(index)"
                @click="change(media, index)"
            >
                <video
                    class="h-full w-full object-cover"
                    v-if="media.type == 'videos'"
                >
                    <source
                        :src="media.video_url"
                        type="video/mp4"
                    />
                </video>

                <img
                    class="h-full w-full object-cover"
                    v-else
                    :src="media.small_image_url"
                    :alt="media.alt"
                    width="80"
                    height="80"
                />
            </button>
        </template>
    </div>

    <!-- Base Image or Video -->
    <div class="relative min-w-0 flex-1 overflow-hidden rounded-[28px] border border-av-line bg-white">
        <div
            class="shimmer aspect-square w-full bg-av-surface-3"
            v-show="isMediaLoading"
        ></div>

        <div
            class="aspect-square w-full"
            v-show="! isMediaLoading"
        >
            <img
                class="h-full w-full cursor-zoom-in object-cover"
                :src="baseFile.path"
                v-if="baseFile.type == 'image'"
                :alt="baseFile.alt"
                width="640"
                height="640"
                tabindex="0"
                @click="isImageZooming = ! isImageZooming"
                @load="onMediaLoad()"
                v-on:error="onMediaError($event)"
                fetchpriority="high"
            />

            <video
                class="h-full w-full object-contain"
                controls
                v-if="baseFile.type == 'video'"
                :key="baseFile.path"
                @loadeddata="onMediaLoad()"
            >
                <source
                    :src="baseFile.path"
                    type="video/mp4"
                />
            </video>
        </div>

        <button
            type="button"
            class="icon-search absolute bottom-4 right-4 flex h-11 w-11 items-center justify-center rounded-full border border-av-line bg-white text-xl text-av-ink shadow-sm transition hover:border-av-primary hover:text-av-primary rtl:left-4 rtl:right-auto"
            aria-label="@lang('aquavault::app.products.view.zoom')"
            v-if="baseFile.type == 'image'"
            @click="isImageZooming = ! isImageZooming"
        ></button>
    </div>
</div>

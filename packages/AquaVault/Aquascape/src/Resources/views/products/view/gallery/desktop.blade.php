<!-- Product Pictures -->
<div class="aq-pictures">
    <div class="aq-frame">
        <img
            :src="baseFile.path"
            style="view-transition-name: product-picture"
            :alt="baseFile.alt"
            width="800"
            height="800"
            fetchpriority="high"
            v-if="baseFile.type == 'image'"
            @click="isImageZooming = ! isImageZooming"
            @load="onMediaLoad()"
            v-on:error="onMediaError($event)"
        >

        <video
            controls
            :key="baseFile.path"
            v-if="baseFile.type == 'video'"
            @loadeddata="onMediaLoad()"
        >
            <source
                :src="baseFile.path"
                type="video/mp4"
            >
        </video>

        <button
            type="button"
            class="aq-round icon-search absolute bottom-4 right-4 rtl:left-4 rtl:right-auto"
            aria-label="@lang('aquascape::app.product.zoom')"
            v-if="baseFile.type == 'image'"
            @click="isImageZooming = ! isImageZooming"
        ></button>
    </div>

    <!-- Thumbnails -->
    <div
        ref="swiperContainer"
        class="scrollbar-hide mt-4 flex gap-3 overflow-x-auto"
        role="group"
        aria-label="@lang('aquascape::app.product.pictures')"
        v-show="[...media.images, ...media.videos].length > 1"
    >
        <button
            type="button"
            class="h-18 w-18 shrink-0 cursor-pointer overflow-hidden rounded-2xl border-[3px] bg-av-surface-3 transition-colors"
            :class="isActiveMedia(index) ? 'border-av-brand' : 'border-transparent hover:border-av-line'"
            :aria-label="media.alt || `{{ trans('aquascape::app.product.pictures') }} ${index + 1}`"
            :aria-pressed="isActiveMedia(index)"
            v-for="(media, index) in [...media.images, ...media.videos]"
            @click="change(media, index)"
        >
            <video
                class="h-full w-full object-cover"
                v-if="media.type == 'videos'"
            >
                <source
                    :src="media.video_url"
                    type="video/mp4"
                >
            </video>

            <img
                class="h-full w-full object-cover"
                :src="media.small_image_url"
                alt=""
                width="72"
                height="72"
                v-else
            >
        </button>
    </div>
</div>

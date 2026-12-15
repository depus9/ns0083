<div class="grid grid-cols-[1fr] md:rounded-2xl md:border md:border-av-line md:bg-white md:px-5">
    <div class="flex h-14 items-center justify-between border-b border-av-line max-md:hidden">
        <p class="shimmer h-5 w-24 rounded-sm"></p>

        <p class="shimmer h-4 w-12 rounded-sm"></p>
    </div>

    @foreach (range(1, 3) as $section)
        <div class="border-b border-av-line py-4 last:border-b-0">
            <div class="flex items-center justify-between">
                <p class="shimmer h-5 w-20 rounded-sm"></p>

                <span class="shimmer h-5 w-5 rounded-sm"></span>
            </div>

            <div class="mt-4 grid gap-3">
                @foreach (range(1, 4) as $option)
                    <div class="flex items-center gap-x-2.5 px-2">
                        <div class="shimmer h-5 w-5 rounded-sm"></div>

                        <div class="shimmer h-4 w-28 rounded-sm"></div>
                    </div>
                @endforeach
            </div>
        </div>
    @endforeach
</div>

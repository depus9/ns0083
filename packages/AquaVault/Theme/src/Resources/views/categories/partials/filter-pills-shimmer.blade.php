<div class="flex flex-wrap items-center gap-2">
    @foreach (['w-24', 'w-28', 'w-32', 'w-20'] as $width)
        <span
            class="shimmer h-10 rounded-full {{ $width }}"
            role="presentation"
        ></span>
    @endforeach
</div>

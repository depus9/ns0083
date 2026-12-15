<div class="mt-6">
    <h2 class="text-lg font-bold text-av-ink">
        @lang('aquavault::app.products.view.delivery.title')
    </h2>

    <div class="mt-3 overflow-hidden rounded-2xl border border-av-line bg-white">
        <ul class="divide-y divide-av-line">
            @foreach (['delivery' => 'icon-truck', 'dispatch' => 'icon-calendar', 'guarantee' => 'icon-support'] as $item => $icon)
                <li class="flex items-start gap-3.5 px-4 py-3.5">
                    <span class="{{ $icon }} flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-av-primary-soft text-xl text-av-primary"></span>

                    <div>
                        <p class="text-[15px] font-bold text-av-ink">
                            @lang('aquavault::app.products.view.delivery.'.$item.'-title')
                        </p>

                        <p class="mt-0.5 text-sm leading-5 text-av-muted">
                            @lang('aquavault::app.products.view.delivery.'.$item.'-text')
                        </p>
                    </div>
                </li>
            @endforeach
        </ul>
    </div>

    <p class="mt-2.5 flex items-center gap-1.5 text-xs text-av-muted">
        <span class="icon-toast-info text-sm"></span>

        @lang('aquavault::app.products.view.stock.note')
    </p>
</div>

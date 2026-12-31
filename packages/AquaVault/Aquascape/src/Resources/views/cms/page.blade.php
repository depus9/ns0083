<!-- SEO Meta Content -->
@push('meta')
    <meta name="title" content="{{ $page->meta_title }}" />

    <meta name="description" content="{{ $page->meta_description }}" />

    <meta name="keywords" content="{{ $page->meta_keywords }}" />
@endPush

<!-- Page Layout -->
<x-shop::layouts :has-feature="false">
    <!-- Page Title -->
    <x-slot:title>
        {{ $page->meta_title }}
    </x-slot>

    @include('aquascape::categories.partials.page-header', [
        'title' => $page->page_title,
        'crumbs' => [
            ['title' => trans('aquavault::app.listing.home'), 'url' => route('shop.home.index')],
            ['title' => $page->page_title, 'url' => null],
        ],
    ])

    <!-- Page Content -->
    <div class="container pb-10">
        <div class="rich-text aq-prose">
            {!! $page->html_content !!}
        </div>
    </div>
</x-shop::layouts>

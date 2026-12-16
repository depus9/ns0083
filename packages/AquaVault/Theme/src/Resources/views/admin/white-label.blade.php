<!-- Hides Bagisto's "Powered by" credit and the Help & Resources menu item in admin -->
<style>
    :has(> a[href^="https://bagisto.com"]),
    :has(> a[href="{{ route('admin.help.index') }}"]),
    div:has(+ div > a[href="{{ route('admin.help.index') }}"]) {
        display: none !important;
    }
</style>

<button type="button" class="btn header-tool-btn" data-theme-toggle aria-label="{{ $isAr ? 'تبديل الوضع الليلي' : 'Toggle dark mode' }}" title="{{ $isAr ? 'الوضع الليلي' : 'Dark mode' }}">
    @include('layouts.icon', ['icon'=>'moon'])
    @include('layouts.icon', ['icon'=>'sun'])
</button>

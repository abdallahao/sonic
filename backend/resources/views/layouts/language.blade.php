@php($other = $isAr ? 'en' : 'ar')
<a class="btn language" href="{{ route('language.switch', $other) }}" hreflang="{{ $other }}"
   aria-label="{{ $t['language'] }} · {{ $isAr ? $t['english'] : $t['arabic'] }}">
    @include('layouts.icon', ['icon'=>'globe'])
    <span lang="{{ $other }}">{{ $isAr ? $t['english'] : $t['arabic'] }}</span>
</a>

@php
    $isDefault = $url === asset('images/hero_dokumentasi_diskominfo.png');
@endphp
@if($isDefault)
    <picture style="display: contents;">
        @if($mobile)
            <source type="image/webp" srcset="{{ asset('images/hero_dokumentasi_diskominfo-mobile.webp') }} 480w, {{ asset('images/hero_dokumentasi_diskominfo.webp') }} 785w" sizes="100vw">
        @else
            <source type="image/webp" srcset="{{ asset('images/hero_dokumentasi_diskominfo.webp') }}">
        @endif
@endif
    <img src="{{ $url }}" alt="{{ $alt }}" class="{{ $class }}" loading="lazy" decoding="async"
         @isset($imageId) id="{{ $imageId }}" @endisset
         @if($isDefault && !empty($reserveSize)) width="785" height="453" @endif>
@if($isDefault)
    </picture>
@endif

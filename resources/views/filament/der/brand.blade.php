@php
    $srcLight = asset('img/der/logoAzul.png');    // tema claro
    $srcDark  = asset('img/der/logoBranca.png');  // tema escuro
@endphp

<a href="{{ route('filament.admin.pages.dashboard') }}" class="inline-flex items-center">
    <img src="{{ $srcLight }}" alt="DER" class="der-logo--light h-7 select-none" />
    <img src="{{ $srcDark }}"  alt="DER" class="der-logo--dark  h-7 select-none" />
</a>

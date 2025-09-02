@php
    $img = public_path('img/der/barraDeNavegacao.png');
    $url = file_exists($img) ? asset('img/der/barraDeNavegacao.png') : null;
@endphp

@if($url)
    <style>
        /* Fundo da BARRA inteira */
        .fi-topbar{
            position: sticky; top:0; z-index:60; overflow:clip;
            background-color:#173463 !important;
            background-image:url('{{ $url }}') !important;
            background-repeat:no-repeat !important;
            background-position:right center !important;
            background-size:cover !important;
        }

        /* Zera o branco do <nav> */
        .fi-topbar > nav{
            background-color: transparent !important;
            box-shadow: none !important;
            --tw-ring-offset-shadow: 0 0 #0000 !important;
            --tw-ring-shadow: 0 0 #0000 !important;
            --tw-ring-color: transparent !important;
        }

        /* Garante transparência do container da brand */
        .fi-topbar [data-slot="brand"],
        .fi-topbar .fi-brand,
        .fi-topbar [class*="fi-logo"]{
            background: transparent !important;
            box-shadow: none !important;
        }

        /* ========= Toggle da logo (sem Tailwind) ========= */
        /* por padrão: mostra a clara (azul) e esconde a branca */
        .der-logo--light{ display:inline-block; }
        .der-logo--dark { display:none; }

        /* estado escuro – cobre as variações que o Filament pode usar */
        html.dark .der-logo--light,
        body.dark .der-logo--light,
        :root.dark .der-logo--light,
        html[data-theme='dark'] .der-logo--light { display:none !important; }

        html.dark .der-logo--dark,
        body.dark .der-logo--dark,
        :root.dark .der-logo--dark,
        html[data-theme='dark'] .der-logo--dark { display:inline-block !important; }
    </style>
@endif

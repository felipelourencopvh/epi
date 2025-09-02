@php
    // Se tiver uma arte específica do rodapé (a “faixa” com os selos), use-a:
    $marcaFooterPath = public_path('img/der/marcaFooter.png');
    $logoBrancaPath  = public_path('img/der/logoBranca.png');

    // Usa a marca do rodapé; se não existir, cai para a logo branca comum.
    $marcaUrl = file_exists($marcaFooterPath)
        ? asset('img/der/marcaFooter.png')
        : (file_exists($logoBrancaPath) ? asset('img/der/logoBranca.png') : null);

    // Nome do sistema e versão (deixe ajustável pelo config/app.php)
    $sistema = config('app.footer_sistema', 'SGE-EPIs');       // ex.: 'CONTRATOS' ou 'SGE-EPIs'
    $versao  = config('app.version', 'v1.0.0');
@endphp

<style>
    /* ---- Rodapé full-bleed (ocupando a largura toda do viewport) ---- */
    .der-footer-bleed{
        width: 100vw;
        margin-left: calc(50% - 50vw);
        margin-right: calc(50% - 50vw);
    }
    .der-footer{
        /* gradiente azul escuro como no print */
        background: linear-gradient(180deg, #20386E 0%, #1d3364 100%);
        color: #fff;
        padding: .75rem 1rem;           /* 12px 16px */
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: .75rem;
        /* cantos arredondados como no print (ajuste se quiser mais/menos) */
        border-bottom-left-radius: .5rem;
        border-bottom-right-radius: .5rem;
    }
    .der-footer__left{
        display: flex; align-items: center; gap: .75rem;
    }
    .der-footer__left img{
        height: 42px;                   /* altura da marca à esquerda */
        object-fit: contain; display: block;
    }
    .der-footer__center{
        text-align: center;
        font-weight: 700;
        letter-spacing: .02em;
        text-transform: uppercase;
        font-size: .95rem;              /* ~15px */
        line-height: 1.2;
        flex: 1 1 auto;
        padding: 0 .5rem;
        white-space: nowrap;
        overflow: hidden;
        text-overflow: ellipsis;
    }
    .der-footer__right{
        font-size: .875rem;             /* 14px */
        opacity: .9;
        white-space: nowrap;
    }

    /* Responsivo: empilha em telas pequenas */
    @media (max-width: 720px){
        .der-footer{
            flex-direction: column;
            align-items: stretch;
            gap: .5rem;
            border-radius: 0;
        }
        .der-footer__center{ order: -1; white-space: normal; }
        .der-footer__right{ text-align: center; }
        .der-footer__left{ justify-content: center; }
    }
</style>

<div class="der-footer-bleed no-print">
    <div class="der-footer">
        <div class="der-footer__left">
            @if($marcaUrl)
                <img src="{{ $marcaUrl }}" alt="DER Governo de Rondônia">
            @endif
        </div>

        <div class="der-footer__center">
            DEPARTAMENTO ESTADUAL DE ESTRADAS DE RODAGEM E TRANSPORTES - DER
        </div>

        <div class="der-footer__right">
            DER | {{ $sistema }} {{ $versao }}
        </div>
    </div>
</div>

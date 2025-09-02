<style>
    /* padrão: mostra a azul, esconde a branca */
    .der-logo--light { display: inline-block; }
    .der-logo--dark  { display: none; }

    /* tema escuro — cobre variantes de como o Filament sinaliza o dark */
    html.dark .der-logo--light,
    body.dark .der-logo--light,
    :root.dark .der-logo--light,
    html[data-theme="dark"] .der-logo--light,
    body[data-theme="dark"] .der-logo--light { display: none !important; }

    html.dark .der-logo--dark,
    body.dark .der-logo--dark,
    :root.dark .der-logo--dark,
    html[data-theme="dark"] .der-logo--dark,
    body[data-theme="dark"] .der-logo--dark { display: inline-block !important; }
</style>

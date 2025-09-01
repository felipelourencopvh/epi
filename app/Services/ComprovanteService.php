<?php

namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ComprovanteService
{
    /**
     * Gera um PDF de comprovante.
     *
     * @param  string  $tipo    'ENTREGA' | 'RECUSA' | ...
     * @param  array   $payload Dados esperados pelas views em resources/views/pdf
     * @return array{hash:string,path:string}
     */
    public static function gerar(string $tipo, array $payload): array
    {
        $tipoUpper = strtoupper($tipo);

        // define a view e o prefixo do arquivo conforme o tipo
        $view = match ($tipoUpper) {
            'RECUSA'   => 'pdf.comprovante_recusa',
            default    => 'pdf.comprovante', // ENTREGA (ou outros que usem o layout padrão)
        };

        $prefix = match ($tipoUpper) {
            'RECUSA'   => 'recusa',
            default    => 'entrega',
        };

        $hash = Str::uuid()->toString();
        $path = "comprovantes/{$prefix}-{$hash}.pdf";

        // Logo em Base64 (fallback para null se não existir)
        $logoPath = public_path('img/logo-rondonia.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        // Renderiza a view correspondente
        $pdf = Pdf::loadView($view, [
            'tipo'       => $tipoUpper,
            'dados'      => $payload,
            'hash'       => $hash,
            'agora'      => now(),
            'logoBase64' => $logoBase64,
        ])
            ->setPaper('a4', 'portrait');

        // Salva no storage público
        Storage::disk('public')->put($path, $pdf->output());

        return [
            'hash' => $hash,
            'path' => "storage/{$path}",
        ];
    }
}

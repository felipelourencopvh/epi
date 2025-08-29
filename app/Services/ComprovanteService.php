<?php
namespace App\Services;

use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Storage;

class ComprovanteService
{
    public static function gerar(string $tipo, array $payload): array
    {
        $hash = Str::uuid()->toString();
        $path = "comprovantes/{$tipo}-{$hash}.pdf";

        $logoPath = public_path('img/logo-rondonia.png');
        $logoBase64 = file_exists($logoPath)
            ? 'data:image/png;base64,' . base64_encode(file_get_contents($logoPath))
            : null;

        $pdf = Pdf::loadView('pdf.comprovante', [
            'tipo'     => $tipo,
            'dados'    => $payload,
            'hash'     => $hash,
            'agora'    => now(),
            'logoBase64' => $logoBase64,
        ])->setPaper('a4', 'portrait');

        Storage::disk('public')->put($path, $pdf->output());

        return ['hash' => $hash, 'path' => "storage/{$path}"];
    }
}

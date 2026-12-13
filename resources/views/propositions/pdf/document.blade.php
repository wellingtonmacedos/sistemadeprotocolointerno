@php
    // Embuti a logo da câmara em base64 — mesmo padrão dos PDFs de protocolo.
    $logoData = null;
    if (! empty($institution?->logo_path) && \Illuminate\Support\Facades\Storage::disk('local')->exists($institution->logo_path)) {
        $mime = \Illuminate\Support\Facades\Storage::disk('local')->mimeType($institution->logo_path) ?: 'image/png';
        $logoData = 'data:'.$mime.';base64,'.base64_encode(\Illuminate\Support\Facades\Storage::disk('local')->get($institution->logo_path));
    }

    $address = collect([
        $institution?->address,
        $institution?->city,
        $institution?->state,
        $institution?->zip,
    ])->filter()->implode(', ');

    $contactLine = collect([
        $institution?->phone ? 'Tel.: '.$institution->phone : null,
        $institution?->email ? 'E-mail: '.$institution->email : null,
    ])->filter()->implode(' — ');
@endphp
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="utf-8">
    <title>{{ $proposition->official_number ?? $proposition->title }}</title>
    <style>
        /* Reserva as margens onde o cabeçalho e o rodapé fixos ficam. */
        @page { margin: 130px 45px 120px 45px; }

        * { box-sizing: border-box; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 12px; color: #1f2937; margin: 0; }

        /* Marca d'água: fixa, repetida em todas as páginas, atrás do conteúdo. */
        .watermark { position: fixed; top: 260px; left: 0; width: 100%; text-align: center; z-index: -1000; }
        .watermark img { width: 420px; opacity: 0.10; }

        /* Cabeçalho fixo: logo no topo de TODAS as páginas. */
        .header { position: fixed; top: -120px; left: 0; right: 0; text-align: center; }
        .header img { max-height: 85px; max-width: 250px; }

        /* Rodapé fixo: endereço/contato no fim de TODAS as páginas. */
        .footer { position: fixed; bottom: -80px; left: 0; right: 0; text-align: center; font-size: 9px; color: #6b7280; line-height: 1.4; border-top: 1px solid #e5e7eb; padding-top: 6px; }

        .doc-title { text-align: center; font-size: 15px; font-weight: bold; text-transform: uppercase; margin: 0 0 26px; }

        .meta { width: 100%; border-collapse: collapse; margin-bottom: 26px; }
        .meta td { vertical-align: top; }
        .meta .addressee { width: 40%; font-size: 12px; line-height: 1.45; white-space: pre-line; }
        .meta .ementa { width: 60%; padding-left: 24px; text-align: justify; font-size: 12px; line-height: 1.45; }
        .meta .ementa .label { font-weight: bold; }

        .vocative { font-size: 12px; margin-bottom: 14px; }

        .body { text-align: justify; font-size: 12px; line-height: 1.5; white-space: pre-line; }
        .body + .body { margin-top: 14px; }

        .just-title { text-align: center; font-size: 13px; font-weight: bold; text-transform: uppercase; margin: 24px 0 14px; }
    </style>
</head>
<body>
    @if ($logoData)
        <div class="watermark">
            <img src="{{ $logoData }}" alt="">
        </div>
        <div class="header">
            <img src="{{ $logoData }}" alt="Logotipo">
        </div>
    @endif

    <div class="footer">
        @if ($address) {{ $address }}<br> @endif
        {{ $contactLine }}
    </div>

    <div class="doc-title">
        {{ $proposition->official_number ?? $proposition->title }}
    </div>

    <table class="meta">
        <tr>
            <td class="addressee">{{ $proposition->addressee }}</td>
            <td class="ementa"><span class="label">EMENTA:</span> {{ $proposition->ementa }}</td>
        </tr>
    </table>

    <div class="vocative">Senhor Presidente,</div>

    @if ($proposition->text)
        <div class="body">{{ $proposition->text }}</div>
    @endif

    @if ($proposition->justification)
        <div class="just-title">Justificativa</div>
        <div class="body">{{ $proposition->justification }}</div>
    @endif

    {{-- Numeração "Página X de Y" no rodapé (exige PHP embutido, habilitado só nesta renderização). --}}
    <script type="text/php">
        if (isset($pdf)) {
            $font = $fontMetrics->getFont('DejaVu Sans', 'normal');
            $size = 8;
            $text = 'Página {PAGE_NUM} de {PAGE_COUNT}';
            $width = $fontMetrics->getTextWidth($text, $font, $size);
            $x = ($pdf->get_width() - $width) / 2;
            $y = $pdf->get_height() - 20;
            $pdf->page_text($x, $y, $text, $font, $size, [0.42, 0.45, 0.50]);
        }
    </script>
</body>
</html>

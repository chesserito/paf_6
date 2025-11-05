<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Venta realizada</title>
    <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
    <style>
        /* Estilos inline-friendly para email */
        body { margin:0; padding:0; background:#f4f4f4; font-family: Arial, sans-serif; color:#333; }
        .email-container { max-width:600px; margin:20px auto; background:#fff; border-radius:8px; overflow:hidden; }
        .header { text-align:center; padding:18px 20px; background:#0d6efd; color:#fff; }
        .content { padding:20px; }
        .meta-list { list-style: none; padding-left:0; margin:0 0 16px 0; }
        .meta-list li { margin:4px 0; }
        .table { width:100%; border-collapse: collapse; margin-top:12px; }
        .table th, .table td { padding:10px; border-bottom:1px solid #e7e7e7; text-align:left; font-size:14px; vertical-align:top; }
        .table th { background:#f8f9fa; }
        .right { text-align:right; }
        .totals { margin-top:14px; width:100%; }
        .totals td { padding:6px 0; font-size:14px; }
        .totals .label { color:#555; }
        .totals .value { text-align:right; font-weight:600; }
        .footer { text-align:center; font-size:12px; color:#666; padding:14px 20px; background:#fafafa; }
        .btn { display:inline-block; background:#0d6efd; color:#fff; padding:10px 16px; border-radius:5px; text-decoration:none; }
        .muted { color:#666; font-size:13px; }
    </style>
</head>
<body>

    {{-- Píxel de rastreo – mejor en body para mayor compatibilidad --}}
    <img src="{{ $trackingUrl }}?email={{ urlencode($email) }}&id={{ $emailId }}" width="1" height="1" style="display:block; width:1px; height:1px; opacity:0;"/>

    <div class="email-container">
        <div class="header">
            <h1 style="margin:0; font-size:20px;">Venta realizada desde el portal PAF</h1>
        </div>

        <div class="content">
            <p class="muted">Comprador: <strong>{{ $buyerName ?? 'N/D' }}</strong> ({{ $email }})</p>

            <ul class="meta-list">
                <li><strong>Número de orden:</strong> {{ $orderId }}</li>
                <li><strong>ID PayPal:</strong> {{ $paypalOrder }}</li>
                @if(!empty($codeCoupon))
                <li><strong>Cupón:</strong> {{ $codeCoupon }}</li>
                @endif
                @if(!empty($salesMan))
                <li><strong>Vendedor:</strong> {{ $salesMan }}</li>
                @endif
                <li><strong>Importe capturado (PayPal):</strong> ${{ number_format((float)$totalPaid, 2, '.', ',') }} MXN</li>
                <li><strong>Estatus:</strong> {{ $status }}</li>
            </ul>

            {{-- Tabla de artículos --}}
            <table class="table" role="presentation" cellpadding="0" cellspacing="0" border="0">
                <thead>
                    <tr>
                        <th style="width:15%;">Cant.</th>
                        <th>Descripción</th>
                        <th class="right" style="width:25%;">P. Unitario</th>
                        <th class="right" style="width:25%;">Importe</th>
                    </tr>
                </thead>
                <tbody>
                @forelse($items as $row)
                    <tr>
                        <td>{{ $row['quantity'] }}</td>
                        <td>{{ $row['description'] }}</td>
                        <td class="right">${{ number_format((float)$row['unit_price'], 2, '.', ',') }}</td>
                        <td class="right">${{ number_format((float)$row['line_total'], 2, '.', ',') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Sin renglones.</td></tr>
                @endforelse
                </tbody>
            </table>

            {{-- Totales --}}
            <table class="totals" role="presentation" cellpadding="0" cellspacing="0" border="0">
                <tr>
                    <td class="label">Subtotal</td>
                    <td class="value">${{ number_format((float)($totals['subtotal'] ?? 0), 2, '.', ',') }} MXN</td>
                </tr>
                @if(($totals['discount'] ?? 0) > 0)
                <tr>
                    <td class="label">Descuento</td>
                    <td class="value">-${{ number_format((float)$totals['discount'], 2, '.', ',') }} MXN</td>
                </tr>
                @endif
                @if(($totals['tax'] ?? 0) > 0)
                <tr>
                    <td class="label">Impuestos</td>
                    <td class="value">${{ number_format((float)$totals['tax'], 2, '.', ',') }} MXN</td>
                </tr>
                @endif
                @if(($totals['shipping'] ?? 0) > 0)
                <tr>
                    <td class="label">Envío</td>
                    <td class="value">${{ number_format((float)$totals['shipping'], 2, '.', ',') }} MXN</td>
                </tr>
                @endif
                <tr>
                    <td class="label"><strong>Total</strong></td>
                    <td class="value"><strong>${{ number_format((float)($totals['total'] ?? $totalPaid), 2, '.', ',') }} MXN</strong></td>
                </tr>
            </table>

            <p style="margin-top:16px;">
                <a href="{{ url('/') }}" class="btn">Ir al Portal</a>
            </p>
        </div>

        <div class="footer">
            <p>PAF — Todos los derechos reservados © {{ date('Y') }}</p>
        </div>
    </div>
</body>
</html>

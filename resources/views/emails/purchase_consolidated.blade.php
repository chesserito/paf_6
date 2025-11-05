<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Tu compra en Portal PAF</title>
    <meta name="viewport" content="width=device-width,initial-scale=1.0"/>
    <style>
        body { margin:0; padding:0; background:#f4f4f4; font-family: Arial, sans-serif; color:#333; }
        .container { max-width:600px; margin:20px auto; background:#fff; border-radius:8px; overflow:hidden; }
        .header { background:#0d6efd; color:#fff; padding:18px 20px; text-align:center; }
        .content { padding:20px; }
        .muted { color:#666; font-size:13px; }
        .table { width:100%; border-collapse: collapse; margin-top:12px; }
        .table th, .table td { padding:10px; border-bottom:1px solid #e7e7e7; font-size:14px; vertical-align:top; }
        .table th { background:#f8f9fa; text-align:left; }
        .right { text-align:right; }
        .totals { width:100%; margin-top:10px; }
        .totals td { padding:6px 0; font-size:14px; }
        .totals .label { color:#555; }
        .totals .value { text-align:right; font-weight:600; }
        h2 { font-size:18px; margin:18px 0 8px; }
        h3 { font-size:16px; margin:14px 0 6px; }
        .button { display:inline-block; padding:10px 14px; text-decoration:none; color:#fff; border-radius:6px; margin-right:8px; margin-top:6px; }
        .btn-pc { background:#0d6efd; }
        .btn-usb { background:#28a745; }
        .chip { display:inline-block; background:#f1f3f5; padding:4px 8px; border-radius:999px; font-size:12px; color:#333; }
        .footer { background:#fafafa; color:#666; text-align:center; font-size:12px; padding:14px 20px; }
        .hr { height:1px; background:#eee; border:0; margin:18px 0; }
    </style>
</head>
<body>

<div class="container">
    <div class="header">
        <h1 style="margin:0;">Gracias por tu compra</h1>
        <div class="muted">Orden #{{ $order->id }} · PayPal: {{ $order->paypal_order_id }}</div>
    </div>

    <div class="content">
        <p class="muted">Hola {{ $user->name }}, te compartimos tu recibo y los accesos a tu contenido.</p>

        {{-- Resumen de compra --}}
        <h2>Resumen de compra</h2>
        <table class="table" cellpadding="0" cellspacing="0" role="presentation">
            <thead>
                <tr>
                    <th style="width:15%;">Cant.</th>
                    <th>Descripción</th>
                    <th class="right" style="width:25%;">P. Unitario</th>
                    <th class="right" style="width:25%;">Importe</th>
                </tr>
            </thead>
            <tbody>
            @foreach($items as $row)
                <tr>
                    <td>{{ $row['quantity'] }}</td>
                    <td>{{ $row['description'] }}</td>
                    <td class="right">${{ number_format($row['unit_price'], 2, '.', ',') }}</td>
                    <td class="right">${{ number_format($row['line_total'], 2, '.', ',') }}</td>
                </tr>
            @endforeach
            </tbody>
        </table>
        <table class="totals" role="presentation" cellpadding="0" cellspacing="0">
            <tr>
                <td class="label">Subtotal</td>
                <td class="value">${{ number_format($totals['subtotal'] ?? 0, 2, '.', ',') }} MXN</td>
            </tr>
            @if(($totals['discount'] ?? 0) > 0)
            <tr>
                <td class="label">Descuento</td>
                <td class="value">-${{ number_format($totals['discount'], 2, '.', ',') }} MXN</td>
            </tr>
            @endif
            <tr>
                <td class="label"><strong>Total</strong></td>
                <td class="value"><strong>${{ number_format($totals['total'] ?? $order->total_paid, 2, '.', ',') }} MXN</strong></td>
            </tr>
        </table>

        <hr class="hr"/>

        {{-- Sección Suscripción (si aplica) --}}
        @if(!empty($subscriptionDetails))
            <h2>Tu suscripción</h2>
            <p>
                Plan: <strong>{{ $subscriptionDetails['plan_name'] }}</strong><br>
                Vigencia: <strong>{{ $subscriptionDetails['start_date'] }}</strong> a <strong>{{ $subscriptionDetails['end_date'] }}</strong>
            </p>

            @if(!empty($subscriptionActivation))
                <div>
                    <h3>Revista incluida por suscripción</h3>
                    <p class="chip">Clave: {{ $subscriptionActivation['activation_key'] }}</p>
                    <div style="margin-top:6px;">
                        <a class="button btn-pc" href="{{ $subscriptionActivation['flipbook_pc_path'] }}">Descargar para PC</a>
                        <a class="button btn-usb" href="{{ $subscriptionActivation['flipbook_usb_path'] }}">Descargar para USB</a>
                    </div>
                </div>
            @endif

            <hr class="hr"/>
        @endif

        {{-- Sección Revistas compradas (si aplica) --}}
        @if(!empty($magazineActivations))
            <h2>Tus revistas electrónicas</h2>
            @foreach ($magazineActivations as $m)
                <div style="margin-bottom:12px;">
                    <h3 style="margin:0 0 4px 0;">{{ $m['flipbook_title'] }}</h3>
                    <span class="chip">Clave: {{ $m['activation_key'] }}</span>
                    <div style="margin-top:6px;">
                        <a class="button btn-pc" href="{{ $m['flipbook_pc_path'] }}">Descargar para PC</a>
                        <a class="button btn-usb" href="{{ $m['flipbook_usb_path'] }}">Descargar para USB</a>
                    </div>
                </div>
            @endforeach
        @endif

        <p style="margin-top:16px;">
            ¿Dudas con tu acceso? Responde este correo o visita el portal.
        </p>
    </div>

    <div class="footer">
        PAF — © {{ date('Y') }} · Este correo contiene tus accesos y recibo.
    </div>
</div>

</body>
</html>

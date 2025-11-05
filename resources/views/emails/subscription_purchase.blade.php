<!DOCTYPE html>
<html>
<head>
<img src="{{ $trackingUrl }}?email={{ urlencode($email) }}&id={{ $emailId }}" width="1" height="1" style="display:none;">

    <meta charset="UTF-8">
    <title>Suscripción Adquirida</title>
    <style>
        .button {
            display: inline-block;
            padding: 10px 20px;
            font-size: 16px;
            color: white;
            text-decoration: none;
            border-radius: 5px;
            margin: 5px;
        }
        .pc-button { background-color: #007bff; }
        .usb-button { background-color: #28a745; }
    </style> 
</head>
<body>
    <h1>¡Gracias por tu compra, {{ $user->name }}!</h1>

    <p>Has adquirido la suscripción: <strong>{{ $subscriptionDetails['plan_name'] }}</strong></p>
    <p>
        Vigencia desde <strong>{{ $subscriptionDetails['start_date'] }}</strong> 
        hasta <strong>{{ $subscriptionDetails['end_date'] }}</strong>.
    </p>

    @if($activationKey)
        <h3>Revista Electrónica Asignada</h3>
        <p>Tu suscripción incluye acceso a la revista más reciente:</p>
        <ul>
            <li><strong>Título:</strong> {{ $activationKey['flipbook_title'] }}</li>
            <li><strong>Clave de Activación:</strong> {{ $activationKey['activation_key'] }}</li>
        </ul>
        <p><strong>Descargar revista electrónica:</strong></p>
        <a href="{{ $activationKey['flipbook_pc_path'] }}" class="button pc-button">Descargar para PC</a>
        <a href="{{ $activationKey['flipbook_usb_path'] }}" class="button usb-button">Descargar para USB</a>
    @endif

    <p>¡Gracias por usar nuestro portal!</p>
</body>
</html>

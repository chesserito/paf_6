<!DOCTYPE html>
<html>
<head>
<img src="{{ $trackingUrl }}?email={{ urlencode($email) }}&id={{ $emailId }}" width="1" height="1" style="display:none;">




    <meta charset="UTF-8">
    <title>Suscripción asignada</title>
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
        .pc-button { background-color: #007bff; } /* Azul */
        .usb-button { background-color: #28a745; } /* Verde */
    </style>
</head>
<body>
    <h1>¡Hola, {{ $user->name }}!</h1>

    @if($isNewUser && $password)
        <p>Se ha creado tu cuenta con las siguientes credenciales:</p>
        <ul>
            <li>Usuario: <strong>{{ $user->email }}</strong></li>
            <li>Contraseña: <strong>{{ $password }}</strong></li>
        </ul>
    @endif

    <p>Se te ha asignado la suscripción: <strong>{{ $subscription->subscriptionPlan->name }}</strong></p>
    <p>
        Vigencia desde <strong>{{ $subscription->start_date }}</strong> 
        hasta <strong>{{ $subscription->end_date }}</strong>.
    </p>

    @if($activationKey)
        <h3>Revista electrónica asignada</h3>
        <p>Te hemos asignado la revista electrónica más reciente con la siguiente clave de activación:</p>
        <ul>
            <li><strong>Título:</strong> {{ $activationKey['flipbook_title'] }}</li>
            <li><strong>Clave:</strong> {{ $activationKey['activation_key'] }}</li>
        </ul>

        <!-- Botones de descarga -->
        <p><strong>Descargar revista electrónica:</strong></p>
        <a href="{{ $activationKey['flipbook_pc_path'] }}" class="button pc-button">Descargar para PC</a>
        <a href="{{ $activationKey['flipbook_usb_path'] }}" class="button usb-button">Descargar para USB</a>
    @endif

    <p>¡Gracias por usar nuestro portal!</p>
</body>
</html>

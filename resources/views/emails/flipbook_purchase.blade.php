<!DOCTYPE html>
<html>
<head>
<img src="{{ $trackingUrl }}?email={{ urlencode($email) }}&id={{ $emailId }}" width="1" height="1" style="display:none;">

    <meta charset="UTF-8">
    <title>Revistas Electrónicas Compradas</title>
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
    <p>Gracias por tu compra. Aquí tienes la información de las revistas electrónicas que adquiriste:</p>

    @foreach ($purchasedMagazines as $magazine)
        <div>
            <h3>{{ $magazine['flipbook_title'] }}</h3>
            <p><strong>Clave de Activación:</strong> {{ $magazine['activation_key'] }}</p>
            <p><strong>Descargas:</strong></p>
            <a href="{{ $magazine['flipbook_pc_path'] }}" class="button pc-button">Descargar para PC</a>
            <a href="{{ $magazine['flipbook_usb_path'] }}" class="button usb-button">Descargar para USB</a>
        </div>
        <hr>
    @endforeach

    <p>¡Esperamos que disfrutes tu compra!</p>
</body>
</html>

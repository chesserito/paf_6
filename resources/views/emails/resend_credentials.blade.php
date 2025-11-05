<!DOCTYPE html>
<html lang="es">
<head>
<img src="{{ $trackingUrl }}?email={{ urlencode($email) }}&id={{ $emailId }}" width="1" height="1" style="display:none;">


    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tus nuevas credenciales de acceso</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background-color: #f4f4f4;
            color: #333;
            line-height: 1.6;
            margin: 0;
            padding: 0;
        }
        .email-container {
            max-width: 600px;
            margin: 20px auto;
            background: #ffffff;
            padding: 20px;
            border-radius: 8px;
            box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        }
        .header {
            text-align: center;
            padding: 10px 0;
        }
        .header h1 {
            color: #0d6efd;
        }
        .content {
            margin-top: 20px;
        }
        .content p {
            margin: 10px 0;
        }
        .footer {
            margin-top: 20px;
            text-align: center;
            font-size: 0.9em;
            color: #666;
        }
        .btn {
            display: inline-block;
            background: #0d6efd;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: 5px;
            margin-top: 10px;
        }
    </style>
</head>
<body>
    <div class="email-container">
        <div class="header">
            <h1>Actualización de Credenciales</h1>
        </div>
        <div class="content">
            <p>Hola <strong>{{ $userName }}</strong>,</p>
            <p>Hemos generado una nueva contraseña para ti:</p>
            <ul>
                <li><strong>Usuario (Email):</strong> {{ $email }}</li>
                <li><strong>Nueva Contraseña:</strong> {{ $password }}</li>
            </ul>
            <p>Por seguridad, te recomendamos que cambies tu contraseña después de iniciar sesión.</p>

            <a href="{{ url('/') }}" class="btn">Ir al Portal</a>
        </div>
        <div class="footer">
            <p>PAF - Todos los derechos reservados © {{ date('Y') }}</p>
        </div>
    </div>
</body>
</html>

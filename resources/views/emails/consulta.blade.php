<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <title>Nueva Consulta Recibida</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            color: #333;
            background-color: #f9f9f9;
            padding: 20px;
        }

        .container {
            background-color: #fff;
            border-radius: 6px;
            box-shadow: 0 2px 4px rgba(0,0,0,0.1);
            padding: 30px;
            max-width: 600px;
            margin: auto;
        }

        h2 {
            color: #1f2937;
            margin-bottom: 20px;
        }

        p {
            margin-bottom: 10px;
        }

        .label {
            font-weight: bold;
            color: #374151;
        }

        .footer {
            margin-top: 30px;
            font-size: 0.9em;
            color: #6b7280;
            border-top: 1px solid #e5e7eb;
            padding-top: 15px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h2>📩 Nueva Consulta Recibida</h2>

        <p><span class="label">Nombre:</span> {{ $data['name'] }}</p>
        <p><span class="label">Teléfono:</span> {{ $data['phone'] }}</p>
        <p><span class="label">Email:</span> {{ $data['email'] }}</p>
        <p><span class="label">Tema:</span> {{ $data['subject'] }}</p>
        <p><span class="label">Pregunta:</span></p>
        <p>{{ $data['message'] }}</p>

        <div class="footer">
            Este mensaje fue generado automáticamente desde el portal de consultas de <strong>Revista PAF / Casia Creaciones</strong>.
        </div>
    </div>
</body>
</html>

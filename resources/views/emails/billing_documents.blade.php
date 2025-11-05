<!DOCTYPE html>
<html>
<head>
    <title>Solicitud de factura orden #{{ $data['order']->id ?? 'No especificada' }}</title>
</head>
<body>
    <h1>Solicitud de factura orden #{{ $data['order']->id ?? 'No especificada' }}</h1>

    <p>Usuario: {{ $data['user']->name }} ({{ $data['user']->email }})</p>

    @if ($data['order'])
        <h2>Detalles de la compra</h2>
        <p>Pedido #: {{ $data['order']->id }}</p>
        <p>Fecha: {{ $data['order']->created_at->format('d/m/Y') }}</p>
        <p>Total pagado: ${{ number_format($data['order']->total_paid, 2) }}</p>

        <h3>Productos adquiridos:</h3>
        <ul>
            @foreach ($data['order']->purchasableItems as $item)
                <li>{{ $item->title ?? $item->name }} (Cantidad: {{ $item->pivot->quantity ?? 1 }})</li>
            @endforeach
            @foreach ($data['order']->purchasableSubscriptionPlans as $plan)
                <li>{{ $plan->name }} (Cantidad: {{ $plan->pivot->quantity ?? 1 }})</li>
            @endforeach
        </ul>
    @else
        <p>Pedido seleccionado: No especificado</p>
    @endif

    <p>Se adjunta la constancia de situación fiscal.</p>
</body>
</html>

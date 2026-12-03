<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <title>Mi lista de compras</title>
    <style>
        @page { margin: 28px 30px 44px; }
        * { box-sizing: border-box; }
        body { color: #263238; font-family: DejaVu Sans, sans-serif; font-size: 9px; line-height: 1.4; }
        h1 { color: #174d3b; font-size: 21px; margin: 3px 0; }
        h2 { border-bottom: 1px solid #a9c7bc; color: #174d3b; font-size: 12px; margin: 17px 0 7px; padding-bottom: 4px; }
        h3 { color: #174d3b; font-size: 10px; margin: 10px 0 4px; }
        .head { border-bottom: 3px solid #2f8066; padding-bottom: 11px; }
        .brand { color: #2f8066; font-size: 9px; font-weight: bold; letter-spacing: 1.2px; margin-bottom: 5px; text-transform: uppercase; }
        .eyebrow { color: #607d75; font-size: 8px; letter-spacing: .6px; text-transform: uppercase; }
        .right { float: right; text-align: right; }
        .clear { clear: both; }
        .box { background: #f2f7f5; border: 1px solid #d7e5df; margin: 8px 0; padding: 9px; }
        .grid { border-collapse: collapse; width: 100%; }
        .grid th, .grid td { border: 1px solid #d9e1de; padding: 6px; vertical-align: top; }
        .grid th { background: #e8f1ed; color: #174d3b; text-align: left; }
        .grid td.amount { text-align: right; white-space: nowrap; }
        .category { page-break-inside: avoid; }
        .tag { background: #e8f1ed; border-radius: 8px; color: #174d3b; display: inline-block; margin: 1px; padding: 2px 6px; }
        .muted { color: #78908a; }
        .footer { border-top: 1px solid #aaa; bottom: -30px; color: #78908a; font-size: 7px; left: 0; padding-top: 7px; position: fixed; right: 0; }
        .footer b { color: #2f8066; }
    </style>
</head>
<body>
@php
    $nombre = trim(implode(' ', array_filter([$paciente->nombres, $paciente->apellido_paterno, $paciente->apellido_materno])));
    $fmt = fn ($valor) => number_format((float) $valor, 2, ',', '.');
@endphp

<div class="head">
    <div class="right"><span class="eyebrow">Documento personal</span><br><b>{{ $fechaDescarga->format('d/m/Y H:i') }}</b><br><span class="muted">Preparación semanal</span></div>
    <div class="brand">● Almendra Nutrición</div>
    <div class="eyebrow">ORGANIZA TUS COMPRAS CON ANTICIPACIÓN</div>
    <h1>Mi lista de compras</h1>
    <span class="muted">Ingredientes consolidados para tu planificación alimentaria</span>
    <div class="clear"></div>
</div>

<h2>Información del plan</h2>
<table class="grid">
    <tr><th>Paciente</th><th>Plan alimentario</th><th>Periodo</th><th>Nutricionista</th></tr>
    <tr><td>{{ $nombre }}</td><td>{{ $plan->nombre }}</td><td>{{ $plan->fecha_inicio?->format('d/m/Y') ?? 'Por definir' }} al {{ $plan->fecha_fin?->format('d/m/Y') ?? 'Por definir' }}</td><td>{{ $plan->nutricionista?->name ?? 'Equipo de nutrición' }}</td></tr>
</table>

<div class="box">Esta lista reúne los ingredientes de todas las comidas del plan. Revisa las cantidades antes de comprar y ajusta únicamente con orientación de tu nutricionista.</div>

<h2>Resumen</h2>
<span class="tag">{{ $listaCompras['resumen']['total_items'] }} productos</span>
<span class="tag">{{ $listaCompras['resumen']['total_categorias'] }} categorías</span>

<h2>Ingredientes por categoría</h2>
@forelse($listaCompras['categorias'] as $categoria)
    <div class="category">
        <h3>{{ ucfirst($categoria['nombre']) }}</h3>
        <table class="grid">
            <tr><th>Ingrediente</th><th>Cantidad</th><th>Unidad</th><th>Usado en</th></tr>
            @foreach($categoria['items'] as $item)
                <tr>
                    <td>{{ $item['nombre'] }}</td>
                    <td class="amount">{{ $fmt($item['cantidad']) }}</td>
                    <td>{{ $item['unidad'] }}</td>
                    <td>{{ implode(', ', $item['usado_en'] ?? []) }}</td>
                </tr>
            @endforeach
        </table>
    </div>
@empty
    <p>Sin ingredientes registrados en la lista de compras.</p>
@endforelse

@if(!empty($listaCompras['indicaciones_manuales']))
    <h2>Indicaciones adicionales</h2>
    <table class="grid">
        <tr><th>Indicación</th><th>Cantidad</th><th>Detalle</th></tr>
        @foreach($listaCompras['indicaciones_manuales'] as $item)
            <tr><td>{{ $item['nombre'] }}</td><td>{{ $fmt($item['cantidad']) }} {{ $item['unidad'] }}</td><td>{{ $item['observaciones'] ?: 'Sin observaciones.' }}</td></tr>
        @endforeach
    </table>
@endif

<div class="footer"><b>Almendra Nutrición</b> · Lista generada a partir del plan alimentario registrado. Confirma cualquier cambio con tu nutricionista.</div>
</body>
</html>

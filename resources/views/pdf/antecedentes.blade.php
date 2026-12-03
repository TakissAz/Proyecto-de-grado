<!DOCTYPE html><html lang="es"><head><meta charset="UTF-8"><title>Antecedentes endocrino-metabólicos</title>
<style>
@page{margin:28px 34px}
body{font-family:DejaVu Sans,sans-serif;color:#243632;font-size:9.5px;line-height:1.45}
.brand{color:#176b5b;font-size:9px;font-weight:bold;letter-spacing:1.2px}
.header{border-bottom:3px solid #1f8a70;padding-bottom:12px}
.header h1{font-size:20px;margin:4px 0;color:#123d35}
.meta{color:#657a75}
.hero{margin:14px 0;padding:12px 14px;background:#eaf7f3;border-radius:8px}
.hero .label{font-size:8px;text-transform:uppercase;color:#667b76}
.hero strong{font-size:15px;color:#176b5b}
h2{font-size:12px;color:#176b5b;border-bottom:1px solid #b9d8d0;padding-bottom:4px;margin:15px 0 7px}
table{width:100%;border-collapse:collapse;margin:5px 0}
td,th{border:1px solid #d6e2df;padding:5px 6px;text-align:left;font-size:8.5px;vertical-align:top}
th{background:#f2f7f5;color:#365d54}
.label{font-size:8px;text-transform:uppercase;color:#667b76}
.stats td{width:25%;text-align:center;background:#f7fbfa}
.stats .num{font-size:16px;font-weight:bold;color:#176b5b}
.chip{display:inline-block;padding:2px 6px;border-radius:8px;font-size:7.5px;font-weight:bold;background:#fff2e0;color:#b45d00;margin:1px}
.chip-red{background:#fde3e0;color:#c0392b}
.chip-purple{background:#f3e3fa;color:#8e2fbf}
.chip-blue{background:#e3eefa;color:#2f66bf}
.chip-green{background:#e3f5e0;color:#1e7a2e}
.filtro{display:inline-block;padding:3px 8px;background:#fff;border:1px solid #80bcae;border-radius:10px;font-size:8px;margin-right:5px}
.footer{position:fixed;bottom:-15px;left:0;right:0;text-align:center;color:#78908a;font-size:8px}
.note{padding:9px;background:#fff8df;border:1px solid #e3cb75;border-radius:6px;margin-top:14px}
.sub{color:#657a75;font-size:8px}
.charts{width:100%;border-collapse:separate;border-spacing:6px}.charts td{width:33.33%;border:1px solid #d6e2df;background:#fbfcfc;padding:8px}.bar-row{margin:8px 0}.bar-head{font-size:8px}.bar-value{float:right;font-weight:bold;color:#315f53}.track{height:8px;margin-top:3px;background:#e8eeec;border-radius:4px;overflow:hidden}.fill{height:8px;border-radius:4px;background:#d87535}.fill.red{background:#ca4b42}.fill.purple{background:#8d55b5}.fill.blue{background:#3e7ebd}.current{margin:4px 0;padding:6px;border-left:3px solid #1f8a70;background:#f6faf8}.state-row{margin:5px 0;padding:5px 6px;border:1px solid #dde7e3;border-left:4px solid #9aaba6;background:#f8faf9}.state-row.present{border-left-color:#c34f45;background:#fff5f3}.state-name{font-weight:bold}.state-value{float:right;font-size:7px;font-weight:bold;text-transform:uppercase;color:#71837e}.state-row.present .state-value{color:#b13e35}.frequency-help{font-size:6.8px;color:#738680;margin-top:2px}.yes{color:#a84338}.no{color:#2c7b59}.clear{clear:both}
</style></head><body>

<div class="header">
    <div class="brand">HISTORIA CLÍNICA · SALUD ENDOCRINA</div>
    <h1>Reporte de antecedentes endocrino-metabólicos</h1>
    <div class="meta">Documento clínico · Generado {{ $fechaGeneracion->format('d/m/Y H:i') }}</div>
</div>

<div class="hero">
    <div class="label">Paciente</div>
    <strong>{{ $nombrePaciente ?: 'Sin nombre' }}</strong>
    <div>CI: {{ $paciente->ci ?: 'N/D' }} · Edad: {{ $paciente->fecha_nacimiento?->age ?? 'N/D' }} años</div>
</div>

@if(($filtros['condicion'] ?? false) || ($filtros['desde'] ?? false) || ($filtros['hasta'] ?? false))
<h2>Filtros aplicados</h2>
<div>
    @if($filtros['condicion'] ?? false)<span class="filtro">Condición: {{ str_replace('_', ' ', $filtros['condicion']) }}</span>@endif
    @if($filtros['desde'] ?? false)<span class="filtro">Desde: {{ $filtros['desde'] }}</span>@endif
    @if($filtros['hasta'] ?? false)<span class="filtro">Hasta: {{ $filtros['hasta'] }}</span>@endif
</div>
@endif

<h2>Resumen estadístico</h2>
<table class="stats">
    <tr>
        <td><div class="num">{{ $stats['total'] }}</div><div class="label">Registros</div></td>
        <td><div class="num">{{ $stats['con_personales'] }}</div><div class="label">Con antec. personales</div></td>
        <td><div class="num">{{ $stats['con_familiares'] }}</div><div class="label">Con antec. familiares</div></td>
        <td><div class="num">{{ $stats['con_medicacion'] }}</div><div class="label">Con medicación</div></td>
    </tr>
</table>

@if($registroActual)
<h2>Perfil clínico actual</h2>
<table class="charts"><tr>
@foreach($perfilActual as $grupo => $activos)
<td>
    <span class="label">{{ $grupo }}</span>
    @forelse($activos as $nombre)
        <div class="current"><b class="yes">Sí</b> · {{ $nombre }}</div>
    @empty
        <div class="current"><b class="no">No</b> · Sin elementos activos</div>
    @endforelse
</td>
@endforeach
</tr></table>

<h2>{{ $stats['total'] === 1 ? 'Estado del control incluido' : 'Frecuencia a través de los controles' }}</h2>
<table class="charts"><tr>
@foreach($frecuencias->groupBy('grupo') as $grupo=>$items)
<td>
    <span class="label">{{ $grupo }}</span>
    @foreach($items as $dato)
        @if($stats['total'] === 1)
            <div class="state-row {{ $dato['cantidad'] ? 'present' : '' }}"><span class="state-value">{{ $dato['cantidad'] ? 'Presente' : 'Ausente' }}</span><span class="state-name">{{ $dato['nombre'] }}</span><div class="clear"></div></div>
        @else
            <div class="bar-row">
                <div class="bar-head">{{ $dato['nombre'] }}<span class="bar-value">{{ $dato['cantidad'] }} de {{ $stats['total'] }} · {{ $dato['porcentaje'] }}%</span></div>
                <div class="clear"></div>
                <div class="track"><div class="fill {{ $dato['color'] }}" style="width:{{ $dato['porcentaje'] }}%"></div></div>
                <div class="frequency-help">Frecuencia en registros incluidos</div>
            </div>
        @endif
    @endforeach
</td>
@endforeach
</tr></table>
<div class="sub">{{ $stats['total'] === 1 ? 'Los datos binarios se muestran como presente o ausente; no se representan como una barra porcentual.' : 'Las barras muestran la frecuencia de registro y no representan intensidad ni gravedad clínica.' }}</div>
@endif

<h2>Registros cronológicos ({{ $registros->count() }})</h2>
@if($registros->isEmpty())
    <p style="color:#657a75;font-style:italic">No se encontraron registros con los filtros seleccionados.</p>
@else
<table>
    <thead>
        <tr>
            <th style="width:70px">Fecha</th>
            <th>Antecedentes personales</th>
            <th>Antecedentes familiares</th>
            <th>Medicación</th>
        </tr>
    </thead>
    <tbody>
        @foreach($registros as $r)
        @php
            $personales = collect([
                $r->diabetes_personal ? 'Diabetes' : null,
                $r->hipertension_personal ? 'Hipertensión' : null,
                $r->dislipidemia_personal ? 'Dislipidemia' : null,
                $r->enfermedad_tiroidea ? 'Enf. tiroidea' : null,
                $r->hiperprolactinemia_previa ? 'Hiperprolactinemia' : null,
            ])->filter();
            $familiares = collect([
                $r->diabetes_familiar ? 'Diabetes' : null,
                $r->hipertension_familiar ? 'Hipertensión' : null,
                $r->dislipidemia_familiar ? 'Dislipidemia' : null,
            ])->filter();
            $meds = collect([
                $r->uso_metformina ? 'Metformina' : null,
                $r->uso_anticonceptivos ? 'Anticonceptivos' : null,
                $r->uso_corticoides ? 'Corticoides' : null,
            ])->filter();
        @endphp
        <tr>
            <td>{{ $r->created_at?->format('d/m/Y') ?? '—' }}</td>
            <td>
                @forelse($personales as $p)<span class="chip chip-red">{{ $p }}</span>@empty<span class="chip chip-green">Sin datos</span>@endforelse
                @if(is_array($r->antecedentes_personales_detalle))
                    @foreach($r->antecedentes_personales_detalle as $d)
                        <div class="sub">• {{ $d['antecedente'] ?? '' }}@if(!empty($d['estado'])) ({{ $d['estado'] }})@endif</div>
                    @endforeach
                @endif
            </td>
            <td>
                @forelse($familiares as $f)<span class="chip chip-purple">{{ $f }}</span>@empty<span class="chip chip-green">Sin datos</span>@endforelse
                @if(is_array($r->antecedentes_familiares_detalle))
                    @foreach($r->antecedentes_familiares_detalle as $d)
                        <div class="sub">• {{ $d['antecedente'] ?? '' }}@if(!empty($d['parentesco'])) ({{ $d['parentesco'] }})@endif</div>
                    @endforeach
                @endif
            </td>
            <td>
                @forelse($meds as $m)<span class="chip chip-blue">{{ $m }}</span>@empty<span class="chip chip-green">Sin datos</span>@endforelse
                @if(is_array($r->medicamentos_detalle))
                    @foreach($r->medicamentos_detalle as $d)
                        <div class="sub">• {{ $d['nombre'] ?? '' }}@if(!empty($d['dosis'])) — {{ $d['dosis'] }}@endif</div>
                    @endforeach
                @endif
                @if($r->otros_medicamentos)<div class="sub">Otros: {{ $r->otros_medicamentos }}</div>@endif
            </td>
        </tr>
        @if($r->observaciones)
        <tr>
            <td colspan="4" style="background:#fafcfb;color:#657a75;font-style:italic">Obs.: {{ $r->observaciones }}</td>
        </tr>
        @endif
        @endforeach
    </tbody>
</table>
@endif

<div class="footer">Reporte confidencial · Antecedentes de {{ $nombrePaciente }} · Interpretación a cargo del profesional tratante</div>
</body></html>

<!DOCTYPE html>
<html lang="es">
<head>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8"/>
    <title>Ficha del paciente</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #111; }
        h1 { font-size: 16px; margin: 0 0 2px; }
        h2 { font-size: 11.5px; border-bottom: 1px solid #888; padding-bottom: 2px; margin: 14px 0 6px; }
        table { width: 100%; border-collapse: collapse; }
        th, td { text-align: left; vertical-align: top; padding: 3px 4px; border-bottom: 1px solid #ddd; }
        th { background: #f0f0f0; }
        .muted { color: #555; }
        .atencion { margin-bottom: 10px; page-break-inside: avoid; }
        .confidencial { margin-top: 18px; font-size: 8px; color: #555; border-top: 1px solid #999; padding-top: 4px; }
    </style>
</head>
<body>
    <h1>{{ $paciente->nombres }} {{ $paciente->apellidos }}</h1>
    <div class="muted">
        RUT {{ $paciente->rut }} · {{ $paciente->fecha_nacimiento->age }} años ·
        {{ $paciente->activo ? 'Paciente activo' : 'Paciente inactivo' }}
    </div>

    <h2>Datos del paciente</h2>
    <table>
        <tr><th style="width: 25%">Fecha de nacimiento</th><td>{{ $paciente->fecha_nacimiento->format('d-m-Y') }}</td></tr>
        <tr><th>Previsión</th><td>{{ $paciente->prevision ?? '—' }}</td></tr>
        <tr><th>Teléfono</th><td>{{ $paciente->telefono ?? '—' }}</td></tr>
        <tr><th>Correo electrónico</th><td>{{ $paciente->correo ?? '—' }}</td></tr>
    </table>

    <h2>Antecedentes de salud</h2>
    @if ($paciente->condicionesPrevias->isEmpty())
        <div class="muted">Sin antecedentes registrados.</div>
    @else
        <table>
            @foreach ($paciente->condicionesPrevias as $c)
                <tr><th style="width: 25%">{{ $c->tipo }}</th><td>{{ $c->descripcion }}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Odontograma (piezas con cambios)</h2>
    @php
        $conCambios = array_filter($odontograma, fn ($estado) => $estado !== 'Sano');
        ksort($conCambios);
    @endphp
    @if (empty($conCambios))
        <div class="muted">Sin cambios registrados.</div>
    @else
        <table>
            @foreach ($conCambios as $pieza => $estado)
                <tr><th style="width: 25%">Pieza {{ $pieza }}</th><td>{{ $estado }}</td></tr>
            @endforeach
        </table>
    @endif

    <h2>Historial de atenciones ({{ $paciente->atenciones->count() }})</h2>
    @forelse ($paciente->atenciones as $a)
        <div class="atencion">
            <table>
                <tr>
                    <th style="width: 25%">{{ $a->fecha_atencion->format('d-m-Y H:i') }}</th>
                    <th>{{ $a->tipoAtencion->nombre }} — {{ $a->motivo }}</th>
                </tr>
                @if ($a->dolor_actual)
                    <tr><td class="muted">Dolor actual</td><td>{{ $a->dolor_actual }}</td></tr>
                @endif
                @if ($a->observaciones)
                    <tr><td class="muted">Observaciones</td><td>{{ $a->observaciones }}</td></tr>
                @endif
                @if ($a->proximo_control)
                    <tr><td class="muted">Próximo control</td><td>{{ $a->proximo_control->format('d-m-Y') }}</td></tr>
                @endif
                @foreach ($a->diagnosticos as $d)
                    <tr><td class="muted">Diagnóstico</td><td>{{ $d->descripcion }}</td></tr>
                @endforeach
                @foreach ($a->tratamientos as $t)
                    <tr>
                        <td class="muted">Tratamiento</td>
                        <td>Pieza {{ $t->pieza_dental }}: {{ $t->descripcion }} ({{ $t->estado }})</td>
                    </tr>
                @endforeach
            </table>
        </div>
    @empty
        <div class="muted">Este paciente aún no tiene atenciones registradas.</div>
    @endforelse

    <h2>Radiografías y fotos</h2>
    @if ($paciente->archivosAdjuntos->isEmpty())
        <div class="muted">Sin archivos adjuntos.</div>
    @else
        <div class="muted">Este documento no incluye las imágenes; quedan guardadas en el sistema.</div>
        <ul>
            @foreach ($paciente->archivosAdjuntos as $archivo)
                <li>{{ $archivo->tipo }} · {{ $archivo->nombre_archivo }}</li>
            @endforeach
        </ul>
    @endif

    <div class="confidencial">
        Documento confidencial: contiene información de salud del paciente.
        Generado el {{ now()->format('d-m-Y H:i') }} por {{ $generadoPor }}.
    </div>
</body>
</html>

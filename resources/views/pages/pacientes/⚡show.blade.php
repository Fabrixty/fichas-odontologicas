<?php

use App\Models\Paciente;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Ficha del paciente')] class extends Component {
    // Solo se guarda el número del paciente; los datos se leen en cada visita.
    #[Locked]
    public int $pacienteId;

    public function mount(Paciente $paciente): void
    {
        Gate::authorize('view', $paciente);

        $this->pacienteId = $paciente->id;
    }

    /** Radiografías y fotos de todas las atenciones, de la más reciente a la más antigua. */
    #[Computed]
    public function archivos()
    {
        return Paciente::findOrFail($this->pacienteId)
            ->archivosAdjuntos()
            ->with('atencion:id,fecha_atencion')
            ->orderByDesc('subido_en')
            ->get();
    }

    /** Elimina un archivo adjunto (queda anotado en la bitácora). */
    public function eliminarArchivo(int $id): void
    {
        $paciente = Paciente::findOrFail($this->pacienteId);
        Gate::authorize('update', $paciente);

        $archivo = $paciente->archivosAdjuntos()->whereKey($id)->firstOrFail();

        Storage::disk('local')->delete('adjuntos/' . $paciente->id . '/' . basename($archivo->ruta));
        $archivo->delete();

        unset($this->archivos);

        session()->now('status', 'Archivo eliminado.');
    }

    /**
     * Desactiva o vuelve a activar al paciente. No se borra nada: la ficha
     * se conserva y el cambio queda anotado en la bitácora.
     */
    public function alternarActivo(): void
    {
        $paciente = Paciente::findOrFail($this->pacienteId);
        Gate::authorize('update', $paciente);

        $paciente->activo = ! $paciente->activo;
        $paciente->save();

        unset($this->paciente);

        session()->now('status', $paciente->activo ? 'Paciente activado.' : 'Paciente desactivado.');
    }

    /**
     * Ficha completa en una sola vista (RF-09): datos, condiciones previas
     * y todas las atenciones con sus diagnósticos y tratamientos.
     * Los campos cifrados se descifran automáticamente al leerlos.
     */
    #[Computed]
    public function paciente(): Paciente
    {
        return Paciente::with([
            'condicionesPrevias',
            'atenciones' => fn ($q) => $q->orderByDesc('fecha_atencion'),
            'atenciones.tipoAtencion',
            'atenciones.diagnosticos',
            'atenciones.tratamientos',
        ])->findOrFail($this->pacienteId);
    }
}; ?>

<section class="w-full">
    @php
        $paciente = $this->paciente;
        $telefonoNumerico = preg_replace('/\D/', '', (string) $paciente->telefono);
        $odontograma = $paciente->odontogramaActual();
        $archivos = $this->archivos;
    @endphp

    <div class="flex w-full flex-col gap-6">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <flux:button :href="route('pacientes.index')" icon="arrow-left" variant="ghost" size="sm" wire:navigate>
                Volver al listado
            </flux:button>

            @can('update', $paciente)
                <div class="flex flex-wrap items-center gap-2">
                    <flux:button :href="route('atenciones.create', $paciente)" icon="plus" variant="primary" size="sm" wire:navigate>
                        Registrar atención
                    </flux:button>
                    {{-- Descargas: enlaces normales, sin recarga parcial de la página. --}}
                    <flux:button :href="route('pacientes.exportar.pdf', $paciente)" icon="arrow-down-tray" size="sm">
                        PDF
                    </flux:button>
                    <flux:button :href="route('pacientes.exportar.excel', $paciente)" icon="arrow-down-tray" size="sm">
                        Excel
                    </flux:button>
                    <flux:button :href="route('pacientes.edit', $paciente)" icon="pencil-square" size="sm" wire:navigate>
                        Editar
                    </flux:button>
                    <flux:button
                        wire:click="alternarActivo"
                        wire:confirm="{{ $paciente->activo ? '¿Desactivar a este paciente? Su ficha no se borra.' : '¿Activar de nuevo a este paciente?' }}"
                        size="sm">
                        {{ $paciente->activo ? 'Desactivar' : 'Activar' }}
                    </flux:button>
                </div>
            @endcan
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-700 dark:bg-green-950 dark:text-green-200">
                {{ session('status') }}
            </div>
        @endif

        <div class="flex flex-col gap-1">
            <div class="flex flex-wrap items-center gap-2">
                <flux:heading size="xl" level="1">{{ $paciente->nombres }} {{ $paciente->apellidos }}</flux:heading>
                @unless ($paciente->activo)
                    <flux:badge color="zinc" size="sm">Inactivo</flux:badge>
                @endunless
            </div>
            <flux:text>RUT {{ $paciente->rut }} · {{ $paciente->fecha_nacimiento->age }} años</flux:text>
        </div>

        {{-- Datos de contacto --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading level="2" class="mb-3">Datos del paciente</flux:heading>
            <dl class="grid gap-3 text-sm sm:grid-cols-2">
                <div>
                    <dt class="text-zinc-500">Fecha de nacimiento</dt>
                    <dd>{{ $paciente->fecha_nacimiento->format('d-m-Y') }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500">Previsión</dt>
                    <dd>{{ $paciente->prevision ?? '—' }}</dd>
                </div>
                <div>
                    <dt class="text-zinc-500">Teléfono</dt>
                    <dd class="flex flex-wrap items-center gap-3">
                        <span>{{ $paciente->telefono ?? '—' }}</span>
                        @if ($telefonoNumerico)
                            {{-- Abre WhatsApp en otra pestaña; el sistema no envía mensajes. --}}
                            <a href="https://wa.me/{{ $telefonoNumerico }}" target="_blank" rel="noopener noreferrer"
                               class="text-sm underline">
                                Abrir WhatsApp
                            </a>
                        @endif
                    </dd>
                </div>
                <div>
                    <dt class="text-zinc-500">Correo electrónico</dt>
                    <dd>{{ $paciente->correo ?? '—' }}</dd>
                </div>
            </dl>
        </div>

        {{-- Condiciones previas --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading level="2" class="mb-3">Antecedentes de salud</flux:heading>
            @forelse ($paciente->condicionesPrevias as $condicion)
                <p class="text-sm" wire:key="condicion-{{ $condicion->id }}">
                    <span class="font-medium">{{ $condicion->tipo }}:</span>
                    {{ $condicion->descripcion }}
                </p>
            @empty
                <flux:text>Sin antecedentes registrados.</flux:text>
            @endforelse
        </div>

        {{-- Odontograma actual --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading level="2" class="mb-3">Odontograma</flux:heading>
            <x-odontograma :estados="$odontograma" />
            @if (empty($odontograma))
                <flux:text class="mt-3">Aún no se registran cambios en el odontograma de este paciente.</flux:text>
            @endif
        </div>

        {{-- Radiografías y fotos --}}
        <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
            <flux:heading level="2" class="mb-3">Radiografías y fotos ({{ $archivos->count() }})</flux:heading>

            @if ($archivos->isEmpty())
                <flux:text>Este paciente no tiene archivos adjuntos.</flux:text>
            @else
                <div class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4">
                    @foreach ($archivos as $archivo)
                        <figure class="flex flex-col gap-1" wire:key="archivo-{{ $archivo->id }}">
                            <a href="{{ route('adjuntos.ver', $archivo) }}" target="_blank" rel="noopener noreferrer">
                                <img src="{{ route('adjuntos.ver', $archivo) }}" loading="lazy"
                                     alt="{{ $archivo->tipo }}: {{ $archivo->nombre_archivo }}"
                                     class="aspect-square w-full rounded-lg border border-zinc-200 object-cover dark:border-zinc-700">
                            </a>
                            <figcaption class="text-xs text-zinc-500">
                                {{ $archivo->tipo }} · {{ $archivo->atencion->fecha_atencion->format('d-m-Y') }}
                            </figcaption>
                            @can('update', $paciente)
                                <button type="button" wire:click="eliminarArchivo({{ $archivo->id }})"
                                        wire:confirm="¿Eliminar este archivo? No se puede deshacer."
                                        class="text-start text-xs text-red-500 underline">
                                    Eliminar
                                </button>
                            @endcan
                        </figure>
                    @endforeach
                </div>
            @endif
        </div>

        {{-- Historial de atenciones --}}
        <div class="flex flex-col gap-4">
            <flux:heading level="2">Historial de atenciones ({{ $paciente->atenciones->count() }})</flux:heading>

            @forelse ($paciente->atenciones as $atencion)
                <div class="rounded-xl border border-zinc-200 p-5 dark:border-zinc-700" wire:key="atencion-{{ $atencion->id }}">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="font-medium">{{ $atencion->fecha_atencion->format('d-m-Y H:i') }}</span>
                            <flux:badge size="sm">{{ $atencion->tipoAtencion->nombre }}</flux:badge>
                        </div>

                        @can('update', $paciente)
                            <flux:button :href="route('atenciones.edit', ['paciente' => $paciente, 'atencion' => $atencion])"
                                         icon="pencil-square" variant="ghost" size="sm" wire:navigate>
                                Editar
                            </flux:button>
                        @endcan
                    </div>

                    <dl class="mt-3 grid gap-2 text-sm">
                        <div>
                            <dt class="inline text-zinc-500">Motivo:</dt>
                            <dd class="inline">{{ $atencion->motivo }}</dd>
                        </div>
                        @if ($atencion->dolor_actual)
                            <div>
                                <dt class="inline text-zinc-500">Dolor actual:</dt>
                                <dd class="inline">{{ $atencion->dolor_actual }}</dd>
                            </div>
                        @endif
                        @if ($atencion->observaciones)
                            <div>
                                <dt class="inline text-zinc-500">Observaciones:</dt>
                                <dd class="inline">{{ $atencion->observaciones }}</dd>
                            </div>
                        @endif
                        @if ($atencion->fecha_ultima_atencion_previa)
                            <div>
                                <dt class="inline text-zinc-500">Última atención previa:</dt>
                                <dd class="inline">{{ $atencion->fecha_ultima_atencion_previa->format('d-m-Y') }}</dd>
                            </div>
                        @endif
                        @if ($atencion->proximo_control)
                            <div>
                                <dt class="inline text-zinc-500">Próximo control:</dt>
                                <dd class="inline">{{ $atencion->proximo_control->format('d-m-Y') }}</dd>
                            </div>
                        @endif
                    </dl>

                    @if ($atencion->diagnosticos->isNotEmpty())
                        <div class="mt-4">
                            <p class="mb-1 text-sm font-medium">Diagnósticos</p>
                            <ul class="list-inside list-disc text-sm">
                                @foreach ($atencion->diagnosticos as $diagnostico)
                                    <li wire:key="diagnostico-{{ $diagnostico->id }}">{{ $diagnostico->descripcion }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    @if ($atencion->tratamientos->isNotEmpty())
                        <div class="mt-4 overflow-x-auto">
                            <p class="mb-1 text-sm font-medium">Tratamientos</p>
                            <table class="min-w-full text-sm">
                                <thead class="text-left text-zinc-500">
                                    <tr>
                                        <th class="py-1 pe-4 font-normal">Pieza</th>
                                        <th class="py-1 pe-4 font-normal">Tratamiento</th>
                                        <th class="py-1 pe-4 font-normal">Estado</th>
                                        <th class="py-1 pe-4 font-normal">Inicio</th>
                                        <th class="py-1 font-normal">Término</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($atencion->tratamientos as $tratamiento)
                                        @php
                                            $color = match ($tratamiento->estado) {
                                                'Finalizado' => 'green',
                                                'En curso' => 'amber',
                                                default => 'zinc',
                                            };
                                        @endphp
                                        <tr wire:key="tratamiento-{{ $tratamiento->id }}">
                                            <td class="py-1 pe-4">{{ $tratamiento->pieza_dental }}</td>
                                            <td class="py-1 pe-4">{{ $tratamiento->descripcion }}</td>
                                            <td class="py-1 pe-4">
                                                <flux:badge :color="$color" size="sm">{{ $tratamiento->estado }}</flux:badge>
                                            </td>
                                            <td class="py-1 pe-4">{{ $tratamiento->fecha_inicio->format('d-m-Y') }}</td>
                                            <td class="py-1">{{ $tratamiento->fecha_termino?->format('d-m-Y') ?? '—' }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            @empty
                <flux:text>Este paciente aún no tiene atenciones registradas.</flux:text>
            @endforelse
        </div>
    </div>
</section>

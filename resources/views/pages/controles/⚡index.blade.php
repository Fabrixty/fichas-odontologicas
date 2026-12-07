<?php

use App\Models\Atencion;
use App\Models\Paciente;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Controles pendientes')] class extends Component {
    use WithPagination;

    // todos | vencidos | semana
    public string $filtro = 'todos';

    public function mount(): void
    {
        Gate::authorize('viewAny', Paciente::class);
    }

    public function updatedFiltro(): void
    {
        $this->resetPage();
    }

    private function base()
    {
        return Atencion::controlesPendientes();
    }

    #[Computed]
    public function resumen(): array
    {
        $hoy = today()->toDateString();
        $en7 = today()->addDays(7)->toDateString();

        return [
            'vencidos' => $this->base()->where('proximo_control', '<', $hoy)->count(),
            'semana' => $this->base()->whereBetween('proximo_control', [$hoy, $en7])->count(),
            'total' => $this->base()->count(),
        ];
    }

    #[Computed]
    public function controles()
    {
        $hoy = today()->toDateString();
        $en7 = today()->addDays(7)->toDateString();

        return $this->base()
            ->with(['paciente', 'tipoAtencion'])
            ->when($this->filtro === 'vencidos', fn ($q) => $q->where('proximo_control', '<', $hoy))
            ->when($this->filtro === 'semana', fn ($q) => $q->whereBetween('proximo_control', [$hoy, $en7]))
            ->orderBy('proximo_control')
            ->paginate(20);
    }
}; ?>

<section class="w-full">
    <div class="flex w-full flex-col gap-6">
        <div class="flex flex-col gap-1">
            <flux:heading size="xl" level="1">Controles pendientes</flux:heading>
            <flux:text>Pacientes cuyo último control agendado aún no se cumple, del más urgente al más lejano.</flux:text>
        </div>

        <div class="flex flex-wrap gap-2">
            <flux:button wire:click="$set('filtro', 'todos')" size="sm"
                :variant="$filtro === 'todos' ? 'primary' : 'filled'">
                Todos ({{ $this->resumen['total'] }})
            </flux:button>
            <flux:button wire:click="$set('filtro', 'vencidos')" size="sm"
                :variant="$filtro === 'vencidos' ? 'primary' : 'filled'">
                Vencidos ({{ $this->resumen['vencidos'] }})
            </flux:button>
            <flux:button wire:click="$set('filtro', 'semana')" size="sm"
                :variant="$filtro === 'semana' ? 'primary' : 'filled'">
                Próximos 7 días ({{ $this->resumen['semana'] }})
            </flux:button>
        </div>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 text-left text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 font-medium">Control</th>
                        <th class="px-4 py-3 font-medium">Paciente</th>
                        <th class="hidden px-4 py-3 font-medium md:table-cell">Última atención</th>
                        <th class="px-4 py-3 font-medium">Contacto</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->controles as $atencion)
                        @php
                            $paciente = $atencion->paciente;
                            $dias = (int) today()->diffInDays($atencion->proximo_control, false);
                            $telefono = preg_replace('/\D/', '', (string) $paciente->telefono);
                            $mensaje = 'Hola, le escribimos de la consulta dental para recordarle su control del '
                                . $atencion->proximo_control->format('d-m-Y') . '.';
                        @endphp
                        <tr wire:key="control-{{ $atencion->id }}">
                            <td class="px-4 py-3">
                                <div class="font-medium">{{ $atencion->proximo_control->format('d-m-Y') }}</div>
                                @if ($dias < 0)
                                    <flux:badge color="red" size="sm">Vencido hace {{ abs($dias) }} {{ abs($dias) === 1 ? 'día' : 'días' }}</flux:badge>
                                @elseif ($dias === 0)
                                    <flux:badge color="amber" size="sm">Hoy</flux:badge>
                                @else
                                    <flux:badge color="zinc" size="sm">En {{ $dias }} {{ $dias === 1 ? 'día' : 'días' }}</flux:badge>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                <a href="{{ route('pacientes.show', $paciente) }}" wire:navigate class="font-medium hover:underline">
                                    {{ $paciente->apellidos }}, {{ $paciente->nombres }}
                                </a>
                            </td>
                            <td class="hidden px-4 py-3 md:table-cell">
                                {{ $atencion->fecha_atencion->format('d-m-Y') }} · {{ $atencion->tipoAtencion->nombre }}
                            </td>
                            <td class="px-4 py-3">
                                @if ($telefono)
                                    {{-- Abre WhatsApp en otra pestaña con un recordatorio listo; el sistema no envía nada. --}}
                                    <a href="https://wa.me/{{ $telefono }}?text={{ rawurlencode($mensaje) }}"
                                       target="_blank" rel="noopener noreferrer" class="underline">
                                        Abrir WhatsApp
                                    </a>
                                @else
                                    <span class="text-zinc-500">Sin teléfono</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="4" class="px-4 py-8 text-center text-zinc-500">
                                No hay controles pendientes con este filtro.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $this->controles->links() }}
        </div>
    </div>
</section>

<?php

use App\Models\Paciente;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Pacientes')] class extends Component {
    use WithPagination;

    public string $buscar = '';

    public function mount(): void
    {
        Gate::authorize('viewAny', Paciente::class);
    }

    /**
     * Al cambiar el texto de búsqueda se vuelve a la primera página.
     */
    public function updatedBuscar(): void
    {
        $this->resetPage();
    }

    /**
     * Pacientes ordenados por apellido; se filtra por nombre o RUT (RF-10).
     * El teléfono y el correo están cifrados, por eso no se buscan en la base.
     */
    #[Computed]
    public function pacientes()
    {
        $texto = trim($this->buscar);

        return Paciente::query()
            ->withMax('atenciones', 'fecha_atencion')
            ->withMax('atenciones', 'proximo_control')
            ->when($texto !== '', function ($query) use ($texto) {
                $query->where(function ($q) use ($texto) {
                    $q->buscarPorNombre($texto)
                      ->orWhere('rut', 'like', "%{$texto}%");
                });
            })
            ->orderBy('apellidos')
            ->orderBy('nombres')
            ->paginate(15);
    }
}; ?>

<section class="w-full">
    <div class="flex w-full flex-col gap-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
                <flux:heading size="xl" level="1">Pacientes</flux:heading>
                <flux:text>{{ $this->pacientes->total() }} pacientes registrados con ese criterio.</flux:text>
            </div>

            @can('create', \App\Models\Paciente::class)
                <flux:button :href="route('pacientes.create')" icon="plus" variant="primary" wire:navigate>
                    Nuevo paciente
                </flux:button>
            @endcan
        </div>

        <div class="max-w-md">
            <flux:input
                wire:model.live.debounce.300ms="buscar"
                type="search"
                icon="magnifying-glass"
                placeholder="Buscar por nombre o RUT"
            />
        </div>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 text-left text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 font-medium">Paciente</th>
                        <th class="hidden px-4 py-3 font-medium sm:table-cell">RUT</th>
                        <th class="hidden px-4 py-3 font-medium md:table-cell">Previsión</th>
                        <th class="px-4 py-3 font-medium">Última atención</th>
                        <th class="px-4 py-3 font-medium">Próximo control</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->pacientes as $paciente)
                        <tr wire:key="paciente-{{ $paciente->id }}">
                            <td class="px-4 py-3">
                                <a href="{{ route('pacientes.show', $paciente) }}" wire:navigate class="font-medium hover:underline">
                                    {{ $paciente->apellidos }}, {{ $paciente->nombres }}
                                </a>
                                @unless ($paciente->activo)
                                    <flux:badge color="zinc" size="sm" class="ms-2">Inactivo</flux:badge>
                                @endunless
                            </td>
                            <td class="hidden px-4 py-3 sm:table-cell">{{ $paciente->rut }}</td>
                            <td class="hidden px-4 py-3 md:table-cell">{{ $paciente->prevision ?? '—' }}</td>
                            <td class="px-4 py-3">
                                {{ $paciente->atenciones_max_fecha_atencion
                                    ? \Illuminate\Support\Carbon::parse($paciente->atenciones_max_fecha_atencion)->format('d-m-Y')
                                    : '—' }}
                            </td>
                            <td class="px-4 py-3">
                                {{ $paciente->atenciones_max_proximo_control
                                    ? \Illuminate\Support\Carbon::parse($paciente->atenciones_max_proximo_control)->format('d-m-Y')
                                    : '—' }}
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-zinc-500">
                                No se encontraron pacientes.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $this->pacientes->links() }}
        </div>
    </div>
</section>

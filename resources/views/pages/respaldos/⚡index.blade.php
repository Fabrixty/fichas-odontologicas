<?php

use App\Models\Respaldo;
use App\Services\RespaldoService;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

new #[Title('Respaldos')] class extends Component {
    use WithPagination;

    public function mount(): void
    {
        Gate::authorize('viewAny', Respaldo::class);
    }

    /** RF-13: genera un respaldo completo de la base de datos. */
    public function generar(): void
    {
        Gate::authorize('create', Respaldo::class);

        $respaldo = app(RespaldoService::class)->generar(Auth::id());

        if ($respaldo->estado === 'Completado') {
            session()->now('status', 'Respaldo generado correctamente.');
        } else {
            session()->now('error', 'No se pudo generar el respaldo. Comprueba que MySQL esté encendido.');
        }

        unset($this->respaldos, $this->ultimo);
        $this->resetPage();
    }

    #[Computed]
    public function respaldos()
    {
        return Respaldo::with('usuario')->orderByDesc('fecha_hora')->orderByDesc('id')->paginate(10);
    }

    #[Computed]
    public function ultimo(): ?Respaldo
    {
        return app(RespaldoService::class)->ultimoExitoso();
    }

    #[Computed]
    public function pendiente(): bool
    {
        return app(RespaldoService::class)->pendiente($this->ultimo);
    }

    public function tamano(Respaldo $respaldo): string
    {
        $ruta = app(RespaldoService::class)->rutaCompleta($respaldo);

        return is_file($ruta) ? number_format(filesize($ruta) / 1024, 0, ',', '.') . ' KB' : '—';
    }
}; ?>

<section class="w-full">
    <div class="flex w-full flex-col gap-6">
        <div class="flex flex-wrap items-start justify-between gap-3">
            <div class="flex flex-col gap-1">
                <flux:heading size="xl" level="1">Respaldos</flux:heading>
                <flux:text>Copias completas de la base de datos de la consulta.</flux:text>
            </div>

            <flux:button wire:click="generar" wire:loading.attr="disabled" wire:target="generar"
                         icon="circle-stack" variant="primary">
                <span wire:loading.remove wire:target="generar">Generar respaldo ahora</span>
                <span wire:loading wire:target="generar">Generando...</span>
            </flux:button>
        </div>

        @if (session('status'))
            <div class="rounded-lg border border-green-300 bg-green-50 px-4 py-3 text-sm text-green-800 dark:border-green-700 dark:bg-green-950 dark:text-green-200">
                {{ session('status') }}
            </div>
        @endif

        @if (session('error'))
            <div class="rounded-lg border border-red-300 bg-red-50 px-4 py-3 text-sm text-red-800 dark:border-red-700 dark:bg-red-950 dark:text-red-200">
                {{ session('error') }}
            </div>
        @endif

        @if ($this->pendiente)
            <x-alerta-respaldo :ultimo="$this->ultimo" />
        @endif

        <div class="rounded-xl border border-zinc-200 p-5 text-sm dark:border-zinc-700">
            <p class="mb-2 font-medium">Cómo cuidar los respaldos</p>
            <ul class="list-inside list-disc space-y-1 text-zinc-600 dark:text-zinc-300">
                <li>Descarga el archivo y guárdalo también en la memoria USB, fuera de este computador.</li>
                <li>Los datos más sensibles de las fichas van cifrados dentro del respaldo. Para poder leerlos al restaurar se necesita la clave <span class="font-mono">APP_KEY</span> del archivo <span class="font-mono">.env</span>, que <strong>no</strong> está incluida en el respaldo: guárdala aparte y en un lugar seguro.</li>
                <li>El respaldo contiene toda la información de los pacientes. No lo envíes por correo ni lo subas a servicios en línea.</li>
            </ul>
        </div>

        <div class="overflow-x-auto rounded-xl border border-zinc-200 dark:border-zinc-700">
            <table class="min-w-full divide-y divide-zinc-200 text-sm dark:divide-zinc-700">
                <thead class="bg-zinc-50 text-left text-zinc-600 dark:bg-zinc-900 dark:text-zinc-300">
                    <tr>
                        <th class="px-4 py-3 font-medium">Fecha</th>
                        <th class="px-4 py-3 font-medium">Estado</th>
                        <th class="hidden px-4 py-3 font-medium sm:table-cell">Tamaño</th>
                        <th class="hidden px-4 py-3 font-medium md:table-cell">Generado por</th>
                        <th class="px-4 py-3 font-medium">Archivo</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-zinc-200 dark:divide-zinc-700">
                    @forelse ($this->respaldos as $respaldo)
                        <tr wire:key="respaldo-{{ $respaldo->id }}">
                            <td class="px-4 py-3">{{ $respaldo->fecha_hora->format('d-m-Y H:i') }}</td>
                            <td class="px-4 py-3">
                                <flux:badge :color="$respaldo->estado === 'Completado' ? 'green' : 'red'" size="sm">
                                    {{ $respaldo->estado }}
                                </flux:badge>
                            </td>
                            <td class="hidden px-4 py-3 sm:table-cell">{{ $this->tamano($respaldo) }}</td>
                            <td class="hidden px-4 py-3 md:table-cell">{{ $respaldo->usuario?->name ?? '—' }}</td>
                            <td class="px-4 py-3">
                                @if ($respaldo->estado === 'Completado')
                                    <a href="{{ route('respaldos.descargar', $respaldo) }}" class="underline">Descargar</a>
                                @else
                                    <span class="text-zinc-500">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-4 py-8 text-center text-zinc-500">
                                Aún no hay respaldos. Pulsa «Generar respaldo ahora».
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        <div>
            {{ $this->respaldos->links() }}
        </div>
    </div>
</section>

<?php

use App\Models\Atencion;
use App\Models\Paciente;
use App\Models\Respaldo;
use App\Services\RespaldoService;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Inicio')] class extends Component {
    #[Computed]
    public function pacientesActivos(): int
    {
        return Paciente::where('activo', true)->count();
    }

    #[Computed]
    public function controlesVencidos(): int
    {
        return Atencion::controlesPendientes()
            ->where('proximo_control', '<', today()->toDateString())
            ->count();
    }

    #[Computed]
    public function controlesSemana(): int
    {
        return Atencion::controlesPendientes()
            ->whereBetween('proximo_control', [today()->toDateString(), today()->addDays(7)->toDateString()])
            ->count();
    }

    // Solo quien puede gestionar respaldos ve este dato y la alerta.
    #[Computed]
    public function veRespaldos(): bool
    {
        return Gate::allows('viewAny', Respaldo::class);
    }

    #[Computed]
    public function ultimoRespaldo(): ?Respaldo
    {
        return app(RespaldoService::class)->ultimoExitoso();
    }

    #[Computed]
    public function respaldoPendiente(): bool
    {
        return $this->veRespaldos
            && app(RespaldoService::class)->pendiente($this->ultimoRespaldo);
    }
}; ?>

<section class="w-full">
    <div class="flex w-full flex-col gap-6">
        <div class="flex flex-col gap-1">
            <flux:heading size="xl" level="1">Inicio</flux:heading>
            <flux:text>Resumen de la consulta.</flux:text>
        </div>

        {{-- RF-14: alerta de respaldo pendiente al iniciar sesión --}}
        @if ($this->respaldoPendiente)
            <x-alerta-respaldo :ultimo="$this->ultimoRespaldo" />
        @endif

        <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <a href="{{ route('pacientes.index') }}" wire:navigate
               class="rounded-xl border border-zinc-200 p-5 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">
                <div class="text-sm text-zinc-500">Pacientes activos</div>
                <div class="mt-1 text-3xl font-semibold">{{ $this->pacientesActivos }}</div>
            </a>

            <a href="{{ route('controles.index') }}" wire:navigate
               class="rounded-xl border border-zinc-200 p-5 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">
                <div class="text-sm text-zinc-500">Controles vencidos</div>
                <div class="mt-1 text-3xl font-semibold">{{ $this->controlesVencidos }}</div>
            </a>

            <a href="{{ route('controles.index') }}" wire:navigate
               class="rounded-xl border border-zinc-200 p-5 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">
                <div class="text-sm text-zinc-500">Controles en 7 días</div>
                <div class="mt-1 text-3xl font-semibold">{{ $this->controlesSemana }}</div>
            </a>

            @if ($this->veRespaldos)
                <a href="{{ route('respaldos.index') }}" wire:navigate
                   class="rounded-xl border border-zinc-200 p-5 hover:bg-zinc-50 dark:border-zinc-700 dark:hover:bg-zinc-900">
                    <div class="text-sm text-zinc-500">Último respaldo</div>
                    <div class="mt-1 text-lg font-semibold">
                        {{ $this->ultimoRespaldo ? $this->ultimoRespaldo->fecha_hora->format('d-m-Y H:i') : 'Ninguno' }}
                    </div>
                </a>
            @endif
        </div>
    </div>
</section>

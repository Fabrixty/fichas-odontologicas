@props(['ultimo' => null])

<div class="flex flex-wrap items-center justify-between gap-3 rounded-lg border border-amber-300 bg-amber-50 px-4 py-3 text-sm text-amber-900 dark:border-amber-700 dark:bg-amber-950 dark:text-amber-100">
    <div>
        <span class="font-medium">Respaldo pendiente.</span>
        @if ($ultimo)
            El último respaldo es de hace {{ (int) $ultimo->fecha_hora->diffInDays(now()) }} días
            (se recomienda uno cada {{ \App\Services\RespaldoService::DIAS_MAXIMOS }} días como máximo).
        @else
            Todavía no se ha generado ningún respaldo.
        @endif
    </div>

    @if (! request()->routeIs('respaldos.*'))
        <flux:button :href="route('respaldos.index')" size="sm" wire:navigate>Ir a respaldos</flux:button>
    @endif
</div>

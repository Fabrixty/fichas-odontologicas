@props(['estados' => [], 'editable' => false])

@php
    // Las clases están escritas completas para que Tailwind las incluya al compilar.
    $clases = [
        'Sano' => 'border-zinc-300 bg-white text-zinc-700 dark:border-zinc-600 dark:bg-zinc-800 dark:text-zinc-200',
        'Caries' => 'border-red-500 bg-red-100 text-red-900 dark:bg-red-900 dark:text-red-100',
        'Obturado' => 'border-blue-500 bg-blue-100 text-blue-900 dark:bg-blue-900 dark:text-blue-100',
        'Endodoncia' => 'border-purple-500 bg-purple-100 text-purple-900 dark:bg-purple-900 dark:text-purple-100',
        'Corona' => 'border-amber-500 bg-amber-100 text-amber-900 dark:bg-amber-900 dark:text-amber-100',
        'Ausente' => 'border-zinc-500 bg-zinc-300 text-zinc-500 line-through dark:bg-zinc-600 dark:text-zinc-300',
    ];

    // Vista del dentista: derecha del paciente a la izquierda de la pantalla.
    $filas = [
        [[18, 17, 16, 15, 14, 13, 12, 11], [21, 22, 23, 24, 25, 26, 27, 28]],
        [[48, 47, 46, 45, 44, 43, 42, 41], [31, 32, 33, 34, 35, 36, 37, 38]],
    ];

    $base = 'flex h-9 w-7 items-center justify-center rounded border text-[10px] font-medium sm:h-10 sm:w-9 sm:text-xs';
@endphp

<div class="flex flex-col gap-4">
    <div class="overflow-x-auto pb-1">
        <div class="mx-auto flex w-max flex-col gap-3">
            @foreach ($filas as $fila)
                <div class="flex items-center gap-2">
                    @foreach ($fila as $mitad)
                        <div class="flex gap-1">
                            @foreach ($mitad as $numero)
                                @php $estado = $estados[$numero] ?? 'Sano'; @endphp

                                @if ($editable)
                                    <button type="button"
                                            wire:click="cambiarPieza({{ $numero }})"
                                            title="Pieza {{ $numero }}: {{ $estado }}"
                                            aria-label="Pieza {{ $numero }}, estado {{ $estado }}"
                                            class="{{ $base }} cursor-pointer {{ $clases[$estado] ?? $clases['Sano'] }}">
                                        {{ $numero }}
                                    </button>
                                @else
                                    <div title="Pieza {{ $numero }}: {{ $estado }}"
                                         class="{{ $base }} {{ $clases[$estado] ?? $clases['Sano'] }}">
                                        {{ $numero }}
                                    </div>
                                @endif
                            @endforeach
                        </div>

                        @if ($loop->first)
                            <div class="h-9 w-px bg-zinc-300 sm:h-10 dark:bg-zinc-600"></div>
                        @endif
                    @endforeach
                </div>

                @if ($loop->first)
                    <div class="h-px w-full bg-zinc-300 dark:bg-zinc-600"></div>
                @endif
            @endforeach
        </div>
    </div>

    <div class="flex flex-wrap gap-2 text-xs">
        @foreach ($clases as $nombre => $clase)
            <span class="inline-flex items-center gap-1.5">
                <span class="inline-block h-4 w-4 rounded border {{ $clase }}"></span>
                {{ $nombre }}
            </span>
        @endforeach
    </div>
</div>

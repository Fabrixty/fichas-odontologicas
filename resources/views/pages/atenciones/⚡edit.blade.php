<?php

use App\Models\Atencion;
use App\Models\Diagnostico;
use App\Models\Paciente;
use App\Models\TipoAtencion;
use App\Models\Tratamiento;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Editar atención')] class extends Component {
    #[Locked]
    public int $pacienteId;

    #[Locked]
    public int $atencionId;

    // Fecha de próximo control que ya tenía la atención: si no se cambia, se acepta aunque ya sea pasada.
    #[Locked]
    public ?string $proximoOriginal = null;

    public string $tipo_atencion_id = '';
    public string $fecha_atencion = '';
    public string $motivo = '';
    public string $dolor_actual = '';
    public string $fecha_ultima_atencion_previa = '';
    public string $proximo_control = '';
    public string $observaciones = '';

    // [['id' => 12, 'descripcion' => '...', 'tratamientos' => [['id' => 5, 'pieza_dental' => '36', ...]]]]
    public array $diagnosticos = [];

    public function mount(Paciente $paciente, Atencion $atencion): void
    {
        // La atención debe pertenecer al paciente de la dirección.
        abort_unless($atencion->paciente_id === $paciente->id, 404);

        Gate::authorize('update', $paciente);

        $this->pacienteId = $paciente->id;
        $this->atencionId = $atencion->id;

        $this->tipo_atencion_id = (string) $atencion->tipo_atencion_id;
        $this->fecha_atencion = $atencion->fecha_atencion->format('Y-m-d\TH:i');
        $this->motivo = $atencion->motivo;
        $this->dolor_actual = (string) $atencion->dolor_actual;
        $this->fecha_ultima_atencion_previa = $atencion->fecha_ultima_atencion_previa?->format('Y-m-d') ?? '';
        $this->proximo_control = $atencion->proximo_control?->format('Y-m-d') ?? '';
        $this->proximoOriginal = $this->proximo_control !== '' ? $this->proximo_control : null;
        $this->observaciones = (string) $atencion->observaciones;

        foreach ($atencion->diagnosticos()->with('tratamientos')->get() as $d) {
            $this->diagnosticos[] = [
                'id' => $d->id,
                'descripcion' => $d->descripcion,
                'tratamientos' => $d->tratamientos->map(fn ($t) => [
                    'id' => $t->id,
                    'pieza_dental' => $t->pieza_dental,
                    'descripcion' => $t->descripcion,
                    'estado' => $t->estado,
                ])->values()->all(),
            ];
        }
    }

    #[Computed]
    public function paciente(): Paciente
    {
        return Paciente::findOrFail($this->pacienteId);
    }

    #[Computed]
    public function tipos()
    {
        return TipoAtencion::orderBy('nombre')->get();
    }

    // ---- Filas dinámicas -------------------------------------------------

    public function agregarDiagnostico(): void
    {
        $this->diagnosticos[] = ['id' => null, 'descripcion' => '', 'tratamientos' => []];
    }

    public function quitarDiagnostico(int $i): void
    {
        unset($this->diagnosticos[$i]);
        $this->diagnosticos = array_values($this->diagnosticos);
    }

    public function agregarTratamiento(int $i): void
    {
        $this->diagnosticos[$i]['tratamientos'][] = [
            'id' => null,
            'pieza_dental' => '',
            'descripcion' => '',
            'estado' => 'Pendiente',
        ];
    }

    public function quitarTratamiento(int $i, int $j): void
    {
        unset($this->diagnosticos[$i]['tratamientos'][$j]);
        $this->diagnosticos[$i]['tratamientos'] = array_values($this->diagnosticos[$i]['tratamientos']);
    }

    // ---- Validación ------------------------------------------------------

    protected function rules(): array
    {
        return [
            'tipo_atencion_id' => ['required', Rule::exists('tipos_atencion', 'id')],
            'fecha_atencion' => ['required', 'date'],
            'motivo' => ['required', 'string', 'max:150'],
            'dolor_actual' => ['nullable', 'string', 'max:2000'],
            'fecha_ultima_atencion_previa' => ['nullable', 'date', 'before_or_equal:today'],
            'proximo_control' => ['nullable', 'date', function ($atributo, $valor, $fallar) {
                if ($valor && $valor !== $this->proximoOriginal && Carbon::parse($valor)->lt(today())) {
                    $fallar('El próximo control no puede ser una fecha pasada.');
                }
            }],
            'observaciones' => ['nullable', 'string', 'max:5000'],

            'diagnosticos' => ['array', 'max:20'],
            'diagnosticos.*.id' => ['nullable', 'integer'],
            'diagnosticos.*.descripcion' => ['required', 'string', 'max:1000'],
            'diagnosticos.*.tratamientos' => ['array', 'max:20'],
            'diagnosticos.*.tratamientos.*.id' => ['nullable', 'integer'],
            'diagnosticos.*.tratamientos.*.pieza_dental' => ['required', 'regex:/^[1-8][1-8]$/'],
            'diagnosticos.*.tratamientos.*.descripcion' => ['required', 'string', 'max:1000'],
            'diagnosticos.*.tratamientos.*.estado' => ['required', Rule::in(['Pendiente', 'En curso', 'Finalizado'])],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'max' => 'El campo :attribute es demasiado largo.',
            'date' => 'El campo :attribute debe ser una fecha válida.',
            'before_or_equal' => 'La fecha no puede ser futura.',
            'regex' => 'Usa la numeración de dos dígitos, por ejemplo 36.',
            'in' => 'Elige una opción de la lista.',
            'exists' => 'Elige una opción de la lista.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'tipo_atencion_id' => 'tipo de atención',
            'fecha_atencion' => 'fecha de la atención',
            'motivo' => 'motivo',
            'dolor_actual' => 'dolor actual',
            'fecha_ultima_atencion_previa' => 'última atención previa',
            'proximo_control' => 'próximo control',
            'observaciones' => 'observaciones',
            'diagnosticos.*.descripcion' => 'descripción del diagnóstico',
            'diagnosticos.*.tratamientos.*.pieza_dental' => 'pieza dental',
            'diagnosticos.*.tratamientos.*.descripcion' => 'descripción del tratamiento',
            'diagnosticos.*.tratamientos.*.estado' => 'estado del tratamiento',
        ];
    }

    // ---- Guardar ---------------------------------------------------------

    public function guardar(): void
    {
        $atencion = Atencion::where('paciente_id', $this->pacienteId)->findOrFail($this->atencionId);

        Gate::authorize('update', $this->paciente);

        $this->validate();

        $fecha = Carbon::parse($this->fecha_atencion);

        // Todo se guarda junto: si algo falla, la atención queda como estaba.
        DB::transaction(function () use ($atencion, $fecha) {
            $atencion->update([
                'tipo_atencion_id' => (int) $this->tipo_atencion_id,
                'fecha_atencion' => $fecha,
                'motivo' => trim($this->motivo),
                'dolor_actual' => $this->nulo($this->dolor_actual),
                'fecha_ultima_atencion_previa' => $this->nulo($this->fecha_ultima_atencion_previa),
                'proximo_control' => $this->nulo($this->proximo_control),
                'observaciones' => $this->nulo($this->observaciones),
            ]);

            // Solo se aceptan los números que realmente pertenecen a esta atención.
            $diagExistentes = $atencion->diagnosticos()->get()->keyBy('id');
            $tratExistentes = $atencion->tratamientos()->get()->keyBy('id');

            $diagEnviados = [];
            $tratEnviados = [];

            foreach ($this->diagnosticos as $d) {
                $id = (int) ($d['id'] ?? 0);
                if ($id && $diagExistentes->has($id)) {
                    $diagEnviados[] = $id;
                }

                foreach ($d['tratamientos'] ?? [] as $t) {
                    $tid = (int) ($t['id'] ?? 0);
                    if ($tid && $tratExistentes->has($tid)) {
                        $tratEnviados[] = $tid;
                    }
                }
            }

            // 1. Se eliminan los que se quitaron (primero los tratamientos, por su relación con el diagnóstico).
            foreach ($tratExistentes as $id => $tratamiento) {
                if (! in_array($id, $tratEnviados, true)) {
                    $tratamiento->delete();
                }
            }

            foreach ($diagExistentes as $id => $diagnostico) {
                if (! in_array($id, $diagEnviados, true)) {
                    $diagnostico->delete();
                }
            }

            // 2. Se actualizan los existentes y se crean los nuevos.
            foreach ($this->diagnosticos as $d) {
                $id = (int) ($d['id'] ?? 0);

                if ($id && $diagExistentes->has($id)) {
                    $diagnostico = $diagExistentes[$id];
                    $diagnostico->update(['descripcion' => trim($d['descripcion'])]);
                } else {
                    $diagnostico = Diagnostico::create([
                        'atencion_id' => $atencion->id,
                        'descripcion' => trim($d['descripcion']),
                    ]);
                }

                foreach ($d['tratamientos'] ?? [] as $t) {
                    $tid = (int) ($t['id'] ?? 0);

                    $datos = [
                        'diagnostico_id' => $diagnostico->id,
                        'descripcion' => trim($t['descripcion']),
                        'pieza_dental' => $t['pieza_dental'],
                        'estado' => $t['estado'],
                    ];

                    if ($tid && $tratExistentes->has($tid)) {
                        $tratamiento = $tratExistentes[$tid];

                        // Si pasa a «Finalizado» se anota el día de hoy; si deja de estarlo, se borra el término.
                        $datos['fecha_termino'] = $t['estado'] === 'Finalizado'
                            ? ($tratamiento->fecha_termino?->toDateString() ?? today()->toDateString())
                            : null;

                        $tratamiento->update($datos);
                    } else {
                        Tratamiento::create($datos + [
                            'atencion_id' => $atencion->id,
                            'fecha_inicio' => $fecha->toDateString(),
                            'fecha_termino' => $t['estado'] === 'Finalizado' ? $fecha->toDateString() : null,
                        ]);
                    }
                }
            }
        });

        session()->flash('status', 'Atención actualizada.');

        $this->redirectRoute('pacientes.show', ['paciente' => $this->pacienteId], navigate: true);
    }

    private function nulo(string $valor): ?string
    {
        return trim($valor) !== '' ? trim($valor) : null;
    }
}; ?>

<section class="w-full">
    @php($paciente = $this->paciente)

    <div class="flex w-full max-w-3xl flex-col gap-6">
        <div>
            <flux:button :href="route('pacientes.show', $paciente)" icon="arrow-left" variant="ghost" size="sm" wire:navigate>
                Volver a la ficha
            </flux:button>
        </div>

        <div class="flex flex-col gap-1">
            <flux:heading size="xl" level="1">Editar atención</flux:heading>
            <flux:text>{{ $paciente->nombres }} {{ $paciente->apellidos }} · RUT {{ $paciente->rut }}</flux:text>
        </div>

        <form wire:submit="guardar" class="flex flex-col gap-6">

            {{-- 1. Datos de la atención --}}
            <div class="space-y-5 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <flux:heading level="2">Datos de la atención</flux:heading>

                <div class="grid gap-5 sm:grid-cols-2">
                    <flux:select wire:model="tipo_atencion_id" label="Tipo de atención" required>
                        <flux:select.option value="">Elige una opción</flux:select.option>
                        @foreach ($this->tipos as $tipo)
                            <flux:select.option value="{{ $tipo->id }}">{{ $tipo->nombre }}</flux:select.option>
                        @endforeach
                    </flux:select>

                    <flux:input wire:model="fecha_atencion" type="datetime-local" label="Fecha y hora" required />
                </div>

                <flux:input wire:model="motivo" label="Motivo de la consulta" required />

                <flux:textarea wire:model="dolor_actual" label="Dolor actual" rows="2" />

                <div class="grid gap-5 sm:grid-cols-2">
                    <flux:input wire:model="fecha_ultima_atencion_previa" type="date" label="Última atención previa" />
                    <flux:input wire:model="proximo_control" type="date" label="Próximo control" />
                </div>

                <flux:textarea wire:model="observaciones" label="Observaciones" rows="3" />
            </div>

            {{-- 2. Diagnósticos y tratamientos --}}
            <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div>
                    <flux:heading level="2">Diagnósticos y tratamientos</flux:heading>
                    <flux:text>Puedes corregir, agregar o quitar. Cada tratamiento va bajo el diagnóstico que lo origina.</flux:text>
                </div>

                @foreach ($diagnosticos as $i => $diagnostico)
                    <div class="space-y-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700" wire:key="diagnostico-{{ $i }}">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div class="flex-1">
                                <flux:input wire:model="diagnosticos.{{ $i }}.descripcion" label="Diagnóstico" />
                            </div>
                            <flux:button type="button" wire:click="quitarDiagnostico({{ $i }})"
                                         wire:confirm="¿Quitar este diagnóstico y sus tratamientos?"
                                         icon="trash" variant="ghost" size="sm">
                                Quitar diagnóstico
                            </flux:button>
                        </div>

                        @foreach ($diagnostico['tratamientos'] as $j => $tratamiento)
                            <div class="grid gap-3 rounded-lg bg-zinc-50 p-3 sm:grid-cols-12 sm:items-end dark:bg-zinc-900" wire:key="tratamiento-{{ $i }}-{{ $j }}">
                                <div class="sm:col-span-2">
                                    <flux:input wire:model="diagnosticos.{{ $i }}.tratamientos.{{ $j }}.pieza_dental" label="Pieza" placeholder="36" />
                                </div>
                                <div class="sm:col-span-5">
                                    <flux:input wire:model="diagnosticos.{{ $i }}.tratamientos.{{ $j }}.descripcion" label="Tratamiento" />
                                </div>
                                <div class="sm:col-span-3">
                                    <flux:select wire:model="diagnosticos.{{ $i }}.tratamientos.{{ $j }}.estado" label="Estado">
                                        <flux:select.option value="Pendiente">Pendiente</flux:select.option>
                                        <flux:select.option value="En curso">En curso</flux:select.option>
                                        <flux:select.option value="Finalizado">Finalizado</flux:select.option>
                                    </flux:select>
                                </div>
                                <div class="sm:col-span-2">
                                    <flux:button type="button" wire:click="quitarTratamiento({{ $i }}, {{ $j }})" icon="trash" variant="ghost" size="sm">
                                        Quitar
                                    </flux:button>
                                </div>
                            </div>
                        @endforeach

                        <flux:button type="button" wire:click="agregarTratamiento({{ $i }})" icon="plus" size="sm">
                            Agregar tratamiento
                        </flux:button>
                    </div>
                @endforeach

                <flux:button type="button" wire:click="agregarDiagnostico" icon="plus" size="sm">
                    Agregar diagnóstico
                </flux:button>
            </div>

            <flux:text>
                Para cambiar el odontograma o agregar radiografías, registra una nueva atención. Los archivos ya subidos se eliminan desde la ficha.
            </flux:text>

            <div class="flex items-center gap-3">
                <flux:button type="submit" variant="primary">Guardar cambios</flux:button>
                <flux:button :href="route('pacientes.show', $paciente)" variant="ghost" wire:navigate>Cancelar</flux:button>
            </div>
        </form>
    </div>
</section>

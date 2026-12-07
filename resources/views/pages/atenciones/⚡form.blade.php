<?php

use App\Models\ArchivoAdjunto;
use App\Models\Atencion;
use App\Models\CondicionPrevia;
use App\Models\Diagnostico;
use App\Models\OdontogramaPieza;
use App\Models\Paciente;
use App\Models\TipoAtencion;
use App\Models\Tratamiento;
use App\Support\Odontograma;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithFileUploads;

new #[Title('Registrar atención')] class extends Component {
    use WithFileUploads;

    #[Locked]
    public int $pacienteId;

    public string $tipo_atencion_id = '';
    public string $fecha_atencion = '';
    public string $motivo = '';
    public string $dolor_actual = '';
    public string $fecha_ultima_atencion_previa = '';
    public string $proximo_control = '';
    public string $observaciones = '';

    // [['tipo' => 'Alergia', 'descripcion' => '...'], ...]
    public array $antecedentes = [];

    // [['descripcion' => '...', 'tratamientos' => [['pieza_dental' => '36', 'descripcion' => '...', 'estado' => 'Pendiente']]]]
    public array $diagnosticos = [];

    // [pieza => estado], parte del estado actual del paciente.
    public array $odontograma = [];

    // Radiografías y fotos (solo JPG) que se adjuntan a esta atención.
    public array $archivos = [];
    public string $tipo_archivo = 'Radiografía';

    public function mount(Paciente $paciente): void
    {
        // Registrar una atención equivale a modificar la ficha: solo el cirujano.
        Gate::authorize('update', $paciente);

        $this->pacienteId = $paciente->id;
        $this->fecha_atencion = now()->format('Y-m-d\TH:i');
        $this->odontograma = $paciente->odontogramaActual();
    }

    #[Computed]
    public function paciente(): Paciente
    {
        return Paciente::findOrFail($this->pacienteId);
    }

    #[Computed]
    public function tipos()
    {
        return TipoAtencion::where('activo', true)->orderBy('nombre')->get();
    }

    // ---- Filas dinámicas -------------------------------------------------

    public function agregarAntecedente(): void
    {
        $this->antecedentes[] = ['tipo' => 'Alergia', 'descripcion' => ''];
    }

    public function quitarAntecedente(int $i): void
    {
        unset($this->antecedentes[$i]);
        $this->antecedentes = array_values($this->antecedentes);
    }

    public function agregarDiagnostico(): void
    {
        $this->diagnosticos[] = ['descripcion' => '', 'tratamientos' => []];
    }

    public function quitarDiagnostico(int $i): void
    {
        unset($this->diagnosticos[$i]);
        $this->diagnosticos = array_values($this->diagnosticos);
    }

    public function agregarTratamiento(int $i): void
    {
        $this->diagnosticos[$i]['tratamientos'][] = [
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

    /** Al tocar una pieza del odontograma pasa al estado siguiente. */
    public function cambiarPieza(int $numero): void
    {
        if (! in_array($numero, Odontograma::piezas(), true)) {
            return;
        }

        $this->odontograma[$numero] = Odontograma::siguiente($this->odontograma[$numero] ?? 'Sano');
    }

    // ---- Validación ------------------------------------------------------

    protected function rules(): array
    {
        return [
            'tipo_atencion_id' => ['required', Rule::exists('tipos_atencion', 'id')->where('activo', true)],
            'fecha_atencion' => ['required', 'date'],
            'motivo' => ['required', 'string', 'max:150'],
            'dolor_actual' => ['nullable', 'string', 'max:2000'],
            'fecha_ultima_atencion_previa' => ['nullable', 'date', 'before_or_equal:today'],
            'proximo_control' => ['nullable', 'date', 'after_or_equal:today'],
            'observaciones' => ['nullable', 'string', 'max:5000'],

            'antecedentes' => ['array', 'max:20'],
            'antecedentes.*.tipo' => ['required', Rule::in(['Alergia', 'Enfermedad', 'Medicamento', 'Otro'])],
            'antecedentes.*.descripcion' => ['required', 'string', 'max:500'],

            'diagnosticos' => ['array', 'max:20'],
            'diagnosticos.*.descripcion' => ['required', 'string', 'max:1000'],
            'diagnosticos.*.tratamientos' => ['array', 'max:20'],
            'diagnosticos.*.tratamientos.*.pieza_dental' => ['required', 'regex:/^[1-8][1-8]$/'],
            'diagnosticos.*.tratamientos.*.descripcion' => ['required', 'string', 'max:1000'],
            'diagnosticos.*.tratamientos.*.estado' => ['required', Rule::in(['Pendiente', 'En curso', 'Finalizado'])],

            'archivos' => ['array', 'max:10'],
            'archivos.*' => ['file', 'image', 'mimes:jpg,jpeg', 'max:10240'],
            'tipo_archivo' => ['required', Rule::in(['Radiografía', 'Fotografía'])],

            'odontograma' => ['array'],
            'odontograma.*' => [Rule::in(Odontograma::ESTADOS)],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'max' => 'El campo :attribute es demasiado largo.',
            'date' => 'El campo :attribute debe ser una fecha válida.',
            'before_or_equal' => 'La fecha no puede ser futura.',
            'after_or_equal' => 'El próximo control no puede ser una fecha pasada.',
            'regex' => 'Usa la numeración de dos dígitos, por ejemplo 36.',
            'in' => 'Elige una opción de la lista.',
            'mimes' => 'Solo se aceptan archivos JPG.',
            'image' => 'El archivo debe ser una imagen JPG.',
            'archivos.*.max' => 'Cada archivo puede pesar como máximo 10 MB.',
            'archivos.max' => 'Puedes adjuntar hasta 10 archivos por vez.',
            'exists' => 'Elige una opción de la lista.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'tipo_atencion_id' => 'tipo de atención',
            'archivos.*' => 'archivo',
            'tipo_archivo' => 'tipo de archivo',
            'fecha_atencion' => 'fecha de la atención',
            'motivo' => 'motivo',
            'dolor_actual' => 'dolor actual',
            'fecha_ultima_atencion_previa' => 'última atención previa',
            'proximo_control' => 'próximo control',
            'observaciones' => 'observaciones',
            'antecedentes.*.tipo' => 'tipo de antecedente',
            'antecedentes.*.descripcion' => 'descripción del antecedente',
            'diagnosticos.*.descripcion' => 'descripción del diagnóstico',
            'diagnosticos.*.tratamientos.*.pieza_dental' => 'pieza dental',
            'diagnosticos.*.tratamientos.*.descripcion' => 'descripción del tratamiento',
            'diagnosticos.*.tratamientos.*.estado' => 'estado del tratamiento',
        ];
    }

    // ---- Guardar ---------------------------------------------------------

    public function guardar(): void
    {
        Gate::authorize('update', $this->paciente);

        $this->validate();

        $fecha = Carbon::parse($this->fecha_atencion);

        // Todo se guarda junto: si algo falla, no queda una atención a medias.
        $guardados = [];

        try {
            DB::transaction(function () use ($fecha, &$guardados) {
                $atencion = Atencion::create([
                    'paciente_id' => $this->pacienteId,
                    'user_id' => Auth::id(),
                    'tipo_atencion_id' => (int) $this->tipo_atencion_id,
                    'fecha_atencion' => $fecha,
                    'motivo' => trim($this->motivo),
                    'dolor_actual' => $this->nulo($this->dolor_actual),
                    'fecha_ultima_atencion_previa' => $this->nulo($this->fecha_ultima_atencion_previa),
                    'proximo_control' => $this->nulo($this->proximo_control),
                    'observaciones' => $this->nulo($this->observaciones),
                ]);

                // Odontograma: solo se guardan las piezas cuyo estado cambió en esta atención.
                $antes = $this->paciente->odontogramaActual();

                foreach (Odontograma::piezas() as $pieza) {
                    $nuevo = $this->odontograma[$pieza] ?? 'Sano';

                    if (($antes[$pieza] ?? 'Sano') !== $nuevo) {
                        OdontogramaPieza::create([
                            'atencion_id' => $atencion->id,
                            'numero_pieza' => $pieza,
                            'estado' => $nuevo,
                        ]);
                    }
                }

                foreach ($this->antecedentes as $a) {
                    CondicionPrevia::create([
                        'paciente_id' => $this->pacienteId,
                        'tipo' => $a['tipo'],
                        'descripcion' => trim($a['descripcion']),
                        'registrada_en' => now(),
                    ]);
                }

                foreach ($this->diagnosticos as $d) {
                    $diagnostico = Diagnostico::create([
                        'atencion_id' => $atencion->id,
                        'descripcion' => trim($d['descripcion']),
                    ]);

                    foreach ($d['tratamientos'] ?? [] as $t) {
                        Tratamiento::create([
                            'atencion_id' => $atencion->id,
                            'diagnostico_id' => $diagnostico->id,
                            'descripcion' => trim($t['descripcion']),
                            'pieza_dental' => $t['pieza_dental'],
                            'estado' => $t['estado'],
                            'fecha_inicio' => $fecha->toDateString(),
                            'fecha_termino' => $t['estado'] === 'Finalizado' ? $fecha->toDateString() : null,
                        ]);
                    }
                }

                // Radiografías y fotos: se guardan fuera de la carpeta pública, con un nombre
                // aleatorio, y solo se pueden abrir desde el sistema con la sesión iniciada.
                foreach ($this->archivos as $archivo) {
                    $ruta = $archivo->storeAs(
                        'adjuntos/' . $this->pacienteId,
                        Str::uuid()->toString() . '.jpg',
                        ['disk' => 'local']
                    );
                    $guardados[] = $ruta;

                    ArchivoAdjunto::create([
                        'atencion_id' => $atencion->id,
                        'tipo' => $this->tipo_archivo,
                        'nombre_archivo' => Str::limit(basename($archivo->getClientOriginalName()), 150, ''),
                        'ruta' => $ruta,
                        'subido_en' => now(),
                    ]);
                }
            });
        } catch (\Throwable $e) {
            // Si algo falla, no quedan archivos sueltos en el disco.
            foreach ($guardados as $ruta) {
                Storage::disk('local')->delete($ruta);
            }

            throw $e;
        }

        session()->flash('status', 'Atención registrada.');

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
            <flux:heading size="xl" level="1">Registrar atención</flux:heading>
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

            {{-- 2. Antecedentes de salud --}}
            <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div>
                    <flux:heading level="2">Antecedentes de salud</flux:heading>
                    <flux:text>Alergias, enfermedades o medicamentos nuevos que cuente el paciente. Es opcional.</flux:text>
                </div>

                @foreach ($antecedentes as $i => $antecedente)
                    <div class="flex flex-col gap-3 sm:flex-row sm:items-end" wire:key="antecedente-{{ $i }}">
                        <div class="sm:w-44">
                            <flux:select wire:model="antecedentes.{{ $i }}.tipo" label="Tipo">
                                <flux:select.option value="Alergia">Alergia</flux:select.option>
                                <flux:select.option value="Enfermedad">Enfermedad</flux:select.option>
                                <flux:select.option value="Medicamento">Medicamento</flux:select.option>
                                <flux:select.option value="Otro">Otro</flux:select.option>
                            </flux:select>
                        </div>
                        <div class="flex-1">
                            <flux:input wire:model="antecedentes.{{ $i }}.descripcion" label="Descripción" />
                        </div>
                        <flux:button type="button" wire:click="quitarAntecedente({{ $i }})" icon="trash" variant="ghost" size="sm">
                            Quitar
                        </flux:button>
                    </div>
                @endforeach

                <flux:button type="button" wire:click="agregarAntecedente" icon="plus" size="sm">
                    Agregar antecedente
                </flux:button>
            </div>

            {{-- 3. Diagnósticos y tratamientos --}}
            <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div>
                    <flux:heading level="2">Diagnósticos y tratamientos</flux:heading>
                    <flux:text>Cada tratamiento se anota bajo el diagnóstico que lo origina. Es opcional.</flux:text>
                </div>

                @foreach ($diagnosticos as $i => $diagnostico)
                    <div class="space-y-4 rounded-lg border border-zinc-200 p-4 dark:border-zinc-700" wire:key="diagnostico-{{ $i }}">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-end">
                            <div class="flex-1">
                                <flux:input wire:model="diagnosticos.{{ $i }}.descripcion" label="Diagnóstico" />
                            </div>
                            <flux:button type="button" wire:click="quitarDiagnostico({{ $i }})" icon="trash" variant="ghost" size="sm">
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

            {{-- 4. Odontograma --}}
            <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div>
                    <flux:heading level="2">Odontograma</flux:heading>
                    <flux:text>Toca una pieza para cambiar su estado. Solo se guardan las piezas que cambies en esta atención. Es opcional.</flux:text>
                </div>

                <x-odontograma :estados="$odontograma" :editable="true" />
            </div>

            {{-- 5. Radiografías y fotos --}}
            <div class="space-y-4 rounded-xl border border-zinc-200 p-5 dark:border-zinc-700">
                <div>
                    <flux:heading level="2">Radiografías y fotos</flux:heading>
                    <flux:text>Archivos JPG de hasta 10 MB, máximo 10 por vez. Es opcional.</flux:text>
                </div>

                <flux:select wire:model="tipo_archivo" label="Tipo de archivo">
                    <flux:select.option value="Radiografía">Radiografía</flux:select.option>
                    <flux:select.option value="Fotografía">Fotografía</flux:select.option>
                </flux:select>

                <flux:input type="file" wire:model="archivos" label="Archivos" multiple accept=".jpg,.jpeg,image/jpeg" />

                <div wire:loading wire:target="archivos" class="text-sm text-zinc-500">Subiendo archivos...</div>

                @if (count($archivos) > 0)
                    <ul class="list-inside list-disc text-sm">
                        @foreach ($archivos as $archivo)
                            <li>{{ $archivo->getClientOriginalName() }}</li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="flex items-center gap-3">
                <flux:button type="submit" variant="primary">Guardar atención</flux:button>
                <flux:button :href="route('pacientes.show', $paciente)" variant="ghost" wire:navigate>Cancelar</flux:button>
            </div>
        </form>
    </div>
</section>

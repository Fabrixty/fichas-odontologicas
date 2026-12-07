<?php

use App\Models\Paciente;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Title;
use Livewire\Component;

new #[Title('Paciente')] class extends Component {
    // Vacío al registrar un paciente nuevo; con número al editar uno existente.
    #[Locked]
    public ?int $pacienteId = null;

    public string $rut = '';
    public string $nombres = '';
    public string $apellidos = '';
    public string $fecha_nacimiento = '';
    public string $telefono = '';
    public string $correo = '';
    public string $prevision = '';

    public function mount($paciente = null): void
    {
        if ($paciente === null) {
            Gate::authorize('create', Paciente::class);
            return;
        }

        $registro = Paciente::findOrFail($paciente);
        Gate::authorize('update', $registro);

        $this->pacienteId = $registro->id;
        $this->rut = $registro->rut;
        $this->nombres = $registro->nombres;
        $this->apellidos = $registro->apellidos;
        $this->fecha_nacimiento = $registro->fecha_nacimiento->format('Y-m-d');
        $this->telefono = (string) $registro->telefono;
        $this->correo = (string) $registro->correo;
        $this->prevision = (string) $registro->prevision;
    }

    protected function rules(): array
    {
        return [
            'rut' => ['required', 'string', 'max:14', function ($atributo, $valor, $fallar) {
                if (! $this->rutValido((string) $valor)) {
                    $fallar('El RUT no es válido. Revisa el número y el dígito verificador.');
                }
            }],
            'nombres' => ['required', 'string', 'max:80'],
            'apellidos' => ['required', 'string', 'max:80'],
            'fecha_nacimiento' => ['required', 'date', 'before:today', 'after:1900-01-01'],
            'telefono' => ['nullable', 'string', 'max:20', 'regex:/^[0-9+\s()-]+$/'],
            'correo' => ['nullable', 'email', 'max:100'],
            'prevision' => ['nullable', Rule::in(['Fonasa', 'Isapre', 'Particular'])],
        ];
    }

    protected function messages(): array
    {
        return [
            'required' => 'El campo :attribute es obligatorio.',
            'max' => 'El campo :attribute es demasiado largo.',
            'date' => 'El campo :attribute debe ser una fecha válida.',
            'before' => 'La fecha de nacimiento debe ser anterior a hoy.',
            'after' => 'La fecha no es válida.',
            'email' => 'Escribe un correo electrónico válido.',
            'regex' => 'El teléfono solo puede tener números, espacios y los signos + ( ) -.',
            'in' => 'Elige una opción de la lista.',
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'rut' => 'RUT',
            'nombres' => 'nombres',
            'apellidos' => 'apellidos',
            'fecha_nacimiento' => 'fecha de nacimiento',
            'telefono' => 'teléfono',
            'correo' => 'correo',
            'prevision' => 'previsión',
        ];
    }

    public function guardar(): void
    {
        $existente = $this->pacienteId ? Paciente::findOrFail($this->pacienteId) : null;

        if ($existente) {
            Gate::authorize('update', $existente);
        } else {
            Gate::authorize('create', Paciente::class);
        }

        $this->validate();

        $this->rut = $this->normalizarRut($this->rut);

        $repetido = Paciente::where('rut', $this->rut)
            ->when($this->pacienteId, fn ($q) => $q->where('id', '!=', $this->pacienteId))
            ->exists();

        if ($repetido) {
            $this->addError('rut', 'Ya existe un paciente con este RUT.');
            return;
        }

        $paciente = $existente ?? new Paciente();

        $paciente->fill([
            'rut' => $this->rut,
            'nombres' => trim($this->nombres),
            'apellidos' => trim($this->apellidos),
            'fecha_nacimiento' => $this->fecha_nacimiento,
            'telefono' => trim($this->telefono) !== '' ? trim($this->telefono) : null,
            'correo' => trim($this->correo) !== '' ? trim($this->correo) : null,
            'prevision' => $this->prevision !== '' ? $this->prevision : null,
        ])->save();

        session()->flash('status', $existente ? 'Los datos del paciente se guardaron.' : 'Paciente registrado.');

        $this->redirectRoute('pacientes.show', ['paciente' => $paciente->id], navigate: true);
    }

    // Deja el RUT como 12345678-5 (sin puntos, con guion y K en mayúscula).
    private function normalizarRut(string $rut): string
    {
        $limpio = strtoupper(preg_replace('/[^0-9kK]/', '', $rut));

        return strlen($limpio) > 1
            ? substr($limpio, 0, -1) . '-' . substr($limpio, -1)
            : $limpio;
    }

    private function rutValido(string $rut): bool
    {
        $normal = $this->normalizarRut($rut);

        if (! preg_match('/^\d{7,8}-[\dK]$/', $normal)) {
            return false;
        }

        [$numero, $digito] = explode('-', $normal);

        $suma = 0;
        $factor = 2;
        foreach (array_reverse(str_split($numero)) as $d) {
            $suma += ((int) $d) * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resto = 11 - ($suma % 11);
        $esperado = $resto === 11 ? '0' : ($resto === 10 ? 'K' : (string) $resto);

        return $digito === $esperado;
    }
}; ?>

<section class="w-full">
    <div class="flex w-full flex-col gap-6">
        <div>
            <flux:button
                :href="$pacienteId ? route('pacientes.show', $pacienteId) : route('pacientes.index')"
                icon="arrow-left" variant="ghost" size="sm" wire:navigate>
                Volver
            </flux:button>
        </div>

        <flux:heading size="xl" level="1">
            {{ $pacienteId ? 'Editar paciente' : 'Nuevo paciente' }}
        </flux:heading>

        <form wire:submit="guardar" class="w-full max-w-xl space-y-6">
            <flux:input wire:model="rut" label="RUT" placeholder="12345678-5" required />

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="nombres" label="Nombres" required />
                <flux:input wire:model="apellidos" label="Apellidos" required />
            </div>

            <flux:input wire:model="fecha_nacimiento" label="Fecha de nacimiento" type="date"
                        max="{{ now()->subDay()->format('Y-m-d') }}" required />

            <div class="grid gap-6 sm:grid-cols-2">
                <flux:input wire:model="telefono" label="Teléfono" placeholder="+56 9 1234 5678" />
                <flux:input wire:model="correo" label="Correo electrónico" type="email" />
            </div>

            <flux:select wire:model="prevision" label="Previsión">
                <flux:select.option value="">Sin dato</flux:select.option>
                <flux:select.option value="Fonasa">Fonasa</flux:select.option>
                <flux:select.option value="Isapre">Isapre</flux:select.option>
                <flux:select.option value="Particular">Particular</flux:select.option>
            </flux:select>

            <div class="flex items-center gap-3">
                <flux:button type="submit" variant="primary">Guardar</flux:button>
                <flux:button
                    :href="$pacienteId ? route('pacientes.show', $pacienteId) : route('pacientes.index')"
                    variant="ghost" wire:navigate>
                    Cancelar
                </flux:button>
            </div>
        </form>
    </div>
</section>

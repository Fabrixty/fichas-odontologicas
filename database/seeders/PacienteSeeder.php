<?php

namespace Database\Seeders;

use App\Models\Atencion;
use App\Models\Diagnostico;
use App\Models\Paciente;
use App\Models\TipoAtencion;
use App\Models\Tratamiento;
use App\Models\User;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;

// Crea 100 pacientes FICTICIOS con atenciones de ejemplo.
// No se usa ningún dato real de pacientes.
class PacienteSeeder extends Seeder
{
    public function run(): void
    {
        if (Paciente::count() > 0) {
            $this->command->info('Ya existen pacientes; no se crean más.');
            return;
        }

        $cirujano = User::where('email', env('CIRUJANO_EMAIL'))->first();
        if (! $cirujano) {
            $this->command->error('Primero debe existir la cuenta del cirujano (UsuarioSeeder).');
            return;
        }

        $faker = Faker::create('es_ES');
        $tipos = TipoAtencion::all();
        $ruts = [];

        $motivos = ['Dolor de muela', 'Control', 'Limpieza dental', 'Caries', 'Sensibilidad', 'Revisión general'];
        $diagnosticos = ['Caries superficial', 'Caries profunda', 'Gingivitis', 'Pieza fracturada', 'Sarro acumulado'];
        $tratamientos = ['Obturación', 'Limpieza profunda', 'Extracción simple', 'Carilla', 'Blanqueamiento'];
        $estados = ['Pendiente', 'En curso', 'Finalizado'];

        for ($i = 0; $i < 100; $i++) {
            // RUT ficticio con dígito verificador, sin repetir.
            do {
                $numero = random_int(6000000, 25000000);
            } while (isset($ruts[$numero]));
            $ruts[$numero] = true;

            $paciente = Paciente::create([
                'rut' => $numero . '-' . $this->digitoVerificador($numero),
                'nombres' => $faker->firstName(),
                'apellidos' => $faker->lastName() . ' ' . $faker->lastName(),
                'fecha_nacimiento' => $faker->dateTimeBetween('-80 years', '-5 years')->format('Y-m-d'),
                'telefono' => '+569' . random_int(10000000, 99999999),
                'correo' => $faker->unique()->safeEmail(),
                'prevision' => $faker->randomElement(['Fonasa', 'Isapre']),
                'activo' => true,
            ]);

            for ($j = 0; $j < random_int(1, 3); $j++) {
                $fecha = $faker->dateTimeBetween('-1 year', 'now');

                $atencion = Atencion::create([
                    'paciente_id' => $paciente->id,
                    'user_id' => $cirujano->id,
                    'tipo_atencion_id' => $tipos->random()->id,
                    'fecha_atencion' => $fecha,
                    'motivo' => $faker->randomElement($motivos),
                    'dolor_actual' => $faker->boolean(60) ? 'Dolor leve al masticar' : null,
                    'fecha_ultima_atencion_previa' => $faker->boolean(50)
                        ? $faker->dateTimeBetween('-3 years', '-1 year')->format('Y-m-d')
                        : null,
                    // Algunos pacientes quedan con control pendiente (RF-15).
                    'proximo_control' => $faker->boolean(40)
                        ? $faker->dateTimeBetween('now', '+60 days')->format('Y-m-d')
                        : null,
                    'observaciones' => 'Paciente ficticio de demostración.',
                ]);

                $diagnostico = Diagnostico::create([
                    'atencion_id' => $atencion->id,
                    'descripcion' => $faker->randomElement($diagnosticos),
                ]);

                $estado = $faker->randomElement($estados);

                Tratamiento::create([
                    'atencion_id' => $atencion->id,
                    'diagnostico_id' => $diagnostico->id,
                    'descripcion' => $faker->randomElement($tratamientos),
                    'pieza_dental' => random_int(1, 4) . random_int(1, 8),
                    'estado' => $estado,
                    'fecha_inicio' => $fecha->format('Y-m-d'),
                    'fecha_termino' => $estado === 'Finalizado' ? $fecha->format('Y-m-d') : null,
                ]);
            }
        }
    }

    private function digitoVerificador(int $numero): string
    {
        $suma = 0;
        $factor = 2;

        foreach (array_reverse(str_split((string) $numero)) as $digito) {
            $suma += ((int) $digito) * $factor;
            $factor = $factor === 7 ? 2 : $factor + 1;
        }

        $resto = 11 - ($suma % 11);

        return match (true) {
            $resto === 11 => '0',
            $resto === 10 => 'K',
            default => (string) $resto,
        };
    }
}

<?php

namespace Database\Seeders;

use App\Models\CondicionPrevia;
use App\Models\Paciente;
use Faker\Factory as Faker;
use Illuminate\Database\Seeder;

// Agrega antecedentes de salud FICTICIOS (alergias, enfermedades, medicamentos)
// a los pacientes de demostración que todavía no tienen ninguno.
class CondicionPreviaSeeder extends Seeder
{
    public function run(): void
    {
        $faker = Faker::create('es_ES');

        $opciones = [
            'Alergia' => ['Penicilina', 'Látex', 'Ibuprofeno', 'Ninguna conocida'],
            'Enfermedad' => ['Hipertensión', 'Diabetes tipo 2', 'Asma', 'Ninguna conocida'],
            'Medicamento' => ['Losartán', 'Metformina', 'Salbutamol', 'Ninguno'],
        ];

        Paciente::doesntHave('condicionesPrevias')->each(function (Paciente $paciente) use ($faker, $opciones) {
            foreach ($faker->randomElements(array_keys($opciones), random_int(1, 2)) as $tipo) {
                CondicionPrevia::create([
                    'paciente_id' => $paciente->id,
                    'tipo' => $tipo,
                    'descripcion' => $faker->randomElement($opciones[$tipo]),
                    'registrada_en' => now()->subDays(random_int(0, 365)),
                ]);
            }
        });
    }
}

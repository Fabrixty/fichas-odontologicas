<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Tratamiento extends Model
{
    use RegistraBitacora;

    protected $table = 'tratamientos';

    public $timestamps = false;

    protected $fillable = [
        'atencion_id', 'diagnostico_id', 'descripcion',
        'pieza_dental', 'estado', 'fecha_inicio', 'fecha_termino',
    ];

    protected function casts(): array
    {
        return [
            'descripcion' => 'encrypted',   // campo cifrado
            'fecha_inicio' => 'date',
            'fecha_termino' => 'date',
        ];
    }

    public function atencion(): BelongsTo
    {
        return $this->belongsTo(Atencion::class, 'atencion_id');
    }

    public function diagnostico(): BelongsTo
    {
        return $this->belongsTo(Diagnostico::class, 'diagnostico_id');
    }
}

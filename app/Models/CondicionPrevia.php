<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CondicionPrevia extends Model
{
    use RegistraBitacora;

    protected $table = 'condiciones_previas';

    public $timestamps = false;

    protected $fillable = ['paciente_id', 'tipo', 'descripcion', 'registrada_en'];

    protected function casts(): array
    {
        return [
            'descripcion' => 'encrypted',   // campo cifrado
            'registrada_en' => 'datetime',
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'paciente_id');
    }
}

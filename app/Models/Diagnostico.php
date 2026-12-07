<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Diagnostico extends Model
{
    use RegistraBitacora;

    protected $table = 'diagnosticos';

    public $timestamps = false;

    protected $fillable = ['atencion_id', 'descripcion'];

    protected function casts(): array
    {
        return ['descripcion' => 'encrypted'];   // campo cifrado
    }

    public function atencion(): BelongsTo
    {
        return $this->belongsTo(Atencion::class, 'atencion_id');
    }

    public function tratamientos(): HasMany
    {
        return $this->hasMany(Tratamiento::class, 'diagnostico_id');
    }
}

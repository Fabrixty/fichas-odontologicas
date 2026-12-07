<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ArchivoAdjunto extends Model
{
    use RegistraBitacora;

    protected $table = 'archivos_adjuntos';

    public $timestamps = false;

    protected $fillable = ['atencion_id', 'tipo', 'nombre_archivo', 'ruta', 'subido_en'];

    protected function casts(): array
    {
        return ['subido_en' => 'datetime'];
    }

    public function atencion(): BelongsTo
    {
        return $this->belongsTo(Atencion::class, 'atencion_id');
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OdontogramaPieza extends Model
{
    use RegistraBitacora;

    protected $table = 'odontograma_piezas';

    public $timestamps = false;

    protected $fillable = ['atencion_id', 'numero_pieza', 'estado'];

    public function atencion(): BelongsTo
    {
        return $this->belongsTo(Atencion::class, 'atencion_id');
    }
}

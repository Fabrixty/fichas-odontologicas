<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TipoAtencion extends Model
{
    protected $table = 'tipos_atencion';

    public $timestamps = false;

    protected $fillable = ['nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function atenciones(): HasMany
    {
        return $this->hasMany(Atencion::class, 'tipo_atencion_id');
    }
}

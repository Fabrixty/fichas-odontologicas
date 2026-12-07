<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;

class Paciente extends Model
{
    use RegistraBitacora;

    // Esta tabla usa nombres de fecha propios, definidos en el modelo entidad-relación.
    const CREATED_AT = 'creado_en';
    const UPDATED_AT = 'actualizado_en';

    protected $table = 'pacientes';

    protected $fillable = [
        'rut', 'nombres', 'apellidos', 'fecha_nacimiento',
        'telefono', 'correo', 'prevision', 'activo',
    ];

    protected function casts(): array
    {
        return [
            'fecha_nacimiento' => 'date',
            'telefono' => 'encrypted',   // campo cifrado
            'correo' => 'encrypted',     // campo cifrado
            'activo' => 'boolean',
        ];
    }

    public function atenciones(): HasMany
    {
        return $this->hasMany(Atencion::class, 'paciente_id');
    }

    public function condicionesPrevias(): HasMany
    {
        return $this->hasMany(CondicionPrevia::class, 'paciente_id');
    }

    // Radiografías y fotos de todas las atenciones del paciente.
    public function archivosAdjuntos(): HasManyThrough
    {
        return $this->hasManyThrough(ArchivoAdjunto::class, Atencion::class, 'paciente_id', 'atencion_id');
    }

    /**
     * Estado actual del odontograma: para cada pieza, el último estado que se
     * registró en cualquier atención del paciente. Devuelve [pieza => estado].
     * Solo se guardan los cambios, por eso una pieza sin registros está «Sano».
     */
    public function odontogramaActual(): array
    {
        return OdontogramaPieza::query()
            ->join('atenciones', 'atenciones.id', '=', 'odontograma_piezas.atencion_id')
            ->where('atenciones.paciente_id', $this->id)
            ->orderBy('atenciones.fecha_atencion')
            ->orderBy('odontograma_piezas.id')
            ->get(['odontograma_piezas.numero_pieza', 'odontograma_piezas.estado'])
            ->pluck('estado', 'numero_pieza')
            ->all();
    }

    // Búsqueda por nombre (RF-10): coincide con nombres o apellidos.
    public function scopeBuscarPorNombre(Builder $query, string $texto): Builder
    {
        return $query->where(function (Builder $q) use ($texto) {
            $q->where('nombres', 'like', "%{$texto}%")
              ->orWhere('apellidos', 'like', "%{$texto}%");
        });
    }
}

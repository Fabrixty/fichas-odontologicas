<?php

namespace App\Models;

use App\Models\Concerns\RegistraBitacora;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\DB;

class Atencion extends Model
{
    use RegistraBitacora;

    protected $table = 'atenciones';

    public $timestamps = false;

    protected $fillable = [
        'paciente_id', 'user_id', 'tipo_atencion_id', 'fecha_atencion', 'motivo',
        'dolor_actual', 'fecha_ultima_atencion_previa', 'proximo_control', 'observaciones',
    ];

    protected function casts(): array
    {
        return [
            'fecha_atencion' => 'datetime',
            'fecha_ultima_atencion_previa' => 'date',
            'proximo_control' => 'date',
            'dolor_actual' => 'encrypted',    // campo cifrado
            'observaciones' => 'encrypted',   // campo cifrado
        ];
    }

    public function paciente(): BelongsTo
    {
        return $this->belongsTo(Paciente::class, 'paciente_id');
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function tipoAtencion(): BelongsTo
    {
        return $this->belongsTo(TipoAtencion::class, 'tipo_atencion_id');
    }

    public function diagnosticos(): HasMany
    {
        return $this->hasMany(Diagnostico::class, 'atencion_id');
    }

    public function tratamientos(): HasMany
    {
        return $this->hasMany(Tratamiento::class, 'atencion_id');
    }

    public function odontogramaPiezas(): HasMany
    {
        return $this->hasMany(OdontogramaPieza::class, 'atencion_id');
    }

    public function archivosAdjuntos(): HasMany
    {
        return $this->hasMany(ArchivoAdjunto::class, 'atencion_id');
    }

    /**
     * Controles pendientes (RF-15): atenciones con próximo control cuyo paciente
     * está activo y que son la atención MÁS RECIENTE de ese paciente.
     * Si el paciente ya tuvo una atención posterior, el control se da por cumplido.
     */
    public function scopeControlesPendientes(Builder $query): Builder
    {
        return $query
            ->whereNotNull('proximo_control')
            ->whereHas('paciente', fn ($q) => $q->where('activo', true))
            ->whereNotExists(function ($q) {
                $q->select(DB::raw(1))
                    ->from('atenciones as posterior')
                    ->whereColumn('posterior.paciente_id', 'atenciones.paciente_id')
                    ->whereColumn('posterior.fecha_atencion', '>', 'atenciones.fecha_atencion');
            });
    }
}

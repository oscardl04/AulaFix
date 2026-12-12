<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Equipamento extends Model
{
    public const TIPOS = [
        'ORDENADOR' => 'Ordenador',
        'PORTATIL' => 'Portátil',
        'MONITOR' => 'Monitor',
        'PROXECTOR' => 'Proxector',
        'IMPRESORA' => 'Impresora',
        'OUTRO' => 'Outro',
    ];

    public const ESTADOS = [
        'OPERATIVO' => 'Operativo',
        'AVERIADO' => 'Avariado',
        'MANTEMENTO' => 'En mantemento',
    ];

    public const CREATED_AT = 'data_alta';

    public const UPDATED_AT = null;

    protected $table = 'equipamentos';

    protected $primaryKey = 'id_equipo';

    protected $fillable = [
        'codigo_inventario',
        'tipo',
        'marca',
        'modelo',
        'numero_serie',
        'estado',
        'id_aula',
        'activo',
        'data_alta',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
            'data_alta' => 'datetime',
        ];
    }

    public function scopeDisponibles(Builder $consulta): Builder
    {
        return $consulta->where('equipamentos.activo', true)
            ->whereHas('aula', fn (Builder $aulas) => $aulas->where('activo', true));
    }

    public function aula(): BelongsTo
    {
        return $this->belongsTo(Aula::class, 'id_aula');
    }

    public function incidencias(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'id_equipo');
    }
}

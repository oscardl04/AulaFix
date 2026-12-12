<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Incidencia extends Model
{
    public const PRIORIDADES = [
        'BAIXA' => 'Baixa',
        'MEDIA' => 'Media',
        'ALTA' => 'Alta',
        'CRITICA' => 'Crítica',
    ];

    public const ESTADOS = [
        'PENDENTE' => 'Pendente',
        'EN_PROCESO' => 'En proceso',
        'RESOLTA' => 'Resolta',
    ];

    public const CREATED_AT = 'data_creacion';

    public const UPDATED_AT = 'data_actualizacion';

    protected $table = 'incidencias';

    protected $primaryKey = 'id_incidencia';

    protected $fillable = [
        'titulo',
        'descripcion',
        'prioridade',
        'estado',
        'id_creador',
        'id_equipo',
        'data_creacion',
        'data_actualizacion',
        'data_resolucion',
    ];

    protected function casts(): array
    {
        return [
            'data_creacion' => 'datetime',
            'data_actualizacion' => 'datetime',
            'data_resolucion' => 'datetime',
        ];
    }

    public function scopeVisiblesPara(Builder $consulta, Usuario $usuario): Builder
    {
        return match ($usuario->rol) {
            'SOLICITANTE' => $consulta->where('id_creador', $usuario->getKey()),
            'TECNICO' => $consulta->whereHas('tecnicosAsignados', fn (Builder $tecnicos) => $tecnicos->whereKey($usuario->getKey())),
            'ADMIN' => $consulta,
        };
    }

    public function creador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_creador');
    }

    public function equipo(): BelongsTo
    {
        return $this->belongsTo(Equipamento::class, 'id_equipo');
    }

    public function asignacions(): HasMany
    {
        return $this->hasMany(AsignacionIncidencia::class, 'id_incidencia');
    }

    public function tecnicos(): BelongsToMany
    {
        return $this->belongsToMany(Tecnico::class, 'incidencia_tecnico', 'id_incidencia', 'id_tecnico')
            ->withPivot('id_asignacion', 'id_asignador', 'data_asignacion', 'data_fin');
    }

    public function tecnicosAsignados(): BelongsToMany
    {
        return $this->tecnicos()->wherePivotNull('data_fin');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(EventoIncidencia::class, 'id_incidencia');
    }
}

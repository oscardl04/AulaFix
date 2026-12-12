<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class EventoIncidencia extends Model
{
    public const TIPOS = [
        'CREACION' => 'Creación',
        'OBSERVACION' => 'Observación',
        'CAMBIO_ESTADO' => 'Cambio de estado',
        'ASIGNACION' => 'Asignación',
        'DESASIGNACION' => 'Desasignación',
    ];

    public const CREATED_AT = 'data_evento';

    public const UPDATED_AT = null;

    protected $table = 'eventos_incidencia';

    protected $primaryKey = 'id_evento';

    protected $fillable = [
        'id_incidencia',
        'id_autor',
        'tipo',
        'descripcion',
        'estado_anterior',
        'estado_novo',
        'data_evento',
    ];

    protected function casts(): array
    {
        return [
            'data_evento' => 'datetime',
        ];
    }

    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(Incidencia::class, 'id_incidencia');
    }

    public function autor(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_autor');
    }
}

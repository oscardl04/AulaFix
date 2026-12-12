<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AsignacionIncidencia extends Model
{
    public const CREATED_AT = 'data_asignacion';

    public const UPDATED_AT = null;

    protected $table = 'incidencia_tecnico';

    protected $primaryKey = 'id_asignacion';

    protected $fillable = [
        'id_incidencia',
        'id_tecnico',
        'id_asignador',
        'data_asignacion',
        'data_fin',
    ];

    protected function casts(): array
    {
        return [
            'data_asignacion' => 'datetime',
            'data_fin' => 'datetime',
        ];
    }

    public function incidencia(): BelongsTo
    {
        return $this->belongsTo(Incidencia::class, 'id_incidencia');
    }

    public function tecnico(): BelongsTo
    {
        return $this->belongsTo(Tecnico::class, 'id_tecnico');
    }

    public function asignador(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_asignador');
    }
}

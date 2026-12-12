<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Tecnico extends Model
{
    public $timestamps = false;

    public $incrementing = false;

    protected $table = 'tecnicos';

    protected $primaryKey = 'id_usuario';

    protected $fillable = [
        'id_usuario',
        'especialidade',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(Usuario::class, 'id_usuario');
    }

    public function asignacions(): HasMany
    {
        return $this->hasMany(AsignacionIncidencia::class, 'id_tecnico');
    }

    public function incidencias(): BelongsToMany
    {
        return $this->belongsToMany(Incidencia::class, 'incidencia_tecnico', 'id_tecnico', 'id_incidencia')
            ->withPivot('id_asignacion', 'id_asignador', 'data_asignacion', 'data_fin');
    }
}

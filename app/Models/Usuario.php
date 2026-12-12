<?php

namespace App\Models;

use Database\Factories\UsuarioFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;

class Usuario extends Authenticatable
{
    /** @use HasFactory<UsuarioFactory> */
    use HasFactory;

    public const ROLES = [
        'SOLICITANTE' => 'Solicitante',
        'TECNICO' => 'Técnico',
        'ADMIN' => 'Administrador',
    ];

    public const CREATED_AT = 'data_alta';

    public const UPDATED_AT = null;

    protected $table = 'usuarios';

    protected $primaryKey = 'id_usuario';

    protected $authPasswordName = 'contrasinal_hash';

    protected $rememberTokenName = null;

    protected $hidden = ['contrasinal_hash'];

    protected $fillable = [
        'nome',
        'apelidos',
        'email',
        'contrasinal_hash',
        'rol',
        'activo',
        'data_alta',
    ];

    protected function casts(): array
    {
        return [
            'contrasinal_hash' => 'hashed',
            'activo' => 'boolean',
            'data_alta' => 'datetime',
        ];
    }

    public function tecnico(): HasOne
    {
        return $this->hasOne(Tecnico::class, 'id_usuario');
    }

    public function incidenciasCreadas(): HasMany
    {
        return $this->hasMany(Incidencia::class, 'id_creador');
    }

    public function asignacionsRealizadas(): HasMany
    {
        return $this->hasMany(AsignacionIncidencia::class, 'id_asignador');
    }

    public function eventos(): HasMany
    {
        return $this->hasMany(EventoIncidencia::class, 'id_autor');
    }
}

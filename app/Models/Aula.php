<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Aula extends Model
{
    public $timestamps = false;

    protected $table = 'aulas';

    protected $primaryKey = 'id_aula';

    protected $fillable = [
        'codigo',
        'nome',
        'localizacion',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function equipamentos(): HasMany
    {
        return $this->hasMany(Equipamento::class, 'id_aula');
    }
}

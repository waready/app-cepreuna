<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Schema;

class Periodo extends Model
{
    public function lotesBancoPreguntas()
    {
        return $this->hasMany(BancoPreguntaLote::class, 'periodos_id');
    }

    public function scopeActivo($query)
    {
        return $query->where(function ($query) {
            $estadoColumn = $query->getModel()->qualifyColumn('estado');

            $query->where($estadoColumn, '1')
                ->orWhere($estadoColumn, 1)
                ->orWhere($estadoColumn, 'activo');
        });
    }

    public static function actual()
    {
        if (Schema::hasColumn((new static())->getTable(), 'es_actual')) {
            return static::query()->where('es_actual', true)->first();
        }

        return static::query()
            ->activo()
            ->orderByDesc((new static())->qualifyColumn('id'))
            ->first();
    }

    public function esIntensivoVirtual(): bool
    {
        return $this->codigo === '2027-INTENSIVO';
    }

    public function numerosCuota(): array
    {
        return $this->esIntensivoVirtual() ? [0, 1, 2] : [0, 1, 2, 3, 4];
    }
}

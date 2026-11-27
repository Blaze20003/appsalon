<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Cita extends Model 
{ 

    use HasFactory;

    protected $table = 'citas';

    public const UPDATED_AT = null;

    protected $fillable = [
        'fecha',
        'hora',
        'usuarioId',
        'total',
        'estado',
    ];

    public function usuario()
    {
        return $this->belongsTo(Usuario::class, 'usuarioId');
    }

    public function servicios()
    {
        return $this->belongsToMany(Servicio::class, 'citasservicios', 'citaId', 'servicioId');
    }
}


{
    //
}

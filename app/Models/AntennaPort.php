<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AntennaPort extends Model
{
    use HasFactory;

    protected $primaryKey = 'antenna_no';
    public $incrementing = false;
    protected $keyType = 'int';
    
    // Disable timestamps if your table doesn't have created_at/updated_at columns
    public $timestamps = false;

    protected $fillable = [
        'antenna_no',
        'port_name',
    ];

    protected $casts = [
        'antenna_no' => 'integer',
    ];

    public static function getPortName($antennaNo)
    {
        $port = self::find($antennaNo);
        return $port ? $port->port_name : "Antenna " . $antennaNo;
    }

    public static function getPortMap()
    {
        return self::all()->pluck('port_name', 'antenna_no')->toArray();
    }

}
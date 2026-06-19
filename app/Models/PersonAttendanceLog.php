<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class PersonAttendanceLog extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $fillable = ['person_id', 'epc_tag', 'antenna_no', 'direction', 'logged_at', 'paired_log_id'];

    protected $casts = ['logged_at' => 'datetime'];

    public function person()
    {
        return $this->belongsTo(Person::class);
    }
}

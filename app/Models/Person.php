<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Person extends Model
{
    use HasFactory;

    protected $fillable = ['epc_tag', 'employee_no', 'full_name', 'department', 'status'];

    public function logs()
    {
        return $this->hasMany(PersonAttendanceLog::class);
    }

    public static function findByEpc(string $epc): ?self
    {
        return self::where('epc_tag', $epc)->first();
    }
}

<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MunicipalHoliday extends Model
{
    protected $fillable = ['municipality_id', 'holiday_date', 'name'];

    protected function casts(): array
    {
        return ['holiday_date' => 'date'];
    }
}

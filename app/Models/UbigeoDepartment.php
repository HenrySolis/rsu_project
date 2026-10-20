<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class UbigeoDepartment extends Model
{
    protected $fillable = ['name', 'code'];

    public function provinces(): HasMany
    {
        return $this->hasMany(UbigeoProvince::class, 'department_id');
    }
}

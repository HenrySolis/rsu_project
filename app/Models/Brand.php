<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Brand extends Model
{
    protected $fillable = ['name', 'description', 'logo'];

    public function brandModels(): HasMany
    {
        return $this->hasMany(BrandModel::class);
    }
}

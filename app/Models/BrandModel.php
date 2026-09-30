<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BrandModel extends Model
{
    protected $table = 'brandmodels';

    protected $fillable = ['brand_id', 'name', 'description'];

    public function brand(): BelongsTo
    {
        return $this->belongsTo(Brand::class);
    }
}

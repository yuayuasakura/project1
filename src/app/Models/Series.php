<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Series extends Model
{
    public $timestamps = false;
    protected $table = 'series';

    public function goods(): HasMany
    {
        return $this->hasMany(Goods::class);
    }
}

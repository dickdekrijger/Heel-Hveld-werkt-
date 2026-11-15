<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PostcodeLocation extends Model
{
    protected $primaryKey = 'postcode';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = ['postcode', 'latitude', 'longitude', 'city'];

    protected function casts(): array
    {
        return ['latitude' => 'float', 'longitude' => 'float'];
    }
}

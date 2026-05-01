<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class RepairMaster extends Model
{
    protected $table = 'repair_master';

    protected $fillable = [
        'name',
        'price',
        'notes',
    ];

    public function payments()
    {
        return $this->hasMany(Tenant::class);
    }
}

<?php

namespace App\Models;

use App\Models\Room;
use Illuminate\Database\Eloquent\Model;

class Property extends Model
{
    protected $fillable = [
        'user_id',
        'name',
        'address',
    ];

    protected $appends = [
        'total_rooms',
        'total_empty_rooms',
        'total_rent_payment',
        // 'total_repair_payment',
    ];

    // Relationship back to the owner
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Relationship to rooms
    public function rooms()
    {
        return $this->hasMany(Room::class);
    }

    public function getTotalRoomsAttribute()
    {
        return $this->rooms()->count();
    }

    public function getTotalEmptyRoomsAttribute()
    {
        return $this->rooms()->whereDoesntHave('tenants')->count();
    }

    public function getTotalRentPaymentAttribute()
    {
        return $this->rooms()->with('payments')->get()->sum('total_rent_payment');
    }
}

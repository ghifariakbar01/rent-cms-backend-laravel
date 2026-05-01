<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;

class Room extends Model
{
    protected $fillable = [
        'property_id',
        'room_name',
        'rent_due',
        'rent_price',
    ];

    protected $appends = [
        'tenants_qty',
        'is_occupied',
        'total_rent_payment',
        'total_repair_payment',
        'lease_start',
        'lease_end',
        'repair_count',
        'date_last_repair',
        'days_until_lease_end',
    ];

    public function getDaysUntilLeaseEndAttribute()
    {
        if ($this->tenants()->exists())
            return (int) (
                Carbon::now()->diffInDays(Carbon::parse($this->tenants()->latest()->first()->lease_end))
            );
    }

    public function getLeaseStartAttribute()
    {
        if ($this->tenants()->exists())
            return $this->tenants()->latest()->first()->lease_start;

    }

    public function getLeaseEndAttribute()
    {
        if ($this->tenants()->exists())
            return $this->tenants()->latest()->first()->lease_end;
    }

    public function getTenantsQtyAttribute()
    {
        return $this->tenants()->count();
    }

    public function getIsOccupiedAttribute()
    {
        return $this->tenants()->exists();
    }

    public function getTotalRentPaymentAttribute()
    {
        return (integer) $this->payments()->sum('payment_amount') - $this->repairPayments();
        ;
    }

    private function repairPayments()
    {
        return $this->repairRequests()
            ->has('payments')
            ->with('payments')
            ->get()
            ->sum(fn($r) => $r->payments->payment_amount ?? 0);
    }

    public function getTotalRepairPaymentAttribute()
    {
        return $this->repairPayments();
    }

    public function getDateLastRepairAttribute()
    {
        return $this->repairRequests()->orderBy('id', 'desc')
            ->value('repair_done_date');
        ;
    }

    public function getRepairCountAttribute()
    {
        return $this->repairRequests()->count();
        ;
    }

    // Relationships
    public function tenants()
    {
        return $this->hasMany(Tenant::class);
    }

    public function payments()
    {
        return $this->hasMany(Payment::class, 'room_id');
    }

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function repairRequests()
    {
        return $this->hasMany(RepairRequest::class, 'room_id');
    }
}

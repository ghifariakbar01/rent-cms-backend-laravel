<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Log;

class Tenant extends Model
{
    protected $fillable = [
        'room_id',
        'name',
        'nik',
        'dob',
        'occupation',
        'address',
        'phone',
        'email',
        'security_deposit',
        'penalty_cause',
        'penalty_fee',
        'lease_start',
        'lease_end',
    ];

    protected $casts = [
        'dob' => 'date',
        'lease_start' => 'date',
        'lease_end' => 'date',
    ];

    protected $appends = [
        'age',
        // 'is_active',
        'due_payment',
        'days_until_lease_end',
        'can_publish_new_rent',
        'payment_total_gross',
        'payment_total_nett',
        'payment_repair_total',
        'repair_count',
    ];

    public function getAgeAttribute()
    {
        return $this->dob ? Carbon::parse($this->dob)->age : null;
    }

    public function getPaymentTotalGrossAttribute()
    {
        return $this->payments()->get()->sum('payment_amount');
    }

    public function getPaymentTotalNettAttribute()
    {
        $ids = $this->repairRequests()->pluck('payment_id')->toArray();

        $p = $this->payments()->whereNotIn('id', $ids)->get();

        return $p->sum('payment_amount');
    }

    public function getPaymentRepairTotalAttribute()
    {
        return $this->repairRequests()->whereNotNull('payment_id')
            ->with('payments')
            ->get()
            ->sum(fn($r) => $r->payments->payment_amount ?? 0);
    }

    public function getRepairCountAttribute()
    {
        return $this->repairRequests()->count();
    }

    public function room()
    {
        return $this->belongsTo(Room::class);
    }
    public function payments()
    {
        return $this->hasMany(Payment::class);
    }

    public function repairRequests()
    {
        return $this->hasMany(RepairRequest::class);
    }

    public function getDuePaymentAttribute()
    {
        $q = $this->payments()
            ->whereMonth('created_at', Carbon::now()->month)
            ->where('is_payment_complete', false);

        return $q->get()->first();
    }
    public function getDaysUntilLeaseEndAttribute()
    {
        $date1 = Carbon::now();
        $date2 = Carbon::parse($this->lease_end);
        return (int) ($date1->diffInDays($date2));
    }

    public function getCanPublishNewRentAttribute()
    {
        return $this->days_until_lease_end < 14;
    }
}

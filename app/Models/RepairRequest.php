<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/***
     $table->foreignId('repair_master_id')->constrained('repair_master');
     $table->foreignId('room_id')->constrained('rooms');
     $table->string('notes');
     $table->integer('extra_payment_amount');
     $table->foreignId('payment_id')->nullable()->constrained('payments');    
     $table->foreignId('tenant_id')->constrained('tenants');
     $table->date('repair_start_date')->nullable();
     $table->date('repair_done_date')->nullable();
*/

class RepairRequest extends Model
{
    protected $fillable = [
        'parent_id',
        'repair_master_id',
        'room_id',
        'notes',
        'payment_id',
        'tenant_id',
        'total_payment_amount',
        'extra_payment_amount'
    ];

    protected $appends = [
        'repair_request_by',
        'repair_master',
        'repair_room_name',
    ];

    // Relationships
    public function repairMaster()
    {
        return $this->belongsTo(RepairMaster::class);
    }

    public function rooms()
    {
        return $this->belongsTo(Room::class);
    }

    public function payments()
    {
        return $this->belongsTo(Payment::class, 'payment_id');
    }

    public function tenants()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function getRepairRequestByAttribute()
    {
        $tenant = Tenant::find($this->tenant_id);
        return $tenant?->name;
    }

    public function getRepairMasterAttribute()
    {
        return RepairMaster::find($this->repair_master_id);
    }

    public function getRepairRoomNameAttribute()
    {
        $room = Room::find($this->room_id);
        return $room->room_name;
    }
}

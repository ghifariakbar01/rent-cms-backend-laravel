<?php

namespace App\Models;

use App\Models\Room;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Payment extends Model
{
    protected $fillable = [
        'tenant_id',
        'room_id',
        'payment_amount',
        'notes',
        'is_payment_complete',
        'payment_amount_left',
        'past_incomplete_payment_id',
    ];

    protected $appends = [
        'paid_by',
        'payment_room_name',
    ];

    public function getPaidByAttribute()
    {
        return Tenant::find($this->tenant_id)->name;
    }

    public function getPaymentRoomNameAttribute()
    {
        return Room::find($this->room_id)->room_name;
    }

    protected static function booted()
    {
        static::created(callback: function ($curr) {
            $p = Payment::where('tenant_id', $curr['tenant_id']);
            $e = $p->where('is_payment_complete', false)->exists();
            if ($e) {
                return self::gradualPayment($curr);
            }
        });
    }

    private static function gradualPayment($curr)
    {
        $t = Payment::where('tenant_id', $curr['tenant_id']);
        $ipc = $t->where('is_payment_complete', false)
            ->orderBy('id', 'desc')->first();

        if ($ipc) {
            return self::handlePreviousPayment($curr, $ipc);
        }
    }

    private static function handlePreviousPayment($curr, $prev): void
    {
        if ($curr['payment_amount'] < $prev['payment_amount_left']) {
            $debt = $prev['payment_amount_left'] - $curr['payment_amount'];
            // payment still incomplete
            $curr->updateQuietly([
                'is_payment_complete' => false,
                'payment_amount_left' => $debt,
                'past_incomplete_payment_id' => $prev['id'],
            ]);
        } else if ($curr['payment_amount'] === $prev['payment_amount_left']) {
            // payment completed
            $curr->updateQuietly([
                'is_payment_complete' => true,
                'payment_amount_left' => 0,
                'past_incomplete_payment_id' => $prev['id'],
            ]);

            $tenantId = $curr->tenant_id;

            DB::table('payments')
                ->where('tenant_id', $tenantId)
                ->where('is_payment_complete', false)
                ->update(['is_payment_complete' => true]);
        }

        return;
    }


    // Relationship
    public function tenant()
    {
        return $this->belongsTo(Tenant::class);
    }

    public function rooms()
    {
        return $this->belongsTo(Room::class, 'room_id', 'id');
    }
}

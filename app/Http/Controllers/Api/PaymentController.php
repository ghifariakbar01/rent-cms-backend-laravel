<?php

namespace App\Http\Controllers\Api;

use App\Models\Payment;
use App\Models\RepairMaster;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class PaymentController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'property_id' => 'required|integer',
            'room_id' => 'required|integer',
        ]);

        $room = $request
            ->user()
            ->properties()
            ->find($validated['property_id'])
            ->rooms()
            ->find($validated['room_id']);

        if (!$room) {
            return response()->json(['message' => 'Data not found'], 403);
        }

        return response()->json([
            "message" => "Sukses",
            "data" => $room->payments->all(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|integer',
            'tenant_id' => 'required|integer',
            'payment_amount' => 'required|integer',
        ]);

        $response = $this->pendingPenaltyPayment($validated);
        if ($response) {
            return $response;
        }

        $room = Room::firstWhere('id', $validated['room_id']);

        $pendingPayments = Payment::where('tenant_id', $validated['tenant_id'])
            ->where('room_id', $room['id'])
            ->where('is_payment_complete', false)
            ->orderBy('id', 'desc')
            ->first();

        $p = $this->pendingRentPayment($validated, $pendingPayments);
        if ($p) {
            return $p;
        }

        $t = Tenant::find($validated['tenant_id']);
        if ($t['days_until_lease_end']) {
            $d = Carbon::now()->addDays(13);
            return response()->json([
                'message' => "Payment cannot be made. Try in {$d->toIso8601String()}",
            ], status: 403);
        }

        if ($validated['payment_amount'] > $room['rent_price']) {
            return response()->json([
                'message' => 'Payment amount exceeds required number',
            ], status: 403);
        } else if ($validated['payment_amount'] < $room['rent_price']) {
            $debt = $room['rent_price'] - $validated['payment_amount'];
            return response()->json([
                'message' => 'Incomplete payment for rent',
                'data' => Payment::create([
                    ...$validated,
                    'is_payment_complete' => false,
                    'payment_amount_left' => $debt,
                    $pendingPayments ? ['past_incomplete_payment_id' => $pendingPayments['id']] : null,
                ]),
            ], status: 201);
        } else if ($validated['payment_amount'] === $room['rent_price']) {
            return response()->json([
                'message' => 'Payment for rent completed',
                'data' => Payment::create([
                    ...$validated,
                    'is_payment_complete' => true,
                    'payment_amount_left' => 0,
                    'past_incomplete_payment_id' => null,
                ])
            ], 201);
        } else {

        }
    }

    public function pendingRentPayment(array $validated, ?Payment $pendingPayments = null)
    {
        if ($pendingPayments) {
            if ($validated['payment_amount'] === 0) {
                return response()->json([
                    'message' => 'IT CEM kontol',
                ], status: 403);
            }

            $paymentLeft = $pendingPayments['payment_amount_left'];

            if ($validated['payment_amount'] > $paymentLeft) {
                return response()->json([
                    'message' => 'Payment amount exceeds required number',
                    'payment' => $pendingPayments,
                ], status: 403);
            } else if ($validated['payment_amount'] < $paymentLeft) {
                $debt = $paymentLeft - $validated['payment_amount'];
                return response()->json([
                    'message' => 'Incomplete payment still for rent',
                    'data' => Payment::create([
                        ...$validated,
                        'is_payment_complete' => false,
                        'payment_amount_left' => $debt,
                        'past_incomplete_payment_id' =>
                            $pendingPayments ?
                            $pendingPayments['id'] : null,
                    ]),
                ], status: 201);
            } else if ($validated['payment_amount'] === $paymentLeft) {
                Payment::where('tenant_id', $validated['tenant_id'])
                    ->where('is_payment_complete', false)
                    ->update(['is_payment_complete' => true]);

                $t = Tenant::find($validated['tenant_id']);
                if ($t) {
                    $t->update([
                        'lease_end' => Carbon::parse($t->lease_end)->addMonth()
                    ]);
                }

                return response()->json([
                    'message' => 'Payment for pending rents completed',
                    'data' => Payment::create([
                        ...$validated,
                        'is_payment_complete' => true,
                        'payment_amount_left' => 0,
                        'past_incomplete_payment_id' => null
                    ])
                ], status: 201);
            }
        }
    }



    public function repair(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|integer',
            'tenant_id' => 'required|integer',
            'repair_master_id' => 'required|integer',
            'notes' => 'required|string',
            'payment_amount' => 'required|integer'
        ]);

        $response = $this->pendingPenaltyPayment($validated);
        if ($response)
            return $response;


        $repair_master = RepairMaster::firstWhere('id', '=', $validated['repair_master_id']);

        $price = 0;
        $debt = 0;


        $pendingPayments = $this->pendingRepairPayment($validated);
        if ($pendingPayments) {
            $price = $pendingPayments['payment_amount_left'];
            $debt = $pendingPayments['payment_amount_left'] - $validated['payment_amount'];
        } else {
            $price = $repair_master['price'];
            $debt = $repair_master['price'] - $validated['payment_amount'];
        }

        \Log::info("existing payment", [
            $pendingPayments
        ]);

        if ($validated['payment_amount'] > $price) {
            return response()->json([
                'message' => 'Payment amount exceeds required number',
            ], status: 403);
        } else if ($validated['payment_amount'] < $price) {
            return response()->json([
                'message' => 'Incomplete payment for repair',
                'data' => Payment::create([
                    ...$validated,
                    'is_payment_complete' => false,
                    'payment_amount_left' => $debt,
                    $pendingPayments ? ['past_incomplete_payment_id' => $pendingPayments['id']] : null,
                ])
            ], 201);
        } else if ($validated['payment_amount'] === $price) {
            if ($pendingPayments) {
                Payment::where('tenant_id', $validated['tenant_id'])
                    ->whereNotNull('repair_master_id')
                    ->where('is_payment_complete', false)
                    ->update(['is_payment_complete' => true]);
            }
            return response()->json([
                'message' => 'Payment for repair completed',
                'data' => Payment::create([
                    ...$validated,
                    'is_payment_complete' => true,
                    'payment_amount_left' => 0,
                    'past_incomplete_payment_id' => null
                ])
            ], status: 201);
        }
    }

    public function pendingRepairPayment(array $validated)
    {
        return Payment::where('tenant_id', $validated['tenant_id'])
            ->whereNotNull('repair_master_id')
            ->where('is_payment_complete', false)
            ->orderBy('id', 'desc')
            ->first();
    }

    public function pendingPenaltyPayment(array $validated)
    {
        $penalty = Tenant::where('id', $validated['tenant_id'])
            ->get(['penalty_fee', 'penalty_cause']);

        \Log::info("penalty object", [
            $penalty
        ]);

        if ($penalty->value('penalty_fee')) {
            return response()->json([
                "message" => "You have a pending penalty",
                "data" => $penalty,
            ], 403);
        }
    }

    public function payPenalty(Request $request)
    {
        $validated = $request->validate([
            'tenant_id' => 'required|integer',
            'payment_amount' => 'required|integer'
        ]);

        $tenant = Tenant::firstWhere('id', '=', $validated['tenant_id']);
        $price = $tenant->value('penalty_fee');

        if ($tenant) {
            if ($validated['payment_amount'] === $price) {
                Payment::create(
                    [
                        ...$validated,
                        'room_id' => $tenant->room_id,
                        'notes' => "Penalty payment fee for {$tenant->penalty_cause}",
                        'is_payment_complete' => true,
                    ]
                );

                $tenant->update(['penalty_cause' => null]);
                $tenant->update(['penalty_fee' => null]);

                return response()->json([
                    "message" => "Success",
                    "data" => $tenant
                ]);
            } else {
                return response()->json([
                    "message" => "Amount incorrect",
                ], 403);
            }
        } else {
            return response()->json([
                "message" => "No penalty for tenant.",
            ], 403);
        }
    }


    public function show(string $id)
    {
        //
    }


    public function update(Request $request, string $id)
    {
        //
    }


    public function destroy(string $id)
    {
        //
    }
}

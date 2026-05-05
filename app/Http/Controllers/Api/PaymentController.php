<?php

namespace App\Http\Controllers\Api;

use App\Models\Payment;
use App\Models\RepairMaster;
use App\Models\RepairRequest;
use App\Models\Room;
use App\Models\Tenant;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Log;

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
            return response()->json(
                ['message' => 'Data not found'],
                403
            );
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
                    'past_incomplete_payment_id' =>
                        $pendingPayments ? $pendingPayments['id'] : null,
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

    public function pendingRentPayment(array $validated, ?Payment $p = null)
    {
        if (!$p)
            return null;

        $amount = $p['payment_amount_left'];
        $curr_amount = $validated['payment_amount'];

        if ($curr_amount > $amount) {
            return response()->json([
                'message' => 'Payment amount exceeds required number',
                'payment' => $p,
            ], status: 403);
        } else if ($curr_amount < $amount) {
            $debt = $amount - $curr_amount;
            return response()->json([
                'message' => 'Incomplete payment still for rent',
                'data' => Payment::create([
                    ...$validated,
                    'is_payment_complete' => false,
                    'payment_amount_left' => $debt,
                    'notes' => 'Incomplete payment for rent',
                    'past_incomplete_payment_id' =>
                        $p ?
                        $p['id'] : null,
                ]),
            ], status: 201);
        } else if ($curr_amount === $amount) {
            Payment::where('tenant_id', $validated['tenant_id'])
                ->where('is_payment_complete', false)
                ->update(['is_payment_complete' => true]);

            $t = Tenant::find($validated['tenant_id']);
            $cle = Carbon::parse($t->lease_end);

            if ($t) {
                $t->update([
                    'lease_end' => $cle->addMonth()
                ]);
            }

            $cle_prev = $cle->subMonth();
            return response()->json([
                'message' => 'Payment for pending rents completed',
                'data' => Payment::create([
                    ...$validated,
                    'is_payment_complete' => true,
                    'payment_amount_left' => 0,
                    'past_incomplete_payment_id' => $p ? $p['id'] : null,
                    'notes' => "Rent payment for {$cle_prev->localeMonth},{$cle_prev->year}",
                ])
            ], status: 201);
        }
    }

    public function repair(Request $request)
    {
        $validated = $request->validate([
            'repair_request_id' => 'required|integer',
            'payment_amount' => 'required|integer'
        ]);

        $rr = RepairRequest::firstWhere('id', $validated['repair_request_id']);
        $price = $rr->total_payment_amount;

        if ($validated['payment_amount'] !== $price) {
            return response()->json([
                'message' => 'Amount incorrect',
            ], 403);
        } else if ($validated['payment_amount'] === $price) {
            $p = Payment::create([
                ...$validated,
                'room_id' => $rr->room_id,
                'tenant_id' => $rr->tenant_id,
                'repair_master_id' => $rr->repair_master_id,
                'notes' => "Payment repair cost for $rr->notes}",
                'is_payment_complete' => true,
                'payment_amount_left' => 0,
                'past_incomplete_payment_id' => null
            ]);

            if ($p) {
                $rr->update([
                    'payment_id' => $p->id
                ]);
            }
            return response()->json([
                'message' => 'Payment for repair completed',
                'data' => $p
            ], status: 201);
        }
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

        $tenant = Tenant::firstWhere('id', $validated['tenant_id']);
        $price = $tenant->penalty_fee;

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

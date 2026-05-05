<?php

namespace App\Http\Controllers\Api;

use App\Models\Payment;
use App\Models\RepairMaster;
use App\Models\RepairRequest;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RepairRequestController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'sometimes|integer|exists:rooms,id'
        ]);

        $query = RepairRequest::where('room_id', $validated['room_id']);

        return response()->json([
            "message" => "Sukses",
            "data" => $query->get()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'required|integer',
            'tenant_id' => 'required|integer',
            'repair_master_id' => 'required|integer',
            'notes' => 'required|string',
            'extra_payment_amount' => 'required|integer',
        ]);

        $p1 = RepairMaster::findOrFail($validated['repair_master_id']);
        $price = $p1->price;

        $t = $price + $validated['extra_payment_amount'];
        $q = RepairRequest::create([
            ...$validated,
            'total_payment_amount' => $t
        ]);
        return response()->json([
            "message" => 'Sukses',
            "data" => $q
        ]);
    }

    public function additional(Request $request)
    {
        $validated = $request->validate([
            'parent_id' => 'required|integer',
            'repair_master_id' => 'required|integer',
            'notes' => 'required|string',
            'extra_payment_amount' => 'required|integer',
        ]);

        $r = RepairRequest::findOrFail($validated['parent_id']);

        $q = RepairRequest::create([
            ...$validated,
            'room_id' => $r->room_id,
            'tenant_id' => $r->tenant_id,
            'total_payment_amount' => $validated['extra_payment_amount'],
        ]);

        return response()->json([
            "message" => 'Sukses',
            "data" => $q
        ]);
    }

    public function processPayment(Request $request)
    {
        $validated = $request->validate([
            'id' => 'required|integer',
            'payment_amount' => 'required|integer',
        ]);


        $r = RepairRequest::findOrFail($validated['id']);

        if ($validated['payment_amount'] !== $r['total_payment_amount']) {
            return response()->json([
                "message" => "Incorrect amount",
            ], 403);
        }

        $required_values = [
            'room_id' => $r['room_id'],
            'tenant_id' => $r['tenant_id'],
            'repair_master_id' => $r['repair_master_id'],
            'notes' => $r['notes'],
            'payment_amount' => $validated['payment_amount'],
        ];

        $q2 = Payment::create([
            ...$required_values,
            'is_payment_complete' => true,
            'payment_amount_left' => 0,
        ]);

        $q3 = $r->update(['payment_id' => $q2['id']]);

        if ($q3) {
            return response()->json([
                "message" => 'Sukses',
                "data" => $q2
            ]);
        } else {
            return response()->json([
                "message" => 'Error',

            ], 403);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(RepairRequest $repairRequest)
    {
        $validated = $repairRequest->validate([
            'room_id' => 'sometimes|integer|exists:rooms,id'
        ]);

        $q = RepairRequest::where('room_id', $validated['room_id']);

        return response()->json([
            "message" => 'Sukses',
            "data" => $q->get()
        ]);
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, RepairRequest $repairRequest)
    {
        $validated = $request->validate([
            'repair_start_date' => 'sometimes|date',
            'repair_done_date' => 'sometimes|date',
        ]);

        $q = $repairRequest->update($validated);

        return response()->json([
            "message" => 'Sukses',
            "data" => $q,
        ]);
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(RepairRequest $repairRequest)
    {
        //
    }
}

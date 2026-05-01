<?php

namespace App\Http\Controllers\Api;

use App\Models\Tenant;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class TenantController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'room_id' => 'sometimes|integer|exists:rooms,id',
            'is_due_details' => 'sometimes|boolean',
        ]);

        $query = Tenant::where('room_id', $validated['room_id']);

        if ($validated['is_due_details']) {
            return response()->json([
                'message' => 'Sukses',
                'data' => $query->select(
                    [
                        'id',
                        'name',
                        'lease_end',
                        'security_deposit',
                    ]
                )

                    ->get()
                    ->setHidden(['age'])
            ]);
        } else {
            return response()->json([
                'message' => 'Sukses',
                'data' => $query->get()
            ]);
        }



    }

    public function penalty(Request $request)
    {
        Tenant::where(
            'id',
            $request['tenant_id'],
        )->update(
                ['penalty_cause' => $request['penalty_cause'], 'penalty_fee' => $request['penalty_fee']]
            );

        return response()->json([
            'message' => 'Sukses',
            'data' => Tenant::find($request['tenant_id'])
        ]);
    }


    public function store(Request $request)
    {
        $validated = $request->validate([
            'property_id' => 'required|integer',
            'room_id' => 'required|integer',
            'name' => 'required|string',
            'nik' => 'required|string',
            'dob' => 'required|date',
            'phone' => 'required|string',
            'occupation' => 'required|string',
            'address' => 'required|string',
            'email' => 'sometimes|string',
            'lease_start' => 'required|date',
            'lease_end' => 'required|date',
            'security_deposit' => 'sometimes|integer'
        ]);

        $property = $request->user()->properties()->find($validated['property_id']);

        if (!$property) {
            return response()->json([
                'message' => 'Property not found or unauthorized'
            ], 403);
        }

        $room = $property->rooms()->find($validated['room_id']);

        if (!$room) {
            return response()->json([
                'message' => 'Room not found or unauthorized'
            ], 403);
        }

        $tenant = $room->tenants()->create($validated);

        return response()->json([
            'message' => 'Tenant created successfully',
            'data' => $tenant
        ], 201);

    }

    /**
     * Display the specified resource.
     */
    public function show(string $id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(Request $request, string $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        //
    }
}

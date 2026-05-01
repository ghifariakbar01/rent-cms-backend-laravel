<?php

namespace App\Http\Controllers\Api;

use App\Models\Property;
use App\Models\Room;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RoomController extends Controller
{
    public function index(Request $request)
    {
        $validated = $request->validate([
            'property_id' => 'sometimes|integer|exists:properties,id'
        ]);

        $query = Room::where('property_id', $validated['property_id']);

        return response()->json([
            "message" => "Sukses",
            "data" => $query->get()
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate([
            'property_id' => 'required|integer',
            'room_name' => 'required|string|max:255',
            'rent_price' => 'required|integer',
            'rent_due' => 'required|date',
        ]);

        $property = $request->user()->properties()->find($validated['property_id']);

        if (!$property) {
            return response()->json([
                'message' => 'Property not found or unauthorized'
            ], 403);
        }

        $room = $property->rooms()->create($validated);

        return response()->json([
            'message' => 'Room created successfully',
            'data' => $room
        ], 201);
    }


    public function show(string $id)
    {
        $room = Room::find($id);
        if (!$room) {
            return response()->json(
                ['message' => 'Data tidak ditemukan'],
                404
            );
        }
        return response()->json([
            'message' => 'Sukses',
            'data' => $room,
        ]);
    }


    public function update(Request $request, string $id)
    {
        $room = Room::find($id);
        if (!$room) {
            return response()->json(
                ['message' => 'Data tidak ditemukan'],
                404
            );
        }

        $validated = $request->validate([
            'room_name' => 'required|string|max:255',
            'rent_due' => 'required|datetime',
            'rent_price' => 'required|integer',
        ]);

        $room->update(attributes: $validated);

        return response()->json([
            'message' => 'Sukses',
            'data' => $room,
        ]);
    }


    public function destroy(string $id)
    {
        $room = Room::delete($id);
        if (!$room) {
            return response()->json(
                ['message' => 'Data tidak ditemukan'],
                404
            );
        }
        return response()->json([
            'message' => 'Sukses',
        ], status: 204);
    }
}

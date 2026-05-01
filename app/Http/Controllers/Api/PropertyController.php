<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        return response()->json([
            "message" => "Sukses",
            "data" => $request->user()->properties,
        ]);
    }
    public function store(Request $request)
    {
        $validated = $request->validate(rules: [
            'name' => 'required|string|max:255',
            'address' => 'required|string',
        ]);

        $property = $request->user()->properties()->create($validated);

        return response()->json([
            "message" => "Sukses",
            "data" => $property,
        ], 201);
    }
    public function show(string $id)
    {
        $property = Property::find($id);
        if (!$property) {
            return response()->json(
                ['message' => 'Data tidak ditemukan'],
                404
            );
        }
        return response()->json([
            'message' => 'Sukses',
            'data' => $property,
        ]);
    }
    public function update(Request $request, string $id)
    {
        $property = Property::find($id);

        if (!$property) {
            return response()->json(
                ['message' => 'Data tidak ditemukan'],
                404
            );
        }

        if ($property->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Unauthorized'
            ], 403);
        }

        $validated = $request->validate([
            'name' => 'sometimes|string|max:255',
            'address' => 'sometimes|string',
        ]);

        $property->update(attributes: $validated);

        return response()->json([
            'message' => 'Sukses',
            'data' => $property,
        ]);
    }
    public function destroy(string $id)
    {
        $property = Property::delete($id);
        if (!$property) {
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

<?php

namespace App\Http\Controllers\Api;

use App\Models\RepairMaster;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;

class RepairMasterController extends Controller
{
    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        return response()->json(
            [
                "Message" => "Sukses",
                "data" => RepairMaster::all()
            ]
        );
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string',
            'price' => 'required|integer'
        ]);

        return response()->json(
            [
                "Message" => "Sukses",
                "data" => RepairMaster::create(
                    [
                        "name" => $validated['name'],
                        "price" => $validated['price'],
                    ]
                )
            ]
        );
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
        $validated = $request->validate([
            'name' => 'required|string',
            'price' => 'required|integer',
            'notes' => 'required|string',
        ]);

        return response()->json(
            [
                "Message" => "Sukses",
                "data" => RepairMaster::
                    where('id', $id)->
                    update(
                        [
                            "name" => $validated['name'],
                            "price" => $validated['price'],
                            "notes" => $validated['notes'],
                        ]
                    )
            ]
        );
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(string $id)
    {
        $property = RepairMaster::delete($id);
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

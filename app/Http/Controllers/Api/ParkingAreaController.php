<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParkingArea;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class ParkingAreaController extends Controller
{
    /**
     * Display a listing of parking areas
     */
    public function index(Request $request)
    {
        $query = ParkingArea::query();

        // Filter by vehicle type
        if ($request->has('vehicle_type')) {
            $query->where('vehicle_type', $request->vehicle_type);
        }

        // Filter active only
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $areas = $query->get();

        return response()->json([
            'success' => true,
            'data' => $areas
        ]);
    }

    /**
     * Store a newly created parking area
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'area_name' => 'required|string|max:255',
            'capacity' => 'required|integer|min:1',
            'vehicle_type' => 'required|in:motor,mobil,bus,truk',
            'status' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $area = ParkingArea::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Area parkir berhasil ditambahkan',
            'data' => $area
        ], 201);
    }

    /**
     * Display the specified parking area
     */
    public function show($id)
    {
        $area = ParkingArea::with(['activeTransactions.vehicle'])->find($id);

        if (!$area) {
            return response()->json([
                'success' => false,
                'message' => 'Area parkir tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $area
        ]);
    }

    /**
     * Update the specified parking area
     */
    public function update(Request $request, $id)
    {
        $area = ParkingArea::find($id);

        if (!$area) {
            return response()->json([
                'success' => false,
                'message' => 'Area parkir tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'area_name' => 'required|string|max:255',
            'capacity' => 'required|integer|min:1',
            'vehicle_type' => 'required|in:motor,mobil,bus,truk',
            'status' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $area->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Area parkir berhasil diupdate',
            'data' => $area
        ]);
    }

    /**
     * Remove the specified parking area
     */
    public function destroy($id)
    {
        $area = ParkingArea::find($id);

        if (!$area) {
            return response()->json([
                'success' => false,
                'message' => 'Area parkir tidak ditemukan'
            ], 404);
        }

        // Check if area has active transactions
        if ($area->activeTransactions()->count() > 0) {
            return response()->json([
                'success' => false,
                'message' => 'Tidak dapat menghapus area yang masih memiliki kendaraan aktif'
            ], 400);
        }

        $area->delete();

        return response()->json([
            'success' => true,
            'message' => 'Area parkir berhasil dihapus'
        ]);
    }
}

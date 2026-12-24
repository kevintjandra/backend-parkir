<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Tariff;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class TariffController extends Controller
{
    /**
     * Display a listing of tariffs
     */
    public function index()
    {
        $tariffs = Tariff::all();

        return response()->json([
            'success' => true,
            'data' => $tariffs
        ]);
    }

    /**
     * Store a newly created tariff
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'vehicle_type' => 'required|in:motor,mobil,bus,truk|unique:tariffs,vehicle_type',
            'initial_rate' => 'nullable|numeric|min:0',
            'hourly_rate' => 'required|numeric|min:0',
            'lost_ticket_fee' => 'nullable|numeric|min:0',
            'status' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $tariff = Tariff::create($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Tarif berhasil ditambahkan',
            'data' => $tariff
        ], 201);
    }

    /**
     * Display the specified tariff
     */
    public function show($id)
    {
        $tariff = Tariff::find($id);

        if (!$tariff) {
            return response()->json([
                'success' => false,
                'message' => 'Tarif tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $tariff
        ]);
    }

    /**
     * Update the specified tariff
     */
    public function update(Request $request, $id)
    {
        $tariff = Tariff::find($id);

        if (!$tariff) {
            return response()->json([
                'success' => false,
                'message' => 'Tarif tidak ditemukan'
            ], 404);
        }

        $validator = Validator::make($request->all(), [
            'vehicle_type' => 'required|in:motor,mobil,bus,truk|unique:tariffs,vehicle_type,' . $id,
            'initial_rate' => 'nullable|numeric|min:0',
            'hourly_rate' => 'required|numeric|min:0',
            'lost_ticket_fee' => 'nullable|numeric|min:0',
            'status' => 'boolean',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        $tariff->update($request->all());

        return response()->json([
            'success' => true,
            'message' => 'Tarif berhasil diupdate',
            'data' => $tariff
        ]);
    }

    /**
     * Remove the specified tariff
     */
    public function destroy($id)
    {
        $tariff = Tariff::find($id);

        if (!$tariff) {
            return response()->json([
                'success' => false,
                'message' => 'Tarif tidak ditemukan'
            ], 404);
        }

        $tariff->delete();

        return response()->json([
            'success' => true,
            'message' => 'Tarif berhasil dihapus'
        ]);
    }
}

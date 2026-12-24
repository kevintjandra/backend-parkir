<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Vehicle;
use App\Models\ParkingArea;
use App\Models\Tariff;
use App\Models\ParkingTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class ParkingController extends Controller
{
    /**
     * Check-in kendaraan
     */
    public function checkIn(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plate_number' => 'required|string',
            'vehicle_type' => 'required|in:motor,mobil,bus,truk',
            'area_id' => 'required|exists:parking_areas,id',
            'owner_name' => 'nullable|string|max:255',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Cek atau buat kendaraan baru
            $vehicle = Vehicle::where('plate_number', $request->plate_number)->first();
            
            if (!$vehicle) {
                $vehicle = Vehicle::create([
                    'plate_number' => $request->plate_number,
                    'vehicle_type' => $request->vehicle_type,
                    'owner_name' => $request->owner_name,
                ]);
            }

            // Cek apakah kendaraan sudah parkir (transaksi aktif)
            $activeTransaction = ParkingTransaction::where('vehicle_id', $vehicle->id)
                ->where('status', 'active')
                ->first();

            if ($activeTransaction) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Kendaraan masih memiliki transaksi parkir aktif'
                ], 400);
            }

            // Cek area parkir
            $area = ParkingArea::find($request->area_id);
            
            if (!$area || !$area->status) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Area parkir tidak tersedia'
                ], 400);
            }

            // Cek jenis kendaraan sesuai dengan area
            if ($area->vehicle_type !== $request->vehicle_type) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Jenis kendaraan tidak sesuai dengan area parkir'
                ], 400);
            }

            // Cek kapasitas
            if ($area->is_full) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Area parkir sudah penuh'
                ], 400);
            }

            // Ambil tarif
            $tariff = Tariff::where('vehicle_type', $request->vehicle_type)
                ->where('status', true)
                ->first();

            if (!$tariff) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Tarif untuk jenis kendaraan ini belum tersedia'
                ], 400);
            }

            // Buat transaksi parkir
            $transaction = ParkingTransaction::create([
                'vehicle_id' => $vehicle->id,
                'area_id' => $area->id,
                'tariff_id' => $tariff->id,
                'entry_user_id' => $request->user()->id,
                'entry_time' => Carbon::now(),
                'status' => 'active',
            ]);

            DB::commit();

            // Load relationships
            $transaction->load(['vehicle', 'area', 'tariff', 'entryUser']);

            return response()->json([
                'success' => true,
                'message' => 'Check-in berhasil',
                'data' => $transaction
            ], 201);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Check-out kendaraan
     */
    public function checkOut(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'plate_number' => 'required|string',
            'penalty' => 'nullable|numeric|min:0',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            DB::beginTransaction();

            // Cari kendaraan
            $vehicle = Vehicle::where('plate_number', $request->plate_number)->first();

            if (!$vehicle) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Kendaraan tidak ditemukan'
                ], 404);
            }

            // Cari transaksi aktif
            $transaction = ParkingTransaction::with(['tariff'])
                ->where('vehicle_id', $vehicle->id)
                ->where('status', 'active')
                ->first();

            if (!$transaction) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Tidak ada transaksi parkir aktif untuk kendaraan ini'
                ], 404);
            }

            // Set exit time
            $transaction->exit_time = Carbon::now();
            $transaction->exit_user_id = $request->user()->id;
            $transaction->penalty = $request->penalty ?? 0;
            
            // Hitung biaya
            $transaction->calculateFee();
            $transaction->save();

            DB::commit();

            // Load relationships
            $transaction->load(['vehicle', 'area', 'tariff', 'entryUser', 'exitUser']);

            return response()->json([
                'success' => true,
                'message' => 'Check-out berhasil',
                'data' => $transaction
            ]);

        } catch (\Exception $e) {
            DB::rollBack();
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get active transactions
     */
    public function active(Request $request)
    {
        $query = ParkingTransaction::with(['vehicle', 'area', 'entryUser'])
            ->where('status', 'active');

        // Search by plate number
        if ($request->has('search')) {
            $query->whereHas('vehicle', function($q) use ($request) {
                $q->where('plate_number', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by area
        if ($request->has('area_id')) {
            $query->where('area_id', $request->area_id);
        }

        $transactions = $query->latest()->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $transactions
        ]);
    }

    /**
     * Get parking history
     */
    public function history(Request $request)
    {
        $query = ParkingTransaction::with(['vehicle', 'area', 'entryUser', 'exitUser', 'payment']);

        // Search by plate number
        if ($request->has('search')) {
            $query->whereHas('vehicle', function($q) use ($request) {
                $q->where('plate_number', 'like', '%' . $request->search . '%');
            });
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        // Filter by date range
        if ($request->has('start_date') && $request->has('end_date')) {
            $query->whereBetween('entry_time', [$request->start_date, $request->end_date]);
        }

        $transactions = $query->latest()->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $transactions
        ]);
    }

    /**
     * Get transaction detail
     */
    public function show($id)
    {
        $transaction = ParkingTransaction::with([
            'vehicle',
            'area',
            'tariff',
            'entryUser',
            'exitUser',
            'payment'
        ])->find($id);

        if (!$transaction) {
            return response()->json([
                'success' => false,
                'message' => 'Transaksi tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $transaction
        ]);
    }
}

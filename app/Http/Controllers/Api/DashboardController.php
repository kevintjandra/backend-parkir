<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\ParkingTransaction;
use App\Models\Payment;
use App\Models\ParkingArea;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class DashboardController extends Controller
{
    /**
     * Get dashboard statistics
     */
    public function index(Request $request)
    {
        $today = Carbon::today();
        
        // Kendaraan masuk hari ini
        $vehiclesEntryToday = ParkingTransaction::whereDate('entry_time', $today)->count();
        
        // Kendaraan aktif (sedang parkir)
        $activeVehicles = ParkingTransaction::where('status', 'active')->count();
        
        // Pendapatan hari ini
        $todayRevenue = Payment::where('status', 'paid')
            ->whereDate('payment_time', $today)
            ->sum('amount');
        
        // Transaksi selesai hari ini
        $completedToday = ParkingTransaction::where('status', 'completed')
            ->whereDate('exit_time', $today)
            ->count();

        // Kapasitas total dan terisi
        $totalCapacity = ParkingArea::where('status', true)->sum('capacity');
        $occupiedSlots = $activeVehicles;
        $availableSlots = $totalCapacity - $occupiedSlots;

        // Transaksi terbaru (10 terakhir)
        $recentTransactions = ParkingTransaction::with(['vehicle', 'area', 'entryUser'])
            ->latest()
            ->limit(10)
            ->get();

        // Pendapatan per jenis kendaraan hari ini
        $revenueByVehicleType = Payment::where('status', 'paid')
            ->whereDate('payment_time', $today)
            ->join('parking_transactions', 'payments.transaction_id', '=', 'parking_transactions.id')
            ->join('vehicles', 'parking_transactions.vehicle_id', '=', 'vehicles.id')
            ->select('vehicles.vehicle_type', DB::raw('SUM(payments.amount) as total'))
            ->groupBy('vehicles.vehicle_type')
            ->get();

        // Grafik pendapatan 7 hari terakhir
        $last7Days = [];
        for ($i = 6; $i >= 0; $i--) {
            $date = Carbon::today()->subDays($i);
            $revenue = Payment::where('status', 'paid')
                ->whereDate('payment_time', $date)
                ->sum('amount');
            
            $last7Days[] = [
                'date' => $date->format('Y-m-d'),
                'revenue' => $revenue
            ];
        }

        // Status area parkir
        $parkingAreas = ParkingArea::where('status', true)
            ->withCount(['activeTransactions'])
            ->get()
            ->map(function($area) {
                return [
                    'id' => $area->id,
                    'area_name' => $area->area_name,
                    'vehicle_type' => $area->vehicle_type,
                    'capacity' => $area->capacity,
                    'occupied' => $area->active_transactions_count,
                    'available' => $area->capacity - $area->active_transactions_count,
                    'is_full' => $area->active_transactions_count >= $area->capacity,
                ];
            });

        return response()->json([
            'success' => true,
            'data' => [
                'summary' => [
                    'vehicles_entry_today' => $vehiclesEntryToday,
                    'active_vehicles' => $activeVehicles,
                    'completed_today' => $completedToday,
                    'today_revenue' => $todayRevenue,
                    'total_capacity' => $totalCapacity,
                    'occupied_slots' => $occupiedSlots,
                    'available_slots' => $availableSlots,
                ],
                'recent_transactions' => $recentTransactions,
                'revenue_by_vehicle_type' => $revenueByVehicleType,
                'revenue_chart_7days' => $last7Days,
                'parking_areas' => $parkingAreas,
            ]
        ]);
    }
}

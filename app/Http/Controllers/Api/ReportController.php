<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\ParkingTransaction;
use Illuminate\Http\Request;
use Carbon\Carbon;
use Illuminate\Support\Facades\DB;

class ReportController extends Controller
{
    /**
     * Daily report
     */
    public function daily(Request $request)
    {
        $date = $request->has('date') ? Carbon::parse($request->date) : Carbon::today();

        // Total kendaraan masuk
        $totalEntry = ParkingTransaction::whereDate('entry_time', $date)->count();

        // Total kendaraan keluar
        $totalExit = ParkingTransaction::whereDate('exit_time', $date)
            ->where('status', 'completed')
            ->count();

        // Pendapatan
        $revenue = Payment::where('status', 'paid')
            ->whereDate('payment_time', $date)
            ->sum('amount');

        // Transaksi per jenis kendaraan
        $byVehicleType = ParkingTransaction::whereDate('entry_time', $date)
            ->join('vehicles', 'parking_transactions.vehicle_id', '=', 'vehicles.id')
            ->select('vehicles.vehicle_type', DB::raw('COUNT(*) as count'))
            ->groupBy('vehicles.vehicle_type')
            ->get();

        // Pendapatan per jenis kendaraan
        $revenueByType = Payment::where('status', 'paid')
            ->whereDate('payment_time', $date)
            ->join('parking_transactions', 'payments.transaction_id', '=', 'parking_transactions.id')
            ->join('vehicles', 'parking_transactions.vehicle_id', '=', 'vehicles.id')
            ->select('vehicles.vehicle_type', DB::raw('SUM(payments.amount) as total'))
            ->groupBy('vehicles.vehicle_type')
            ->get();

        // Metode pembayaran
        $byPaymentMethod = Payment::where('status', 'paid')
            ->whereDate('payment_time', $date)
            ->select('payment_method', DB::raw('COUNT(*) as count'), DB::raw('SUM(amount) as total'))
            ->groupBy('payment_method')
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date->format('Y-m-d'),
                'summary' => [
                    'total_entry' => $totalEntry,
                    'total_exit' => $totalExit,
                    'total_revenue' => $revenue,
                ],
                'by_vehicle_type' => $byVehicleType,
                'revenue_by_vehicle_type' => $revenueByType,
                'by_payment_method' => $byPaymentMethod,
            ]
        ]);
    }

    /**
     * Monthly report
     */
    public function monthly(Request $request)
    {
        $month = $request->has('month') ? Carbon::parse($request->month) : Carbon::now();
        $startDate = $month->copy()->startOfMonth();
        $endDate = $month->copy()->endOfMonth();

        // Total kendaraan masuk
        $totalEntry = ParkingTransaction::whereBetween('entry_time', [$startDate, $endDate])->count();

        // Total kendaraan keluar
        $totalExit = ParkingTransaction::whereBetween('exit_time', [$startDate, $endDate])
            ->where('status', 'completed')
            ->count();

        // Pendapatan
        $revenue = Payment::where('status', 'paid')
            ->whereBetween('payment_time', [$startDate, $endDate])
            ->sum('amount');

        // Rata-rata pendapatan per hari
        $daysInMonth = $month->daysInMonth;
        $avgRevenuePerDay = $revenue / $daysInMonth;

        // Transaksi per jenis kendaraan
        $byVehicleType = ParkingTransaction::whereBetween('entry_time', [$startDate, $endDate])
            ->join('vehicles', 'parking_transactions.vehicle_id', '=', 'vehicles.id')
            ->select('vehicles.vehicle_type', DB::raw('COUNT(*) as count'))
            ->groupBy('vehicles.vehicle_type')
            ->get();

        // Pendapatan per jenis kendaraan
        $revenueByType = Payment::where('status', 'paid')
            ->whereBetween('payment_time', [$startDate, $endDate])
            ->join('parking_transactions', 'payments.transaction_id', '=', 'parking_transactions.id')
            ->join('vehicles', 'parking_transactions.vehicle_id', '=', 'vehicles.id')
            ->select('vehicles.vehicle_type', DB::raw('SUM(payments.amount) as total'))
            ->groupBy('vehicles.vehicle_type')
            ->get();

        // Pendapatan per hari dalam bulan
        $dailyRevenue = Payment::where('status', 'paid')
            ->whereBetween('payment_time', [$startDate, $endDate])
            ->select(DB::raw('DATE(payment_time) as date'), DB::raw('SUM(amount) as total'))
            ->groupBy('date')
            ->orderBy('date')
            ->get();

        // Kendaraan tersering
        $topVehicles = ParkingTransaction::whereBetween('entry_time', [$startDate, $endDate])
            ->join('vehicles', 'parking_transactions.vehicle_id', '=', 'vehicles.id')
            ->select('vehicles.plate_number', 'vehicles.vehicle_type', DB::raw('COUNT(*) as visit_count'))
            ->groupBy('vehicles.id', 'vehicles.plate_number', 'vehicles.vehicle_type')
            ->orderByDesc('visit_count')
            ->limit(10)
            ->get();

        return response()->json([
            'success' => true,
            'data' => [
                'month' => $month->format('Y-m'),
                'summary' => [
                    'total_entry' => $totalEntry,
                    'total_exit' => $totalExit,
                    'total_revenue' => $revenue,
                    'avg_revenue_per_day' => round($avgRevenuePerDay, 2),
                ],
                'by_vehicle_type' => $byVehicleType,
                'revenue_by_vehicle_type' => $revenueByType,
                'daily_revenue' => $dailyRevenue,
                'top_vehicles' => $topVehicles,
            ]
        ]);
    }

    /**
     * Occupancy report
     */
    public function occupancy(Request $request)
    {
        $date = $request->has('date') ? Carbon::parse($request->date) : Carbon::today();

        // Ambil semua area parkir
        $areas = DB::table('parking_areas')
            ->where('status', true)
            ->get();

        $occupancyData = [];

        foreach ($areas as $area) {
            // Hitung jumlah kendaraan aktif di area ini
            $occupied = ParkingTransaction::where('area_id', $area->id)
                ->where('status', 'active')
                ->count();

            // Hitung total transaksi di area ini pada tanggal tertentu
            $totalTransactions = ParkingTransaction::where('area_id', $area->id)
                ->whereDate('entry_time', $date)
                ->count();

            $available = $area->capacity - $occupied;
            $occupancyRate = $area->capacity > 0 ? ($occupied / $area->capacity) * 100 : 0;

            $occupancyData[] = [
                'area_id' => $area->id,
                'area_name' => $area->area_name,
                'vehicle_type' => $area->vehicle_type,
                'capacity' => $area->capacity,
                'occupied' => $occupied,
                'available' => $available,
                'occupancy_rate' => round($occupancyRate, 2),
                'total_transactions_today' => $totalTransactions,
            ];
        }

        // Tingkat okupansi keseluruhan
        $totalCapacity = collect($areas)->sum('capacity');
        $totalOccupied = collect($occupancyData)->sum('occupied');
        $overallOccupancyRate = $totalCapacity > 0 ? ($totalOccupied / $totalCapacity) * 100 : 0;

        return response()->json([
            'success' => true,
            'data' => [
                'date' => $date->format('Y-m-d'),
                'overall' => [
                    'total_capacity' => $totalCapacity,
                    'total_occupied' => $totalOccupied,
                    'total_available' => $totalCapacity - $totalOccupied,
                    'occupancy_rate' => round($overallOccupancyRate, 2),
                ],
                'by_area' => $occupancyData,
            ]
        ]);
    }
}

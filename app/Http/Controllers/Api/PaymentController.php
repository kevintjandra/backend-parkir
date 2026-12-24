<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\ParkingTransaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Carbon\Carbon;

class PaymentController extends Controller
{
    /**
     * Process payment
     */
    public function store(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'transaction_id' => 'required|exists:parking_transactions,id',
            'payment_method' => 'required|in:tunai,qris,e-wallet',
            'amount_received' => 'nullable|numeric|min:0',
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

            // Cek transaksi
            $transaction = ParkingTransaction::find($request->transaction_id);

            if (!$transaction) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi tidak ditemukan'
                ], 404);
            }

            // Cek apakah sudah ada pembayaran
            if ($transaction->payment && $transaction->payment->status === 'paid') {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi sudah dibayar'
                ], 400);
            }

            // Cek apakah transaksi sudah checkout
            if ($transaction->status !== 'completed' && !$transaction->exit_time) {
                DB::rollBack();
                return response()->json([
                    'success' => false,
                    'message' => 'Transaksi belum checkout'
                ], 400);
            }

            $change = 0;
            $amountReceived = $request->amount_received;

            // Hitung kembalian untuk tunai
            if ($request->payment_method === 'tunai') {
                if (!$amountReceived || $amountReceived < $transaction->total_fee) {
                    DB::rollBack();
                    return response()->json([
                        'success' => false,
                        'message' => 'Jumlah pembayaran tidak mencukupi'
                    ], 400);
                }
                $change = $amountReceived - $transaction->total_fee;
            } else {
                // Untuk QRIS/e-wallet, amount received sama dengan total fee
                $amountReceived = $transaction->total_fee;
            }

            // Buat atau update payment
            $payment = Payment::updateOrCreate(
                ['transaction_id' => $transaction->id],
                [
                    'payment_method' => $request->payment_method,
                    'amount' => $transaction->total_fee,
                    'amount_received' => $amountReceived,
                    'change' => $change,
                    'status' => 'paid',
                    'payment_time' => Carbon::now(),
                ]
            );

            // Update status transaksi
            $transaction->status = 'completed';
            $transaction->save();

            DB::commit();

            // Load relationships
            $payment->load('transaction.vehicle');

            return response()->json([
                'success' => true,
                'message' => 'Pembayaran berhasil',
                'data' => $payment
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
     * Get payment history
     */
    public function index(Request $request)
    {
        $query = Payment::with(['transaction.vehicle']);

        // Filter by payment method
        if ($request->has('payment_method')) {
            $query->where('payment_method', $request->payment_method);
        }

        // Filter by date
        if ($request->has('date')) {
            $query->whereDate('payment_time', $request->date);
        }

        // Filter by status
        if ($request->has('status')) {
            $query->where('status', $request->status);
        }

        $payments = $query->latest('payment_time')->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $payments
        ]);
    }

    /**
     * Get payment detail
     */
    public function show($id)
    {
        $payment = Payment::with(['transaction.vehicle', 'transaction.area'])->find($id);

        if (!$payment) {
            return response()->json([
                'success' => false,
                'message' => 'Pembayaran tidak ditemukan'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $payment
        ]);
    }
}

<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\OcrLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

class OcrController extends Controller
{
    /**
     * Scan plate number using OCR
     */
    public function scan(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'image' => 'required|image|mimes:jpeg,png,jpg|max:5120', // Max 5MB
            'confirmed_plate' => 'nullable|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'Validation error',
                'errors' => $validator->errors()
            ], 422);
        }

        try {
            // Save image temporarily
            $image = $request->file('image');
            $filename = time() . '_' . $image->getClientOriginalName();
            $path = $image->storeAs('ocr', $filename, 'public');

            $detectedPlate = null;
            $confidence = null;

            // Try to call Python OCR service (optional)
            // Uncomment and configure when OCR service is ready
            /*
            try {
                $response = Http::attach(
                    'image', file_get_contents($image->getRealPath()), $filename
                )->post(env('OCR_SERVICE_URL', 'http://localhost:8001/api/ocr/scan'));

                if ($response->successful()) {
                    $ocrResult = $response->json();
                    $detectedPlate = $ocrResult['plate_number'] ?? null;
                    $confidence = $ocrResult['confidence'] ?? null;
                }
            } catch (\Exception $e) {
                // OCR service not available, continue without it
            }
            */

            // Use confirmed plate if provided, otherwise use detected plate
            $finalPlate = $request->confirmed_plate ?? $detectedPlate;

            // Log OCR attempt
            $ocrLog = OcrLog::create([
                'user_id' => $request->user()->id,
                'detected_plate' => $detectedPlate,
                'confirmed_plate' => $finalPlate,
                'confidence' => $confidence,
                'image_path' => $path,
            ]);

            return response()->json([
                'success' => true,
                'message' => 'Scan berhasil',
                'data' => [
                    'detected_plate' => $detectedPlate,
                    'confirmed_plate' => $finalPlate,
                    'confidence' => $confidence,
                    'image_url' => Storage::url($path),
                    'log_id' => $ocrLog->id,
                ]
            ], 201);

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Terjadi kesalahan: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * Get OCR logs
     */
    public function logs(Request $request)
    {
        $query = OcrLog::with('user');

        // Filter by user
        if ($request->has('user_id')) {
            $query->where('user_id', $request->user_id);
        }

        // Filter by date
        if ($request->has('date')) {
            $query->whereDate('created_at', $request->date);
        }

        $logs = $query->latest()->paginate($request->per_page ?? 15);

        return response()->json([
            'success' => true,
            'data' => $logs
        ]);
    }
}

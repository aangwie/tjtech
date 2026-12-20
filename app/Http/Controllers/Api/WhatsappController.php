<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Services\WhatsappService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class WhatsappController extends Controller
{
    /**
     * Send WhatsApp Message via API
     *
     * @return JsonResponse
     */
    public function sendMessage(Request $request)
    {
        // 1. Validation
        $validator = Validator::make($request->all(), [
            'number' => 'required|string',
            'message' => 'required|string',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'Validation Error',
                'errors' => $validator->errors(),
            ], 422);
        }

        // 2. Auth Check — pakai user dari token API (api.token middleware).
        $user = $request->user();

        if (! $user) {
            return response()->json([
                'status' => 'error',
                'message' => 'Unauthorized: Invalid API Key',
            ], 401);
        }

        // 3. Send Logic
        $target = $request->number;
        $message = $request->message;

        try {
            // Gunakan sesi WhatsApp milik tenant pemilik API token.
            $response = WhatsappService::send(
                $target,
                $message,
                WhatsappService::tenantAdminId($user)
            );

            if ($response['status'] === true) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'Message processed',
                    'data' => $response,
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => 'Failed: '.($response['message'] ?? 'Unknown error'),
                ], 500);
            }

        } catch (\Exception $e) {
            report($e);

            return response()->json([
                'status' => 'error',
                'message' => 'Internal Server Error',
            ], 500);
        }
    }
}

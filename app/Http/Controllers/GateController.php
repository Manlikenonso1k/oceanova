<?php

namespace App\Http\Controllers;

use App\Models\GateDevice;
use App\Services\GateService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class GateController extends Controller
{
    public function scan(Request $request, GateService $gate): JsonResponse
    {
        $device = GateDevice::fromToken($request->bearerToken());

        if (! $device) {
            return response()->json(['allowed' => false, 'message' => 'This reader is not registered'], 401);
        }

        $data = $request->validate([
            'code' => ['required', 'string', 'max:60'],
            'kind' => ['nullable', 'in:entrance,swim'],
        ]);

        $device->update(['last_seen_at' => now()]);

        return response()->json($gate->scan($data['code'], $data['kind'] ?? 'entrance', $device));
    }
}

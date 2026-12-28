<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;

class HealthController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json([
            'success' => true,
            'service' => 'TAMI Maquinarias API',
            'status' => 'operational',
            'message' => 'Backend funcionando correctamente',
        ], 200);
    }
}

<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Schema;

class CicdValidationController extends Controller
{
    public function index(): JsonResponse
    {
        $allowedUrls = [
            'https://apitami.staging.tamimaquinarias.com',
        ];

        if (
            !app()->environment('local', 'testing') &&
            !in_array(rtrim(config('app.url'), '/'), $allowedUrls, true)
        ) {
            abort(404);
        }

        $migrationApplied = Schema::hasTable(
            'cicd_validation_checks'
        );

        return response()->json([
            'success' => $migrationApplied,
            'project' => 'TAMI Maquinarias',
            'version' => 'CICD-V1.0',
            'backend' => 'operational',
            'migration_applied' => $migrationApplied,
            'message' => $migrationApplied
                ? 'Validacion CI/CD exitosa'
                : 'Migracion pendiente',
        ], $migrationApplied ? 200 : 503);
    }
}

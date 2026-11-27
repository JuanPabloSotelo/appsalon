<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Service;
use Illuminate\Http\JsonResponse;

class ServiceApiController extends Controller
{
    /** GET /api/servicios — catálogo de servicios (endpoint público). */
    public function index(): JsonResponse
    {
        return response()->json([
            'data' => Service::orderBy('nombre')->get(),
        ]);
    }
}
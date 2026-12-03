<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\MetricasGeneralesAdminService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class DashboardAdminController extends Controller
{
    public function __invoke(Request $request, MetricasGeneralesAdminService $metricas): Response
    {
        return Inertia::render('Admin/Dashboard', [
            'metricasGenerales' => $metricas->obtenerMetricas(),
        ]);
    }
}

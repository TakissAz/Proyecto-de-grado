<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\Admin\MetricasGeneralesAdminService;
use Inertia\Inertia;
use Inertia\Response;

class MetricasAdminController extends Controller
{
    public function __invoke(MetricasGeneralesAdminService $metricas): Response
    {
        return Inertia::render('Admin/Metricas', [
            'metricas' => $metricas->obtenerMetricas(),
        ]);
    }
}

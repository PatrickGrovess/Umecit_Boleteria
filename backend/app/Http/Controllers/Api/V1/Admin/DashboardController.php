<?php

namespace App\Http\Controllers\Api\V1\Admin;

use App\Http\Controllers\Controller;
use App\Services\DashboardService;
use App\Support\ApiResponse;

class DashboardController extends Controller
{
    public function __construct(private DashboardService $dashboard) {}
    public function __invoke() { return ApiResponse::success($this->dashboard->metrics()); }
}

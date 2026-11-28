<?php

namespace App\Services;

use App\Repositories\DashboardRepository;

class DashboardService
{
    public function __construct(private DashboardRepository $dashboard) {}
    public function metrics(): array { return $this->dashboard->metrics(); }
}

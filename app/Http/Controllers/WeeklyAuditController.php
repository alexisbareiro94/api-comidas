<?php

namespace App\Http\Controllers;

use App\Services\WeeklyAuditService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class WeeklyAuditController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected WeeklyAuditService $service) {}

    /**
     * Handle the weekly audit request.
     */
    public function __invoke(Request $request): JsonResponse
    {
        $user = $request->user();

        $audit = $this->service->getWeeklyAudit($user);

        return response()->json($audit);
    }
}

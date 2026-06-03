<?php

namespace App\Http\Controllers;

use App\Models\WaterLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\View\View;

class WaterController extends Controller
{
    /**
     * Display the water consumption dashboard.
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $today = Carbon::today()->toDateString();

        $logs = $user->waterLogs()
            ->whereDate('date', $today)
            ->latest('logged_at')
            ->get();

        $dailyTotalMl = (int) $user->dailyLogs()
            ->whereDate('date', $today)
            ->value('water_ml');

        return view('water.index', compact('logs', 'dailyTotalMl'));
    }

    /**
     * Store a new water consumption log entry.
     */
    public function store(Request $request): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $rules = [
            'amount_ml' => ['required', 'integer', 'min:1', 'max:10000'],
            'date' => ['nullable', 'date_format:Y-m-d'],
            'logged_at' => ['nullable', 'date_format:Y-m-d H:i:s'],
        ];

        if ($request->expectsJson() || $request->is('api/*')) {
            $validator = Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return response()->json([
                    'message' => 'Error de validación',
                    'errors' => $validator->errors(),
                ], 422);
            }
            $validated = $validator->validated();
        } else {
            $validated = $request->validate($rules);
        }

        $amountMl = (int) $request->input('amount_ml');

        // Setup defaults
        $date = $request->input('date');
        $loggedAt = $request->input('logged_at');

        if (! $loggedAt) {
            $now = Carbon::now();
            $loggedAt = $now->toDateTimeString();
            if (! $date) {
                $date = $now->toDateString();
            }
        } else {
            if (! $date) {
                $date = Carbon::parse($loggedAt)->toDateString();
            }
        }

        $waterLog = WaterLog::create([
            'user_id' => $user->id,
            'amount_ml' => $amountMl,
            'date' => $date,
            'logged_at' => $loggedAt,
        ]);

        // Refresh model to serialize properly
        $waterLog->refresh();

        // Get the updated daily total ML
        $dailyTotalMl = (int) $user->dailyLogs()->whereDate('date', $date)->value('water_ml');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Consumo de agua registrado con éxito',
                'water_log' => $waterLog,
                'daily_total_ml' => $dailyTotalMl,
            ], 201);
        }

        return redirect()->route('water.index')
            ->with('success', "¡Consumo de {$amountMl}ml registrado con éxito! 💧");
    }

    /**
     * Retrieve the water logs history, optionally filtered by a specific date.
     */
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'date' => ['nullable', 'date_format:Y-m-d'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $validator->errors(),
            ], 422);
        }

        $date = $request->query('date');
        $query = $user->waterLogs();

        if ($date) {
            $query->whereDate('date', $date);
        }

        $logs = $query->latest('logged_at')->take(50)->get();

        // Fetch daily total for the given date, or today if no date specified
        $targetDate = $date ?? Carbon::today()->toDateString();
        $dailyTotalMl = (int) $user->dailyLogs()->whereDate('date', $targetDate)->value('water_ml');

        return response()->json([
            'water_logs' => $logs,
            'daily_total_ml' => $dailyTotalMl,
            'date' => $targetDate,
        ], 200);
    }

    /**
     * Delete an existing water log entry.
     */
    public function destroy(Request $request, int $id): JsonResponse|RedirectResponse
    {
        $user = $request->user();

        $waterLog = $user->waterLogs()->find($id);

        if (! $waterLog) {
            if ($request->expectsJson() || $request->is('api/*')) {
                return response()->json([
                    'message' => 'Registro de agua no encontrado o no pertenece a tu usuario.',
                ], 404);
            }

            return redirect()->route('water.index')
                ->with('error', 'Registro de agua no encontrado o no pertenece a tu usuario.');
        }

        $date = $waterLog->date->toDateString();
        $waterLog->delete();

        // Recalculate daily total ML
        $dailyTotalMl = (int) $user->dailyLogs()->whereDate('date', $date)->value('water_ml');

        if ($request->expectsJson() || $request->is('api/*')) {
            return response()->json([
                'message' => 'Registro de agua eliminado con éxito',
                'daily_total_ml' => $dailyTotalMl,
            ], 200);
        }

        return redirect()->route('water.index')
            ->with('success', 'Registro de agua eliminado con éxito.');
    }
}

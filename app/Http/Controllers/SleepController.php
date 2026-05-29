<?php

namespace App\Http\Controllers;

use App\Models\SleepLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;

class SleepController extends Controller
{
    /**
     * Start a new sleep log session ("Me fui a dormir").
     */
    public function startSleep(Request $request): JsonResponse
    {
        $user = $request->user();

        // Check if there is already an active incomplete sleep log
        $activeLog = $user->sleepLogs()->whereNull('woke_up_at')->first();
        if ($activeLog) {
            return response()->json([
                'message' => 'Ya tienes un registro de sueño activo abierto.',
                'sleep_log' => $activeLog,
            ], 200);
        }

        $now = Carbon::now();
        $sleepLog = SleepLog::create([
            'user_id' => $user->id,
            'date' => $now->toDateString(),
            'went_to_sleep_at' => $now,
        ]);

        $sleepLog->refresh();

        return response()->json([
            'message' => 'Registro de sueño iniciado con éxito',
            'sleep_log' => $sleepLog,
        ], 201);
    }

    /**
     * End an active sleep log session ("Me desperté").
     */
    public function endSleep(Request $request): JsonResponse
    {
        $user = $request->user();

        $validator = Validator::make($request->all(), [
            'quality' => ['nullable', 'string', 'in:excelente,buena,regular,mala'],
        ]);

        if ($validator->fails()) {
            return response()->json([
                'message' => 'Error de validación',
                'errors' => $validator->errors(),
            ], 422);
        }

        // Find the most recent active log
        $activeLog = $user->sleepLogs()->whereNull('woke_up_at')->latest('went_to_sleep_at')->first();
        if (! $activeLog) {
            return response()->json([
                'message' => 'No se encontró ningún registro de sueño activo para finalizar. Por favor, inicia el sueño primero.',
            ], 400);
        }

        $now = Carbon::now();
        $durationMinutes = (int) $activeLog->went_to_sleep_at->diffInMinutes($now);

        $activeLog->update([
            'woke_up_at' => $now,
            'date' => $now->toDateString(), // The log is associated with the day the user wakes up
            'duration_minutes' => $durationMinutes,
            'quality' => $request->input('quality', 'buena'),
        ]);

        return response()->json([
            'message' => 'Registro de sueño finalizado con éxito',
            'sleep_log' => $activeLog,
        ], 200);
    }

    /**
     * Get the latest completed sleep logs.
     */
    public function history(Request $request): JsonResponse
    {
        $user = $request->user();

        $logs = $user->sleepLogs()
            ->whereNotNull('woke_up_at')
            ->latest('date')
            ->take(7)
            ->get();

        return response()->json([
            'sleep_logs' => $logs,
        ], 200);
    }
}

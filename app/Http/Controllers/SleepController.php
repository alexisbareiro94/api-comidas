<?php

namespace App\Http\Controllers;

use App\Models\SleepLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\View\View;
use Native\Laravel\Facade\Notification;

class SleepController extends Controller
{
    /**
     * Display the sleep dashboard with active logs and history.
     */
    public function index(Request $request): View
    {
        $user = $request->user();

        // 1. Find active sleep log session
        $activeSleepLog = $user->sleepLogs()->whereNull('woke_up_at')->first();

        // 2. Fetch completed sleep logs history
        $logs = $user->sleepLogs()
            ->whereNotNull('woke_up_at')
            ->latest('date')
            ->take(7)
            ->get();

        return view('sleep.index', compact('activeSleepLog', 'logs'));
    }

    /**
     * Start a new sleep log session ("Me fui a dormir").
     */
    public function startSleep(Request $request): RedirectResponse
    {
        $user = $request->user();

        // Check if there is already an active incomplete sleep log
        $activeLog = $user->sleepLogs()->whereNull('woke_up_at')->first();
        if ($activeLog) {
            return redirect()->route('sleep.index')->with('error', 'Ya tienes un registro de descanso activo abierto.');
        }

        $now = Carbon::now();
        SleepLog::create([
            'user_id' => $user->id,
            'date' => $now->toDateString(),
            'went_to_sleep_at' => $now,
        ]);

        if (class_exists(Notification::class)) {
            try {
                Notification::title('Descanso Iniciado 🌙')
                    ->message('¡Es hora de reparar esas fibras musculares! Que descanses bien.')
                    ->show();
            } catch (\Throwable $e) {
            }
        }

        return redirect()->route('sleep.index')->with('success', '¡Has iniciado tu descanso! Que descanses bien 🌙');
    }

    /**
     * End an active sleep log session ("Me desperté").
     */
    public function endSleep(Request $request): RedirectResponse
    {
        $user = $request->user();

        $request->validate([
            'quality' => ['nullable', 'string', 'in:excelente,buena,regular,mala'],
        ]);

        // Find the most recent active log
        $activeLog = $user->sleepLogs()->whereNull('woke_up_at')->latest('went_to_sleep_at')->first();
        if (! $activeLog) {
            return redirect()->route('sleep.index')->with('error', 'No se encontró ningún registro de sueño activo para finalizar.');
        }

        $now = Carbon::now();
        $durationMinutes = (int) $activeLog->went_to_sleep_at->diffInMinutes($now);

        $activeLog->update([
            'woke_up_at' => $now,
            'date' => $now->toDateString(), // The log is associated with the day the user wakes up
            'duration_minutes' => $durationMinutes,
            'quality' => $request->input('quality', 'buena'),
        ]);

        if (class_exists(Notification::class)) {
            $hours = round($durationMinutes / 60, 1);
            try {
                Notification::title('¡Buen día! ☀️')
                    ->message("Has registrado {$hours} horas de sueño. Calidad: {$activeLog->quality}. ¡A por el día!")
                    ->show();
            } catch (\Throwable $e) {
            }
        }

        return redirect()->route('sleep.index')->with('success', '¡Sueño registrado con éxito! Recuperación completada ⚡');
    }

    /**
     * Get the latest completed sleep logs.
     */
    public function history(Request $request)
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

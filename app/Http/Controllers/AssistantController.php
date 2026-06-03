<?php

namespace App\Http\Controllers;

use App\Http\Requests\AssistantRequest;
use App\Services\NutritionalAssistantService;
use App\Services\NutritionContextBuilder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

class AssistantController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(protected NutritionalAssistantService $service) {}

    /**
     * Render the AI Conversational Assistant View.
     */
    public function chat(Request $request): View
    {
        return view('assistant.chat');
    }

    /**
     * Handle the nutritional and performance recommendation request.
     */
    public function recommend(AssistantRequest $request): Response|JsonResponse
    {
        $user = $request->user();
        $question = $request->pregunta_usuario;
        $hunger = $request->input('hambre', 'media');

        if ($request->input('debug') || $request->query('debug') || $request->header('X-Debug') === 'true') {
            $debugData = $this->service->getRecommendationDebug($user, $question, $hunger);

            return response()->json($debugData);
        }

        $recommendation = $this->service->getRecommendation($user, $question, $hunger);

        return response($recommendation)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Handle the manual free-text user question.
     */
    public function ask(AssistantRequest $request): Response|JsonResponse
    {
        $user = $request->user();
        $question = $request->input('pregunta_usuario');
        $hunger = $request->input('hambre', 'media');

        if ($request->input('debug') || $request->query('debug') || $request->header('X-Debug') === 'true') {
            $debugData = $this->service->getRecommendationDebug($user, $question, $hunger);

            return response()->json($debugData);
        }

        $recommendation = $this->service->getRecommendation($user, $question, $hunger);

        return response($recommendation)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Handle the pre-workout preparation plan request.
     */
    public function preWorkoutPlan(Request $request): Response
    {
        $user = $request->user();

        $plan = $this->service->getPreWorkoutPlan($user);

        return response($plan)
            ->header('Content-Type', 'text/plain');
    }

    /**
     * Handle the pantry recipes recommendation request.
     */
    public function pantryRecipes(Request $request): JsonResponse
    {
        $user = $request->user();

        $recipes = $this->service->getPantryRecipes($user);

        return response()->json($recipes);
    }

    /**
     * Get the current fatigue and sleep debt status for the user.
     */
    public function fatigueStatus(Request $request): JsonResponse
    {
        $user = $request->user();

        $contextBuilder = app(NutritionContextBuilder::class);
        $status = $contextBuilder->buildSleepStatus($user);

        return response()->json(['sleep_status' => $status]);
    }
}

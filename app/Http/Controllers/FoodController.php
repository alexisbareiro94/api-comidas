<?php

namespace App\Http\Controllers;

use App\Models\Food;
use Illuminate\Http\JsonResponse;

class FoodController extends Controller
{
    /**
     * Display a listing of all foods.
     */
    public function index(): JsonResponse
    {
        $foods = Food::with('aliases')->get();

        return response()->json([
            'foods' => $foods,
        ]);
    }
}

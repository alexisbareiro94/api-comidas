<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MealStoreRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'raw_description' => ['required_without_all:recipe_id,items', 'nullable', 'string', 'min:3'],
            'description' => ['required_without:raw_description', 'nullable', 'string', 'max:255'],
            'hunger_level' => ['nullable', 'string', 'in:baja,media,alta'],
            'eaten_at' => ['nullable', 'date'],
            
            // For logging a recipe directly
            'recipe_id' => ['nullable', 'integer', 'exists:food_recipes,id'],
            'recipe_quantity' => ['nullable', 'numeric', 'min:0.1'],
            
            // For logging manual items directly
            'items' => ['nullable', 'array', 'min:1'],
            'items.*.food_id' => ['nullable', 'integer', 'exists:foods,id'],
            'items.*.name' => ['required_without:items.*.food_id', 'nullable', 'string', 'max:255'],
            'items.*.grams' => ['required_with:items', 'numeric', 'min:0.1'],
            'items.*.protein' => ['nullable', 'numeric', 'min:0'],
            'items.*.carbs' => ['nullable', 'numeric', 'min:0'],
            'items.*.fat' => ['nullable', 'numeric', 'min:0'],
            'items.*.kcal' => ['nullable', 'integer', 'min:0'],
        ];
    }
}

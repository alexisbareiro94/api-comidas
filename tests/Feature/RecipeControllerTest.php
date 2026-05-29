<?php

use App\Models\Food;
use App\Models\FoodRecipe;
use App\Models\FoodRecipeItem;
use App\Models\User;
use Illuminate\Foundation\Testing\LazilyRefreshDatabase;

uses(LazilyRefreshDatabase::class);

test('recipe endpoints require authentication', function () {
    $this->getJson('/api/recipes')->assertStatus(401);
    $this->postJson('/api/recipes', [])->assertStatus(401);
    $this->getJson('/api/recipes/1')->assertStatus(401);
    $this->putJson('/api/recipes/1', [])->assertStatus(401);
    $this->deleteJson('/api/recipes/1')->assertStatus(401);
});

test('user can retrieve only their recipes', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();

    $food = Food::create([
        'name' => 'Avena',
        'calories' => 380,
        'protein' => 13.0,
        'carbs' => 68.0,
        'fats' => 7.0,
        'default_grams' => 100,
    ]);

    // Create recipe for user1
    $recipe1 = FoodRecipe::create(['user_id' => $user1->id, 'name' => 'pan de avena user1']);
    FoodRecipeItem::create(['recipe_id' => $recipe1->id, 'food_id' => $food->id, 'grams' => 60]);

    // Create recipe for user2
    $recipe2 = FoodRecipe::create(['user_id' => $user2->id, 'name' => 'pan de avena user2']);
    FoodRecipeItem::create(['recipe_id' => $recipe2->id, 'food_id' => $food->id, 'grams' => 60]);

    // User 1 lists recipes
    $response = $this->actingAs($user1)
        ->getJson('/api/recipes');

    $response->assertStatus(200)
        ->assertJsonCount(1)
        ->assertJsonFragment(['name' => 'pan de avena user1'])
        ->assertJsonMissing(['name' => 'pan de avena user2']);
});

test('user can create a recipe successfully', function () {
    $user = User::factory()->create();
    $food1 = Food::create([
        'name' => 'Avena',
        'calories' => 380,
        'protein' => 13.0,
        'carbs' => 68.0,
        'fats' => 7.0,
        'default_grams' => 100,
    ]);
    $food2 = Food::create([
        'name' => 'Huevo',
        'calories' => 140,
        'protein' => 12.0,
        'carbs' => 1.0,
        'fats' => 10.0,
        'default_grams' => 50,
    ]);

    $response = $this->actingAs($user)
        ->postJson('/api/recipes', [
            'name' => 'Pan Proteico',
            'items' => [
                ['food_id' => $food1->id, 'grams' => 60.0],
                ['food_id' => $food2->id, 'grams' => 50.0],
            ],
        ]);

    $response->assertStatus(201)
        ->assertJsonStructure([
            'message',
            'recipe' => [
                'id',
                'name',
                'user_id',
                'items' => [
                    ['id', 'recipe_id', 'food_id', 'grams', 'food'],
                ],
            ],
        ]);

    $this->assertDatabaseHas('food_recipes', [
        'user_id' => $user->id,
        'name' => 'pan proteico',
    ]);

    $this->assertDatabaseHas('food_recipe_items', [
        'food_id' => $food1->id,
        'grams' => 60.0,
    ]);
});

test('recipe creation validates unique name per user', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $food = Food::create([
        'name' => 'Avena',
        'calories' => 380,
        'protein' => 13.0,
        'carbs' => 68.0,
        'fats' => 7.0,
        'default_grams' => 100,
    ]);

    // Create recipe for user1
    FoodRecipe::create(['user_id' => $user1->id, 'name' => 'pan de avena']);

    // User 1 tries to create another recipe with same name -> should fail
    $this->actingAs($user1)
        ->postJson('/api/recipes', [
            'name' => 'Pan de avena',
            'items' => [['food_id' => $food->id, 'grams' => 60.0]],
        ])
        ->assertStatus(422);

    // User 2 tries to create recipe with same name -> should succeed because it is unique per user
    $this->actingAs($user2)
        ->postJson('/api/recipes', [
            'name' => 'Pan de avena',
            'items' => [['food_id' => $food->id, 'grams' => 60.0]],
        ])
        ->assertStatus(201);
});

test('user can view a specific recipe', function () {
    $user = User::factory()->create();
    $food = Food::create([
        'name' => 'Avena',
        'calories' => 380,
        'protein' => 13.0,
        'carbs' => 68.0,
        'fats' => 7.0,
        'default_grams' => 100,
    ]);
    $recipe = FoodRecipe::create(['user_id' => $user->id, 'name' => 'pan de avena']);
    FoodRecipeItem::create(['recipe_id' => $recipe->id, 'food_id' => $food->id, 'grams' => 60]);

    $this->actingAs($user)
        ->getJson("/api/recipes/{$recipe->id}")
        ->assertStatus(200)
        ->assertJsonFragment(['name' => 'pan de avena']);
});

test('user cannot view another user recipe', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $recipe = FoodRecipe::create(['user_id' => $user2->id, 'name' => 'pan de avena user2']);

    $this->actingAs($user1)
        ->getJson("/api/recipes/{$recipe->id}")
        ->assertStatus(404);
});

test('user can update their recipe', function () {
    $user = User::factory()->create();
    $food1 = Food::create([
        'name' => 'Avena',
        'calories' => 380,
        'protein' => 13.0,
        'carbs' => 68.0,
        'fats' => 7.0,
        'default_grams' => 100,
    ]);
    $food2 = Food::create([
        'name' => 'Huevo',
        'calories' => 140,
        'protein' => 12.0,
        'carbs' => 1.0,
        'fats' => 10.0,
        'default_grams' => 50,
    ]);

    $recipe = FoodRecipe::create(['user_id' => $user->id, 'name' => 'receta vieja']);
    FoodRecipeItem::create(['recipe_id' => $recipe->id, 'food_id' => $food1->id, 'grams' => 60]);

    $response = $this->actingAs($user)
        ->putJson("/api/recipes/{$recipe->id}", [
            'name' => 'receta nueva',
            'items' => [
                ['food_id' => $food2->id, 'grams' => 80.0],
            ],
        ]);

    $response->assertStatus(200)
        ->assertJsonFragment(['name' => 'receta nueva']);

    $this->assertDatabaseHas('food_recipes', [
        'id' => $recipe->id,
        'name' => 'receta nueva',
    ]);

    // Old item should be deleted, new item should exist
    $this->assertDatabaseMissing('food_recipe_items', [
        'recipe_id' => $recipe->id,
        'food_id' => $food1->id,
    ]);

    $this->assertDatabaseHas('food_recipe_items', [
        'recipe_id' => $recipe->id,
        'food_id' => $food2->id,
        'grams' => 80.0,
    ]);
});

test('user cannot update another user recipe', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $recipe = FoodRecipe::create(['user_id' => $user2->id, 'name' => 'pan de avena']);

    $this->actingAs($user1)
        ->putJson("/api/recipes/{$recipe->id}", [
            'name' => 'hacked name',
            'items' => [],
        ])
        ->assertStatus(404);
});

test('user can delete their recipe', function () {
    $user = User::factory()->create();
    $recipe = FoodRecipe::create(['user_id' => $user->id, 'name' => 'pan de avena']);

    $this->actingAs($user)
        ->deleteJson("/api/recipes/{$recipe->id}")
        ->assertStatus(200);

    $this->assertDatabaseMissing('food_recipes', [
        'id' => $recipe->id,
    ]);
});

test('user cannot delete another user recipe', function () {
    $user1 = User::factory()->create();
    $user2 = User::factory()->create();
    $recipe = FoodRecipe::create(['user_id' => $user2->id, 'name' => 'pan de avena']);

    $this->actingAs($user1)
        ->deleteJson("/api/recipes/{$recipe->id}")
        ->assertStatus(404);
});

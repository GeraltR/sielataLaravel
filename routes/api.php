<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\UsersController;
use App\Http\Controllers\CategoriesController;
use App\Http\Controllers\RegisteredModelsController;
use App\Http\Controllers\ModelsRatingsController;
use App\Http\Controllers\GrandPrixesController;
use App\Http\Controllers\GrandsControler;
use App\Http\Controllers\Api\FestivalController;
use App\Http\Controllers\Api\FestivalTopicController;
use App\Http\Controllers\Api\SponsorController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\WeatherController;
use App\Http\Controllers\PastGrandsController;
use App\Http\Controllers\PastRegisteredModelsController;

Route::middleware(['auth:sanctum'])->get('/user', function (Request $request) {
    return $request->user();
});

Route::middleware(['auth:sanctum'])->get('/learners/{id}', [UsersController::class, 'get_learners']);
Route::middleware(['auth:sanctum', 'can:admin'])->get('/finduser/{find}', [UsersController::class, 'get_users_with_registered_models']);
Route::middleware(['auth:sanctum'])->post('/update_user/{id}', [UsersController::class, 'update']);
Route::middleware(['auth:sanctum', 'can:admin'])->post('/shortupdate_user/{id}', [UsersController::class, 'short_update']);
Route::middleware(['auth:sanctum'])->post('/change_teacher/{id}', [UsersController::class, 'change_teacher']);
Route::middleware(['auth:sanctum'])->post('/add_learner/{id}', [UsersController::class, 'add_learner']);
Route::middleware(['auth:sanctum'])->post('/update_learner/{id}', [UsersController::class, 'update_learner']);
Route::middleware(['auth:sanctum'])->delete('/delete_learner/{id}', [UsersController::class, 'delete_learner']);

Route::middleware(['auth:sanctum'])->get('/categories/{rok}', [CategoriesController::class, 'get_categories']);

Route::middleware(['auth:sanctum'])->get('/models/{id}', [RegisteredModelsController::class, 'get_models']);
Route::middleware(['auth:sanctum', 'can:judge'])->get('/printmodels/byuser/{user_id}', [RegisteredModelsController::class, 'print_models_by_user']);
Route::middleware(['auth:sanctum', 'can:judge'])->get('/printmodels/filter/classfilter/{idclass}/age/{age}', [RegisteredModelsController::class, 'print_models_by_filter']);
Route::middleware(['auth:sanctum', 'can:judge'])->get('/printmodels/{range}', [RegisteredModelsController::class, 'print_models']);
Route::middleware(['auth:sanctum', 'can:admin'])->get('/listModels/classfilter/{idclass}/category/{id}/age/{age}/name/{name}', [RegisteredModelsController::class, 'get_list_models']);
Route::middleware(['auth:sanctum', 'can:judge'])->get('/list2points/{category}/{userid}', [RegisteredModelsController::class, 'get_list2points']);
Route::middleware(['auth:sanctum', 'can:admin'])->get('/twocategories/{categorya}/{categoryb}', [RegisteredModelsController::class, 'get_twocategories']);
Route::middleware(['auth:sanctum', 'can:admin'])->get('/ratingmodels/{category}', [RegisteredModelsController::class, 'get_models_in_category']);
Route::middleware(['auth:sanctum', 'can:admin'])->get('/statistics', [RegisteredModelsController::class, 'get_statistics']);
Route::middleware(['auth:sanctum', 'can:admin'])->get('/listregisteredteenager', [RegisteredModelsController::class, 'get_list_registered_teenager']);
Route::middleware(['auth:sanctum', 'can:admin'])->post('/connectcategories/{categorya}/{categoryb}', [RegisteredModelsController::class, 'connect_category']);
Route::middleware(['auth:sanctum'])->post('/add_model', [RegisteredModelsController::class, 'store']);
Route::middleware(['auth:sanctum'])->post('/update_model/{id}', [RegisteredModelsController::class, 'update_model']);
Route::middleware(['auth:sanctum', 'can:admin', 'scoring.window'])->post('/saverating', [RegisteredModelsController::class, 'save_rating']);
Route::middleware(['auth:sanctum', 'can:admin'])->post('/removeabsent/{id}', [RegisteredModelsController::class, 'remove_absent_model']);
Route::middleware(['auth:sanctum'])->delete('/delete_model/{id}', [RegisteredModelsController::class, 'delete_model']);

Route::middleware(['auth:sanctum', 'can:judge', 'scoring.window'])->post('/set_points/{user_id}', [ModelsRatingsController::class, 'set_points']);

Route::middleware(['auth:sanctum', 'can:admin'])->post('/add_grand', [GrandsControler::class, 'store']);
Route::middleware(['auth:sanctum', 'can:admin'])->delete('/delete_result_grand_prix/{id}', [GrandsControler::class, 'delete_result_grand_prix']);

Route::middleware(['auth:sanctum', 'can:admin'])->get('/listgrandprixes/{isactiv}', [GrandPrixesController::class, 'get_list_grand_prixes']);
Route::middleware(['auth:sanctum', 'can:admin'])->post('/grandprixes', [GrandPrixesController::class, 'store']);
Route::middleware(['auth:sanctum', 'can:admin'])->put('/grandprixes/{id}', [GrandPrixesController::class, 'update']);
Route::middleware(['auth:sanctum', 'can:admin'])->get('/grandprixes/{id}/deletable', [GrandPrixesController::class, 'checkDeletable']);
Route::middleware(['auth:sanctum', 'can:admin'])->delete('/grandprixes/{id}', [GrandPrixesController::class, 'destroy']);


Route::get('/rewardmodels/{category_id}', [RegisteredModelsController::class, 'get_reward_models']);
Route::get('/resultgrandprixes/{order}', [GrandsControler::class, 'get_list']);

Route::get('/pastrewardmodels/{category_id}/{year}', [PastRegisteredModelsController::class, 'get_reward_models']);
Route::get('/pastresultgrandprixes/{order}/{year}', [PastGrandsController::class, 'get_list']);
Route::get('/years', [PastRegisteredModelsController::class, 'get_years']);
Route::get('/grandprixyears', [PastGrandsController::class, 'get_years']);

Route::get('/festival/current', [FestivalController::class, 'current']);
Route::get('/festival/current/rules', [FestivalController::class, 'rules']);
Route::get('/festival/current/topics', [FestivalTopicController::class, 'current']);

Route::get('/sponsors', [SponsorController::class, 'index']);

Route::post('/contact', [ContactController::class, 'send'])
    ->middleware('throttle:5,1,contact');

Route::get('/weather/history', [WeatherController::class, 'history']);
Route::post('/weather/log', [WeatherController::class, 'store'])
    ->middleware('throttle:10,1,weather');
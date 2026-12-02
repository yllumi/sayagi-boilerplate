<?php

use plugin\todo\app\controller\admin\TodoController as AdminTodoController;
use plugin\todo\app\controller\api\TodoController as ApiTodoController;
use Webman\Route;

// Admin panel CRUD
Route::group('/app/todo', function () {
    Route::get('', [AdminTodoController::class, 'index']);
    Route::get('/', [AdminTodoController::class, 'index']);
    Route::get('/data', [AdminTodoController::class, 'data']);
    Route::post('/store', [AdminTodoController::class, 'store']);
    Route::get('/{id}', [AdminTodoController::class, 'show']);
    Route::post('/{id}/update', [AdminTodoController::class, 'update']);
    Route::post('/{id}/toggle', [AdminTodoController::class, 'toggle']);
    Route::post('/{id}/delete', [AdminTodoController::class, 'delete']);
});

// Public API consumed by the frontend page (app/pages/todo)
Route::group('/api/todo', function () {
    Route::get('', [ApiTodoController::class, 'index']);
    Route::get('/', [ApiTodoController::class, 'index']);
    Route::post('', [ApiTodoController::class, 'store']);
    Route::post('/', [ApiTodoController::class, 'store']);
    Route::get('/{id}', [ApiTodoController::class, 'show']);
    Route::post('/{id}/update', [ApiTodoController::class, 'update']);
    Route::post('/{id}/toggle', [ApiTodoController::class, 'toggle']);
    Route::post('/{id}/delete', [ApiTodoController::class, 'delete']);
});

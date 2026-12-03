<?php

use App\Http\Controllers\Api\V1\ExamApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function (): void {
    Route::get('/ping', [ExamApiController::class, 'ping'])->name('api.v1.ping');
    Route::post('/exam/join', [ExamApiController::class, 'join'])->name('api.v1.exam.join');

    Route::middleware('auth:sanctum')->group(function (): void {
        Route::get('/exam/{attempt}/questions', [ExamApiController::class, 'questions'])->name('api.v1.exam.questions');
        Route::post('/exam/{attempt}/answers', [ExamApiController::class, 'saveAnswers'])->name('api.v1.exam.answers');
        Route::post('/exam/{attempt}/violations', [ExamApiController::class, 'recordViolation'])->name('api.v1.exam.violations');
        Route::post('/exam/{attempt}/submit', [ExamApiController::class, 'submit'])->name('api.v1.exam.submit');
    });
});

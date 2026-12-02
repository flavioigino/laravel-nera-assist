<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AssistApiController;
use App\Http\Middleware\AuthenticateInstallation;
Route::prefix('v1')->middleware([AuthenticateInstallation::class])->group(function(){
 Route::post('history',[AssistApiController::class,'history'])->middleware('throttle:120,1,nera-history');
 Route::post('ask/stream',[AssistApiController::class,'stream'])->middleware('throttle:60,1,nera-ask');
 Route::post('ask',[AssistApiController::class,'ask'])->middleware('throttle:60,1,nera-ask');
 Route::post('messages/{message}/feedback',[AssistApiController::class,'feedback'])->whereUuid('message')->middleware('throttle:60,1,nera-feedback');
});

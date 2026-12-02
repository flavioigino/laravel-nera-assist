<?php
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\NeraAssistChatController;
Route::middleware(['auth','throttle:20,1'])->prefix('nera-assist')->name('nera-assist.')->group(function(){
 Route::post('ask',[NeraAssistChatController::class,'ask'])->name('ask');
 Route::post('feedback',[NeraAssistChatController::class,'feedback'])->name('feedback');
 Route::post('reset',[NeraAssistChatController::class,'reset'])->name('reset');
});

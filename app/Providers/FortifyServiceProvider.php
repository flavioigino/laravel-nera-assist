<?php
namespace App\Providers;
use App\Actions\Fortify\{CreateNewUser,ResetUserPassword,UpdateUserPassword,UpdateUserProfileInformation};
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
class FortifyServiceProvider extends ServiceProvider {
 public function boot(): void {
  Fortify::authenticateUsing(function (Request $request) {
   $user = \App\Models\User::where('email', $request->input(Fortify::username()))->first();
   return $user && $user->is_active && \Illuminate\Support\Facades\Hash::check((string)$request->input('password'), $user->password) ? $user : null;
  });
  Fortify::createUsersUsing(CreateNewUser::class);
  Fortify::updateUserProfileInformationUsing(UpdateUserProfileInformation::class);
  Fortify::updateUserPasswordsUsing(UpdateUserPassword::class);
  Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
  Fortify::loginView(fn()=>view('auth.login'));
  Fortify::requestPasswordResetLinkView(fn()=>view('auth.forgot-password'));
  Fortify::resetPasswordView(fn(Request $request)=>view('auth.reset-password',['request'=>$request]));
  Fortify::verifyEmailView(fn()=>view('auth.verify-email'));
  Fortify::confirmPasswordView(fn()=>view('auth.confirm-password'));
  Fortify::twoFactorChallengeView(fn()=>view('auth.two-factor-challenge'));
  RateLimiter::for('login',fn(Request $request)=>Limit::perMinute(5)->by(Str::transliterate(Str::lower($request->input(Fortify::username(),'')).'|'.$request->ip())));
  RateLimiter::for('two-factor',fn(Request $request)=>Limit::perMinute(5)->by($request->session()->get('login.id') ?: $request->ip()));
 }
}

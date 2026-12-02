<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
class AuthenticateInstallation {
 public function handle(Request $request, Closure $next) {
  $token=$request->bearerToken();
  $installation=$token && strlen($token)===64 ? DB::table('installations')->where('token_hash',hash('sha256',$token))->where('is_active',true)->first():null;
  if(!$installation)return response()->json(['message'=>'Credencial inválida.'],401);
  $request->attributes->set('installation',$installation);
  return $next($request);
 }
}

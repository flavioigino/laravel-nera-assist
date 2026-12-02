<?php
namespace App\Models;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;
class User extends Authenticatable implements MustVerifyEmail {
 use HasFactory, Notifiable, HasRoles, TwoFactorAuthenticatable;
 protected $guard_name = 'web';
 protected $fillable = ['name','email','password','is_active'];
 protected $hidden = ['password','remember_token','two_factor_secret','two_factor_recovery_codes'];
 protected function casts(): array { return ['email_verified_at'=>'datetime','password'=>'hashed','is_active'=>'boolean']; }
}

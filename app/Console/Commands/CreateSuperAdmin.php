<?php
namespace App\Console\Commands;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\{DB,Validator};
use Illuminate\Validation\Rules\Password;
use Spatie\Permission\Models\Role;
class CreateSuperAdmin extends Command {
 protected $signature='nera:super-admin';
 protected $description='Cria um administrador inicial sem senha padrão';
 public function handle(): int {
  $name=$this->ask('Nome'); $email=$this->ask('E-mail'); $password=$this->secret('Senha'); $confirmation=$this->secret('Confirme a senha');
  $v=Validator::make(['name'=>$name,'email'=>$email,'password'=>$password,'password_confirmation'=>$confirmation],['name'=>'required|string|max:255','email'=>'required|email|max:255|unique:users,email','password'=>['required','confirmed',Password::min(12)]]);
  if($v->fails()){foreach($v->errors()->all() as $error){$this->error($error);}return self::FAILURE;}
  DB::transaction(function() use($name,$email,$password){$user=User::create(compact('name','email','password'));$user->assignRole(Role::findOrCreate('Super Admin','web'));});
  $this->info('Administrador criado. Confirme o e-mail após entrar.'); return self::SUCCESS;
 }
}

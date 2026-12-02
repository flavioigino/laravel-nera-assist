<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Spatie\Permission\Models\{Role,Permission};
use Spatie\Permission\PermissionRegistrar;
class PermissionSeeder extends Seeder {
 public function run(): void {
  app(PermissionRegistrar::class)->forgetCachedPermissions();
  $role=Role::findOrCreate('Super Admin','web');
  foreach(['learning.review','learning.rollback'] as $permission) $role->givePermissionTo(Permission::findOrCreate($permission,'web'));
  $role->givePermissionTo(Permission::findOrCreate('learning.index','web'));
  $role->givePermissionTo(Permission::findOrCreate('learning.suggestions','web'));
  $role->givePermissionTo(Permission::findOrCreate('suggestions.index','web'));
  foreach(['insights.index','conversations.index','conversations.show','installations.index','installations.store','installations.update','unanswered.index'] as $permission) $role->givePermissionTo(Permission::findOrCreate($permission,'web'));
  $role->givePermissionTo(Permission::findOrCreate('text-lab.index','web'));
  $role->givePermissionTo(Permission::findOrCreate('engine-lab.index','web'));
  foreach(['users', 'roles', 'permissions', 'products', 'product-modules', 'knowledge-categories', 'knowledge-tags', 'knowledge-articles', 'vocabulary', 'synonyms', 'dictionary-entries', 'stop-words', 'abbreviations', 'spelling-corrections', 'intents', 'intent-patterns'] as $resource){foreach(['index','create','store','show','edit','update','destroy'] as $action){$role->givePermissionTo(Permission::findOrCreate("$resource.$action",'web'));}}
 }
}

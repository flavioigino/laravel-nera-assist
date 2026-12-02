<?php
namespace Tests\Feature;
use App\Models\User;
use Database\Seeders\PermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class RbacTest extends TestCase {
 use RefreshDatabase;
 public function test_admin_can_create_role_and_regular_user_cannot(): void {
  $this->seed(PermissionSeeder::class); $admin=User::factory()->create(); $admin->assignRole('Super Admin');
  $this->actingAs($admin)->post(route('roles.store'),['name'=>'Editor'])->assertRedirect(route('roles.index'));
  $this->assertDatabaseHas('roles',['name'=>'Editor']);
  $user=User::factory()->create(); $user->givePermissionTo('roles.store');
  $this->actingAs($user)->post(route('roles.store'),['name'=>'Forbidden'])->assertForbidden();
 }
 public function test_super_admin_cannot_be_deleted(): void {
  $this->seed(PermissionSeeder::class); $admin=User::factory()->create(); $admin->assignRole('Super Admin');
  $this->actingAs($admin)->delete(route('users.destroy',$admin))->assertForbidden();
 }
 public function test_inactive_user_is_logged_out(): void {
  $user=User::factory()->create(['is_active'=>false]); $this->actingAs($user)->get('/dashboard')->assertRedirect(route('login')); $this->assertGuest();
 }
}

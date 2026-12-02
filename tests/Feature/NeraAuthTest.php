<?php
namespace Tests\Feature;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class NeraAuthTest extends TestCase {
 use RefreshDatabase;
 public function test_guest_is_redirected(): void {$this->get('/dashboard')->assertRedirect('/login');}
 public function test_login_view(): void {$this->get('/login')->assertOk();}
 public function test_verified_user_can_access_dashboard(): void {$this->actingAs(User::factory()->create())->get('/dashboard')->assertOk();}
 public function test_unverified_user_cannot_access_dashboard(): void {$this->actingAs(User::factory()->unverified()->create())->get('/dashboard')->assertRedirect(route('verification.notice'));}
 public function test_registration_disabled(): void {$this->get('/register')->assertNotFound(); $this->post('/register', [])->assertNotFound();}
}

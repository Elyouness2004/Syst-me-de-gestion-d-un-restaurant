<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuthenticationTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_to_login(): void
    {
        $this->get('/')->assertRedirect('/connexion');
    }

    public function test_active_user_can_login_and_logout(): void
    {
        $user = User::create(['name' => 'Gérant', 'email' => 'gerant@test.ma', 'password' => 'secret123', 'role' => 'manager']);
        $this->post('/connexion', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect('/');
        $this->assertAuthenticatedAs($user);
        $this->post('/deconnexion')->assertRedirect('/connexion');
        $this->assertGuest();
    }

    public function test_stock_user_cannot_open_dashboard_and_lands_on_deliveries(): void
    {
        $user = User::create(['name' => 'Responsable', 'email' => 'stock@test.ma', 'password' => 'secret123', 'role' => 'stock']);

        $this->post('/connexion', ['email' => $user->email, 'password' => 'secret123'])->assertRedirect('/livraisons');
        $this->get('/')->assertForbidden();
        $this->get('/livraisons')->assertOk()->assertDontSee("Vue d'ensemble");
    }
}

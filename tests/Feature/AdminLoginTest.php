<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminLoginTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_login_requires_all_three_fields_and_a_matching_role(): void
    {
        $admin = User::factory()->create(['role' => 'ngo', 'staff_id' => 'staff1', 'contact_no' => '000', 'department' => 'Support']);
        $login = ['email' => $admin->email, 'password' => 'password'];
        $this->get('/admin/login')->assertOk()->assertSee('Admin username');
        $this->post('/login', $login)->assertSessionHasErrors('email');
        $this->post('/admin/login', $login)->assertSessionHasErrors('username');
        $this->post('/admin/login', $login + ['username' => 'wrong'])->assertSessionHasErrors('email');
        $this->assertGuest();
        $this->post('/admin/login', $login + ['username' => 'staff1'])->assertRedirectToRoute('home');
        $this->assertAuthenticatedAs($admin);
        $this->get('/home')->assertOk()->assertSee('Admin dashboard')->assertSee('Select a child to monitor')
            ->assertSee('Edit questions')->assertSee('View reports')->assertSee('Give feedback')->assertSee('Manage activities');
        $this->get('/reporting')->assertForbidden();
        $this->post('/logout')->assertRedirectToRoute('login');
        $this->assertGuest();
    }

    public function test_parent_cannot_use_admin_login_or_register_as_admin(): void
    {
        $parent = User::factory()->create(['role' => 'parent', 'staff_id' => 'staff1']);
        $this->post('/admin/login', ['username' => 'staff1', 'email' => $parent->email, 'password' => 'password'])->assertSessionHasErrors('email');
        $this->post('/register', ['role' => 'ngo'])->assertSessionHasErrors('role');
        $this->assertGuest();
    }
}

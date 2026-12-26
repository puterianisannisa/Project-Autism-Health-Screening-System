<?php

namespace Tests\Feature;

use Database\Seeders\MChatRQuestionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PresentationFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_parent_can_present_the_linked_steps(): void
    {
        $this->seed([MChatRQuestionSeeder::class]);
        $this->get('/')->assertOk()->assertSee(route('register'));
        $this->get('/register')->assertOk();
        $parent = ['name' => 'Sam', 'email' => 'sam@example.test', 'contact_no' => '0123456789'];
        $this->post('/register', $parent + [
            'role' => 'parent', 'password' => 'demo-test', 'password_confirmation' => 'demo-test',
        ])->assertRedirectToRoute('profile');
        $this->put('/profile', $parent + ['relationship' => 'Mother'])->assertSessionHasNoErrors();
        $this->post('/children', [
            'child_name' => 'Alex', 'birth_date' => '2024-06-12',
            'gender' => 'male', 'my_kid_no' => '240612010001',
        ])->assertSessionHasNoErrors();
        $this->get('/profile')->assertOk()->assertSee('Alex')->assertSee(route('screening.index'));
        $this->get('/screening')->assertOk()->assertSee(route('reporting.index'));
        $this->get('/screening/create')->assertOk()->assertViewHas('questions', fn ($questions): bool => $questions->count() === 20);
        $this->followingRedirects()->post('/screening', [
            'action' => 'submit', 'answers' => array_fill(1, 20, '1'),
        ])->assertOk()->assertSee(route('reporting.index'));
        $this->assertDatabaseHas('screening_sessions', ['completion_status' => 'completed']);
        $this->get('/reporting')->assertOk()->assertSee('Continue to dashboard')->assertSee(route('home'));
        $this->get('/home')->assertOk()->assertSee('Alex')->assertSee(route('daily-routines.index'))
            ->assertSee(route('daily-routines.create'))->assertSee(route('screening.create'))
            ->assertSee(route('reporting.index'))->assertSee(route('navigator.page', 'support'))
            ->assertSee(route('navigator.page', 'check-in'))->assertSee(route('logout'));
        $this->get('/daily-routines')->assertOk()->assertSee(route('navigator.page'));
        $this->get('/navigator')->assertOk()->assertSee('Back to dashboard')->assertSee(route('home'));
        $this->post('/logout');
        $this->post('/login', ['email' => $parent['email'], 'password' => 'demo-test'])->assertRedirectToRoute('home');
        $this->get('/home')->assertOk()->assertSee(route('profile'));
    }
}

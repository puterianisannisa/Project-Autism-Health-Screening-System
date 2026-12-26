<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FamilyDataTest extends TestCase
{
    use RefreshDatabase;

    public function test_guests_and_missing_children(): void
    {
        foreach (['/home', '/navigator', '/reporting', '/daily-routines', '/screening', '/notifications'] as $url) {
            $this->get($url)->assertRedirectToRoute('login');
        }
        $this->actingAs(User::factory()->create(['role' => 'parent', 'contact_no' => '123', 'relationship' => 'Mother']))->get('/home')->assertOk()->assertSee('Add a child');
        $this->get('/screening')->assertRedirectToRoute('profile');
    }

    public function test_siblings_and_other_families_are_isolated(): void
    {
        Storage::fake('local');
        $owner = User::factory()->create(['role' => 'parent', 'contact_no' => '123', 'relationship' => 'Mother']);
        $other = User::factory()->create(['role' => 'parent', 'contact_no' => '456', 'relationship' => 'Father']);
        foreach ([$owner, $owner, $other] as $i => $user) {
            Child::create(['user_id' => $user->id, 'child_name' => 'Kid'.$i, 'gender' => 'male', 'birth_date' => '2024-08-10']);
        }
        $this->actingAs($owner)->withSession(['child_id' => 1]);
        $this->post('/screening', ['action' => 'submit', 'answers' => array_fill(1, 20, '1')])->assertRedirectToRoute('reporting.show', 1);
        $this->post('/daily-routines', ['title' => 'Brush teeth', 'scheduled_time' => '09:00', 'repeat_type' => 'daily', 'notify_before_minutes' => 10, 'overdue_after_minutes' => 5])->assertSessionHasNoErrors();
        $this->patch('/daily-routines/1/toggle')->assertRedirect();
        $this->get('/home')->assertOk()->assertSee('1 of 1 complete');
        $this->get('/reporting')->assertOk()->assertSee('Brush teeth');
        $this->travel(1)->days();
        $this->get('/home')->assertOk()->assertSee('0 of 1 complete');
        $this->get('/reporting')->assertSee('1 recorded');
        $this->post('/reporting/1', ['notes' => 'private note', 'attachment' => UploadedFile::fake()->create('a.pdf', 12, 'application/pdf')])->assertSessionHasNoErrors();
        $this->get('/reporting/files/1')->assertOk();
        $this->post('/children/select', ['child_id' => 2, 'destination' => 'daily-routines.index', 'view' => 'progress'])->assertRedirect('/daily-routines?view=progress');
        $this->get('/daily-routines?view=progress')->assertOk()->assertDontSee('Brush teeth');
        $this->post('/children/select', ['child_id' => 1, 'destination' => 'reporting.index'])->assertRedirect('/reporting');
        $this->post('/children/select', ['child_id' => 2, 'destination' => 'navigator.page'])->assertRedirect('/navigator');
        $this->get('/navigator')->assertRedirect('/screening');
        $this->get('/home')->assertOk()->assertDontSee('Brush teeth');
        $this->post('/screening', ['_child' => 1])->assertStatus(409);
        foreach ([$owner, $other] as $user) {
            $this->actingAs($user)->withSession(['child_id' => $user->id === $owner->id ? 2 : 3]);
            $this->get('/screening/1')->assertNotFound();
            $this->delete('/screening/1')->assertNotFound();
            $this->patch('/daily-routines/1/toggle')->assertNotFound();
            $this->get('/daily-routines/1/edit')->assertNotFound();
            $this->get('/reporting/1')->assertNotFound();
            $this->get('/reporting/files/1')->assertNotFound();
            $this->get('/navigator?screen=1')->assertNotFound();
            $this->get('/reporting')->assertOk()->assertDontSee('private note');
        }
        $this->post('/children/select', ['child_id' => 1])->assertNotFound();
    }
}

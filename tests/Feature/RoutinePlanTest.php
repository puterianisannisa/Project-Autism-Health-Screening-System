<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoutinePlanTest extends TestCase
{
    use RefreshDatabase;

    public function test_tomorrow_is_visible_but_not_due_or_missed_today(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(15, 0));
        $user = User::factory()->create(['role' => 'parent', 'contact_no' => '123', 'relationship' => 'Mother']);
        $child = Child::create(['user_id' => $user->id, 'child_name' => 'Lily', 'gender' => 'female', 'birth_date' => '2023-08-10']);
        $this->actingAs($user)->withSession(['child_id' => $child->id]);
        $this->get('/home')->assertSee('3 years 4 months')->assertSee('Plan day')->assertDontSee('View schedule');
        $this->post('/daily-routines/build', ['activities' => ['wake'], 'times' => ['wake' => '07:00'], 'minutes' => ['wake' => 10], 'start_tomorrow' => 1])->assertSessionHasNoErrors();
        $this->post('/daily-routines', ['title' => 'Quiet game', 'scheduled_time' => '08:00', 'repeat_type' => 'daily', 'notify_before_minutes' => 10, 'notify_overdue_enabled' => 1, 'overdue_after_minutes' => 5, 'start_tomorrow' => 1])->assertSessionHasNoErrors();
        $this->get('/daily-routines')->assertOk()->assertSee('Starts tomorrow')->assertSee('Quiet game')->assertSee('Wake up')->assertDontSee('Mark as completed')->assertSee('0 overdue');
        $this->get('/daily-routines?view=checklist')->assertOk()->assertSee('Nothing scheduled today')->assertDontSee('Quiet game');
        $this->get('/notifications')->assertDontSee('Quiet game')->assertDontSee('Wake up');
        $this->get('/home')->assertSee('Nothing scheduled today')->assertSee('View schedule')->assertDontSee('Plan day');
        $this->patch('/daily-routines/1/toggle')->assertRedirect();
        $this->travel(1)->days();
        $this->get('/daily-routines?view=checklist')->assertOk()->assertSee('0 of 2 routines')->assertSee('Quiet game')->assertSee('Wake up');
        $this->get('/notifications')->assertSee('Quiet game');
        $this->assertDatabaseCount('routine_logs', 0);
    }

    public function test_planning_conflicts_and_daily_progress(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 10)->setTime(10, 0));
        $user = User::factory()->create(['role' => 'parent', 'contact_no' => '123', 'relationship' => 'Mother']);
        $child = Child::create(['user_id' => $user->id, 'child_name' => 'Lily', 'gender' => 'female', 'birth_date' => '2024-08-10']);
        $this->actingAs($user)->withSession(['child_id' => $child->id]);
        $this->get('/daily-routines?view=plan')->assertOk()->assertSee('Build your schedule');
        $this->get('/daily-routines?view=progress')->assertOk()->assertSee('Nothing scheduled today');
        $data = ['activities' => ['wake', 'wash'], 'times' => ['wake' => '07:00', 'wash' => '07:05'], 'minutes' => ['wake' => 10, 'wash' => 15]];
        $this->post('/daily-routines/build', $data)->assertSessionHasErrors('scheduled_time');
        $this->assertDatabaseCount('daily_routines', 0);
        $data['times']['wash'] = '07:10';
        $this->post('/daily-routines/build', $data)->assertSessionHasNoErrors();
        $this->get('/daily-routines')->assertOk()->assertSee('Open the curtains')->assertSee('Task details');
        $this->post('/daily-routines', ['title' => 'Play', 'repeat_type' => 'daily', 'scheduled_time' => '07:20', 'duration_minutes' => 10, 'notify_before_minutes' => 10, 'overdue_after_minutes' => 5])->assertSessionHasErrors('scheduled_time');
        $this->assertDatabaseCount('daily_routines', 2);
        $this->patch('/daily-routines/1/toggle', ['view' => 'checklist'])->assertRedirect('/daily-routines?view=checklist');
        $this->get('/daily-routines?view=checklist')->assertOk()->assertSee('1 of 2 routines')->assertDontSee('Delete')->assertSee('Mark as pending');
        $this->get('/daily-routines/1/edit')->assertOk()->assertSee('Back to schedule');
        $this->get('/daily-routines/create')->assertOk()->assertSee('Choose one or more days');
        $this->travel(1)->days();
        $this->get('/daily-routines?view=progress')->assertOk()->assertSee('1 missed')->assertSee('1 completed')->assertSee('2 pending');
        $this->get('/daily-routines?view=progress')->assertOk();
        $this->assertDatabaseCount('routine_logs', 2);
    }
}

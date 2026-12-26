<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_reports_and_alerts_follow_completed_screenings(): void
    {
        $user = User::factory()->create(['role' => 'parent', 'contact_no' => '123', 'relationship' => 'Mother']);
        Child::create(['user_id' => $user->id, 'child_name' => 'Lily', 'gender' => 'female', 'birth_date' => '2024-08-10']);
        $this->actingAs($user)->withSession(['child_id' => 1]);
        $this->get('/reports')->assertRedirect('/reporting');
        $this->get('/reporting')->assertOk()->assertSee('No completed screenings');
        $this->post('/screening', ['answers' => [1 => '1']])->assertSessionHasNoErrors();
        $this->assertDatabaseCount('family_reports', 0);
        $this->get('/home')->assertSee('Resume unfinished screening');
        $answers = array_fill(1, 20, '1');
        $answers[1] = '0';
        $this->put('/screening/1', ['action' => 'submit', 'answers' => $answers])->assertRedirectToRoute('reporting.show', 1);
        $this->post('/reporting/generate')->assertRedirectToRoute('reporting.show', 1);
        $this->assertDatabaseCount('family_reports', 1);
        $this->get('/navigator')->assertOk()->assertSee('hero guidance')->assertSee('Arrange a follow-up');
        $this->get('/reporting')->assertOk()->assertSee('M-CHAT-R score trend')->assertSee('M-CHAT-R risk gauge')->assertDontSee('Generate latest report');
        $this->get('/reporting/history')->assertOk()->assertSee('Moderate likelihood')->assertDontSee('M-CHAT-R risk gauge')->assertSee('Filter reports');
        $this->get('/reporting/history?risk=Low')->assertOk()->assertSee('No reports match this filter.');
        $this->post('/reporting/1', ['notes' => 'My notes', 'risk_level' => 'High'])->assertRedirect();
        $this->get('/reporting/1')->assertSee('How to interpret the score')->assertSee('My notes')->assertSee('Moderate likelihood');
        $this->get('/notifications')->assertOk()->assertSee('Report ready');
        $this->post('/notifications/read')->assertRedirect();
        $this->get('/notifications')->assertDontSee('● New');
        $this->delete('/screening/1')->assertRedirect();
        $this->get('/reporting/history')->assertSee('Archived');
    }
}

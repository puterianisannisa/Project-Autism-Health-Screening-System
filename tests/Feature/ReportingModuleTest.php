<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportChild;
use App\Models\ReportNotification;
use App\Models\ReportRoutine;
use App\Models\ReportScreening;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReportingModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporting_index_shows_seed_prompt_when_no_children_exist(): void
    {
        $this->get(route('reporting.index'))
            ->assertOk()
            ->assertSee('Load Sample Presentation Data');
    }

    public function test_reporting_index_shows_empty_state_for_child_without_reports(): void
    {
        $child = ReportChild::factory()->create(['full_name' => 'Adam Tan']);

        $this->get(route('reporting.index'))
            ->assertOk()
            ->assertSee('Generate Report')
            ->assertSee("No reports generated yet for {$child->full_name}")
            ->assertSee('M-CHAT-R Score Journey')
            ->assertSee('Routine Rhythm Snapshot')
            ->assertSee('Preliminary Screening Support Only');
    }

    public function test_reports_alias_redirects_to_reporting(): void
    {
        $this->get('/reports')->assertRedirect('/reporting');
    }

    public function test_store_report_validates_selection_and_situation_notes(): void
    {
        $child = ReportChild::factory()->create();
        $screening = ReportScreening::factory()->create(['child_id' => $child->id]);

        $this->from(route('reporting.create'))
            ->post(route('reporting.store'), [
                'title' => 'Empty Selection Report',
                'child_situation_notes' => 'Child communicates clearly during morning routine.',
            ])
            ->assertRedirect(route('reporting.create'))
            ->assertSessionHasErrors('selection');

        $this->from(route('reporting.create'))
            ->post(route('reporting.store'), [
                'title' => 'Short Notes Report',
                'screening_ids' => [$screening->id],
                'child_situation_notes' => 'Short',
            ])
            ->assertRedirect(route('reporting.create'))
            ->assertSessionHasErrors('child_situation_notes');
    }

    public function test_full_crud_lifecycle_pivot_sync_and_automatic_notification_on_update(): void
    {
        $child = ReportChild::factory()->create(['full_name' => 'Adam Tan']);
        $screening = ReportScreening::factory()->create([
            'child_id' => $child->id,
            'score' => 1,
            'risk_level' => 'Low',
            'confidence_level' => 'High',
        ]);
        $routineA = ReportRoutine::factory()->create(['child_id' => $child->id, 'status' => 'Done']);
        $routineB = ReportRoutine::factory()->create(['child_id' => $child->id, 'status' => 'Pending']);

        // CREATE (simplified parent flow: title + checkboxes + situation notes; risk & status auto-derived)
        $storeResponse = $this->post(route('reporting.store'), [
            'title' => 'December 2026 Progress Report',
            'screening_ids' => [$screening->id],
            'routine_ids' => [$routineA->id],
            'child_situation_notes' => 'Adam responds to his name and uses visual routine cards smoothly.',
        ]);

        $report = Report::firstOrFail();
        $storeResponse->assertRedirect(route('reporting.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'child_id' => $child->id,
            'title' => 'December 2026 Progress Report',
            'risk_score' => 1,
            'risk_level' => 'Low',
            'next_step_action' => 'Rescreening & Continuous Observation',
            'status' => 'Finalized',
        ]);
        $this->assertDatabaseHas('report_screening', [
            'report_id' => $report->id,
            'report_screening_id' => $screening->id,
        ]);
        $this->assertDatabaseHas('report_routine', [
            'report_id' => $report->id,
            'report_routine_id' => $routineA->id,
        ]);
        $this->assertSame(0, ReportNotification::count());

        // READ formatted report
        $this->get(route('reporting.show', $report))
            ->assertOk()
            ->assertSee('December 2026 Progress Report')
            ->assertSee('Adam Tan')
            ->assertSee('Rescreening & Continuous Observation')
            ->assertSee('Mandatory Clinical Disclaimer');

        // UPDATE (Escalate Low -> High + sync routines + auto-create notification)
        $this->put(route('reporting.update', $report), [
            'title' => 'December 2026 Escalated Report',
            'report_date' => '2026-12-15',
            'screening_ids' => [$screening->id],
            'routine_ids' => [$routineA->id, $routineB->id],
            'risk_level' => 'High',
            'confidence_level' => 'High',
            'status' => 'Shared with Professional',
            'child_situation_notes' => 'Updated notes after noticing sensory sensitivity during crowded outings.',
            'reviewer_notes' => 'Recommend KKM developmental pediatrician consultation.',
        ])->assertRedirect(route('reporting.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'title' => 'December 2026 Escalated Report',
            'risk_level' => 'High',
            'next_step_action' => 'Professional Documentation & Urgent Clinical/NGO Referral',
            'status' => 'Shared with Professional',
        ]);
        $this->assertDatabaseHas('report_routine', [
            'report_id' => $report->id,
            'report_routine_id' => $routineB->id,
        ]);
        $this->assertDatabaseHas('report_notifications', [
            'report_id' => $report->id,
            'child_id' => $child->id,
            'type' => 'pathway_escalated',
            'is_read' => false,
        ]);

        // Notification actions (Read, Toggle, Mark All Read, Delete)
        $notification = ReportNotification::firstOrFail();
        $this->get(route('reporting.notifications'))
            ->assertOk()
            ->assertSee('Pathway Escalated: December 2026 Escalated Report');

        $this->patch(route('reporting.notifications.toggle', $notification))
            ->assertRedirect();
        $this->assertTrue($notification->fresh()->is_read);

        // NAVIGATOR HANDOFF PREVIEW (Step 4 -> Step 5 standalone bridge)
        $this->get(route('reporting.navigator-handoff', $report))
            ->assertOk()
            ->assertSee('Moderate / High Risk Pathway')
            ->assertSee('Malaysian NGO & Clinic Directory');

        // CONFIRM DELETE STEP (satisfies CRUD sign-off checklist without JS)
        $this->get(route('reporting.confirm-delete', $report))
            ->assertOk()
            ->assertSee('Delete this generated report?')
            ->assertSee('December 2026 Escalated Report');

        // DELETE report (nullOnDelete preserves notification audit trail safely)
        $this->delete(route('reporting.destroy', $report))
            ->assertRedirect(route('reporting.index'));
        $this->assertDatabaseMissing('reports', ['id' => $report->id]);
        $this->assertNull($notification->fresh()->report_id);

        // DELETE notification
        $this->delete(route('reporting.notifications.destroy', $notification))
            ->assertRedirect();
        $this->assertDatabaseMissing('report_notifications', ['id' => $notification->id]);
    }

    public function test_demo_reset_child_switcher_and_history_filters(): void
    {
        $this->post(route('reporting.demo-reset'))
            ->assertRedirect(route('reporting.index'));
        $this->post(route('reporting.demo-reset'))
            ->assertRedirect(route('reporting.index'));

        $this->assertSame(2, ReportChild::count());
        $this->assertSame(4, ReportScreening::count());
        $this->assertSame(2, Report::count());
        $this->assertSame(0, ReportNotification::where('is_read', false)->count());

        $aina = ReportChild::where('full_name', 'Aina Sofia binti Ahmad')->firstOrFail();

        $this->post(route('reporting.switch-child'), ['child_id' => $aina->id])
            ->assertRedirect(route('reporting.index'));

        $this->get(route('reporting.index'))
            ->assertOk()
            ->assertSee('Aina Sofia binti Ahmad')
            ->assertSee('High Risk');

        $this->get(route('reporting.history', ['risk' => 'High', 'q' => 'Referral']))
            ->assertOk()
            ->assertSee('December 2026 Clinical Referral Preparation Report');

        $this->get(route('reporting.history', ['risk' => 'Low']))
            ->assertOk()
            ->assertSee('No matching reports found');
    }
}

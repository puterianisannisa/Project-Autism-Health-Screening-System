<?php

namespace Tests\Feature;

use App\Models\Report;
use App\Models\ReportNotification;
use App\Services\ReportingDataAdapter;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class ReportingModuleTest extends TestCase
{
    use RefreshDatabase;

    public function test_reporting_index_loads_with_empty_state_and_disclaimer(): void
    {
        $response = $this->get(route('reporting.index'));

        $response->assertOk()
            ->assertSee('Reporting & Analytics')
            ->assertSee('No reports compiled yet for Adam Tan')
            ->assertSee('Preliminary Screening Support Only')
            ->assertSee('3. Reporting & Analytics');
    }

    public function test_reports_alias_redirects_to_reporting(): void
    {
        $this->get('/reports')->assertRedirect('/reporting');
    }

    public function test_create_report_requires_at_least_one_screening_or_routine_and_valid_notes(): void
    {
        $response = $this->from(route('reporting.create'))
            ->post(route('reporting.store'), [
                'title' => 'Empty Selection Report',
                'report_date' => '2026-12-15',
                'status' => 'Finalized',
                'child_situation_notes' => 'Child communicates well at home during daily meals.',
            ]);

        $response->assertRedirect(route('reporting.create'))
            ->assertSessionHasErrors('selection');

        $shortNotesResponse = $this->from(route('reporting.create'))
            ->post(route('reporting.store'), [
                'title' => 'Short Notes Report',
                'report_date' => '2026-12-15',
                'selected_screening_ids' => [101],
                'status' => 'Finalized',
                'child_situation_notes' => 'Short',
            ]);

        $shortNotesResponse->assertRedirect(route('reporting.create'))
            ->assertSessionHasErrors('child_situation_notes');
    }

    public function test_full_crud_lifecycle_and_automatic_parent_notification_on_update(): void
    {
        // CREATE (Low risk child #1: Adam Tan, screening 101 score 1/20 -> Low)
        $storeResponse = $this->post(route('reporting.store'), [
            'title' => 'December 2026 Progress Report',
            'report_date' => '2026-12-15',
            'selected_screening_ids' => [101],
            'selected_routine_ids' => [301, 302],
            'risk_level' => 'auto',
            'confidence_level' => 'High',
            'status' => 'Draft',
            'child_situation_notes' => 'Adam responds to his name and uses visual routine cards smoothly every morning.',
            'reviewer_notes' => null,
        ]);

        $report = Report::firstOrFail();
        $storeResponse->assertRedirect(route('reporting.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'child_id' => 1,
            'title' => 'December 2026 Progress Report',
            'risk_score' => 1,
            'risk_level' => 'Low',
            'next_step_action' => 'Rescreening & Continuous Observation',
            'status' => 'Draft',
        ]);
        $this->assertSame(0, ReportNotification::count());

        // READ formatted report view (UC08)
        $this->get(route('reporting.show', $report))
            ->assertOk()
            ->assertSee('December 2026 Progress Report')
            ->assertSee('Adam Tan')
            ->assertSee('Rescreening & Continuous Observation')
            ->assertSee('Mandatory Clinical Disclaimer');

        // UPDATE (Escalate Low -> High + add reviewer notes -> must auto-create parent notification)
        $updateResponse = $this->put(route('reporting.update', $report), [
            'title' => 'December 2026 Updated Referral Report',
            'report_date' => '2026-12-15',
            'selected_screening_ids' => [101],
            'selected_routine_ids' => [301, 302, 303],
            'risk_level' => 'High',
            'confidence_level' => 'High',
            'status' => 'Shared with Professional',
            'child_situation_notes' => 'Updated notes after noticing sensory overload during crowded outings.',
            'reviewer_notes' => 'Recommend KKM developmental pediatrician consultation.',
        ]);

        $updateResponse->assertRedirect(route('reporting.show', $report));

        $this->assertDatabaseHas('reports', [
            'id' => $report->id,
            'title' => 'December 2026 Updated Referral Report',
            'risk_level' => 'High',
            'next_step_action' => 'Professional Documentation & Urgent Clinical/NGO Referral',
            'status' => 'Shared with Professional',
        ]);

        $this->assertDatabaseHas('report_notifications', [
            'report_id' => $report->id,
            'child_id' => 1,
            'type' => 'pathway_escalated',
            'is_read' => false,
        ]);

        // Notification actions (Read, Toggle, Mark All Read, Delete)
        $notification = ReportNotification::firstOrFail();
        $this->get(route('reporting.notifications'))
            ->assertOk()
            ->assertSee('Pathway Escalated: December 2026 Updated Referral Report');

        $this->patch(route('reporting.notifications.toggle', $notification))
            ->assertRedirect();
        $this->assertTrue($notification->fresh()->is_read);

        $this->delete(route('reporting.notifications.destroy', $notification))
            ->assertRedirect();
        $this->assertDatabaseMissing('report_notifications', ['id' => $notification->id]);

        // DELETE report
        $this->delete(route('reporting.destroy', $report))
            ->assertRedirect(route('reporting.index'));
        $this->assertDatabaseMissing('reports', ['id' => $report->id]);
    }

    public function test_child_switcher_and_history_filtering_work_across_children(): void
    {
        $this->post(route('reporting.demo-reset'))
            ->assertRedirect(route('reporting.index'));

        $this->assertSame(2, Report::count());

        // Switch to Child 2 (Aina Sofia - High risk)
        $this->post(route('reporting.switch-child'), ['child_id' => 2])
            ->assertRedirect(route('reporting.index'));

        $this->get(route('reporting.index'))
            ->assertOk()
            ->assertSee('Aina Sofia binti Ahmad')
            ->assertSee('High Risk');

        // Filter history by High risk
        $this->get(route('reporting.history', ['risk' => 'High', 'q' => 'Referral']))
            ->assertOk()
            ->assertSee('December 2026 Clinical Referral Preparation Report');

        // Filter history by Low risk for Child 2 -> empty state
        $this->get(route('reporting.history', ['risk' => 'Low']))
            ->assertOk()
            ->assertSee('No matching reports found');
    }

    public function test_data_adapter_automatically_reads_live_screening_and_routine_tables_when_present(): void
    {
        Schema::create('screening_sessions', function (Blueprint $table) {
            $table->id('screening_id');
            $table->date('screening_date');
            $table->string('completion_status');
            $table->unsignedTinyInteger('total_score')->default(0);
            $table->string('risk_level')->nullable();
            $table->timestamps();
        });

        Schema::create('daily_routines', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('child_id')->nullable();
            $table->string('title');
            $table->string('category')->nullable();
            $table->time('scheduled_time');
            $table->boolean('is_completed')->default(false);
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('overdue_notified_at')->nullable();
            $table->text('notes')->nullable();
            $table->timestamps();
        });

        DB::table('screening_sessions')->insert([
            'screening_date' => '2026-12-15',
            'completion_status' => 'Completed',
            'total_score' => 5,
            'risk_level' => 'Moderate',
        ]);

        DB::table('daily_routines')->insert([
            'child_id' => 1,
            'title' => 'Live Speech Practice',
            'category' => 'Therapy',
            'scheduled_time' => '10:00:00',
            'is_completed' => true,
            'completed_at' => now(),
            'notes' => 'Live record from Daily Routine module',
        ]);

        $adapter = new ReportingDataAdapter;
        $screenings = $adapter->getScreeningsForChild(1);
        $routines = $adapter->getRoutineLogsForChild(1);

        $this->assertSame('live', $screenings[0]['source']);
        $this->assertSame(5, $screenings[0]['score']);
        $this->assertSame('Moderate', $screenings[0]['risk_level']);

        $this->assertSame('live', $routines[0]['source']);
        $this->assertSame('Live Speech Practice', $routines[0]['title']);
        $this->assertSame('Done', $routines[0]['status']);
    }
}

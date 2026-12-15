<?php

namespace Tests\Feature;

use App\Models\NavigatorCase;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NavigatorTest extends TestCase
{
    use RefreshDatabase;

    public function test_next_day_replies_and_scoped_reset(): void
    {
        Storage::fake('local');
        $send = ['action' => 'share', 'items' => ['Screening report'], 'consent' => 'on'];
        $this->post('/navigator/support/indah', $send);
        $this->post('/navigator/scenario', ['scenario' => 'high']);
        $this->post('/navigator/support/kempas', $send);
        $this->post('/navigator/support/pelangi', $send);
        $this->post('/navigator/support/pelangi', ['action' => 'revoke']);
        $this->post('/navigator/support/larkin', $send + ['sample' => UploadedFile::fake()->create('demo.mp4', 10, 'video/mp4')]);
        $this->get('/navigator/history')->assertSee('2 clinic replies')->assertSee('Next day');
        $this->post('/navigator/advance', ['scenario' => 'high', 'day' => 0])->assertRedirect('/navigator/feedback');
        $this->get('/navigator/feedback')->assertSee('New clinic feedback')->assertSee('Klinik Kesihatan Larkin')->assertSee('Klinik Kesihatan Kempas')->assertDontSee('Southern Child')->assertSee('Prompt evaluation recommended');
        $this->get('/navigator/alerts')->assertSee('New demo feedback from Klinik Kesihatan Larkin');
        $this->post('/navigator/advance', ['scenario' => 'high', 'day' => 0])->assertStatus(409);
        $id = NavigatorCase::where('scenario', 'high')->first()->id;
        $this->post('/navigator/reset', ['case_id' => $id])->assertStatus(409);
        $this->post('/navigator/reset', ['case_id' => $id, 'confirm' => 1])->assertRedirect();
        $this->assertEmpty(Storage::disk('local')->allFiles());
        $this->get('/navigator/history')->assertSee('No submissions yet');
        $this->get('/navigator/alerts')->assertDontSee('New demo feedback');
        $this->post('/navigator/scenario', ['scenario' => 'active']);
        $this->post('/navigator/advance', ['scenario' => 'active', 'day' => 5])->assertRedirect('/navigator/feedback');
        $this->get('/navigator/feedback')->assertSee('Klinik Kesihatan Bukit Indah');
        $this->post('/navigator/advance', ['scenario' => 'active', 'day' => 6])->assertSessionMissing('received');
    }

    public function test_parent_receives_itemised_receipts_and_sample_feedback(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->createWithContent('picture.png', base64_decode('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+jRZkAAAAASUVORK5CYII='));
        $this->post('/navigator/support/larkin', ['action' => 'share', 'items' => ['Screening report'], 'sample' => $file, 'consent' => 'on'])->assertRedirect('/navigator/history');
        $this->get('/navigator/history')->assertOk()->assertSee('Sent successfully')->assertSee('picture.png')->assertSee('M-CHAT-R 1/20')->assertDontSee('Demo inbox');
        $id = NavigatorCase::first()->requests['larkin']['id'];
        $this->get('/navigator/inbox')->assertNotFound();
        $this->post('/navigator/inbox/larkin/reply')->assertNotFound();
        $this->get('/navigator/feedback')->assertOk()->assertSee('Dr Aina Rahman')->assertSee('View clinic details')->assertSee('Appointment recommended')->assertSee('No extra appointment suggested');
        $this->post('/navigator/support/larkin', ['action' => 'share', 'items' => ['Observation summary'], 'consent' => 'on'])->assertSessionHasNoErrors();
        $this->get('/navigator/history')->assertSee('picture.png')->assertSee('View shared observations')->assertSee('Sent successfully');
        $this->get('/navigator/sample/'.$id.'?preview='.$id)->assertOk()->assertHeader('content-type', 'image/png');
        $this->post('/navigator/support/larkin', ['action' => 'revoke', 'receipt' => $id]);
        $this->get('/navigator/history')->assertSee('Revoked')->assertSee('View shared observations')->assertDontSee('Sent successfully');
        $this->get('/navigator/sample/'.$id)->assertNotFound();
    }

    public function test_demo_advance_and_summary(): void
    {
        $this->post('/navigator/scenario', ['scenario' => 'new']);
        $this->post('/navigator/start');
        $this->post('/navigator/entry/1', ['answers' => [['value' => 'No', 'confidence' => 'Low'], ['value' => 'No opportunity']]])->assertSessionHasNoErrors();
        $this->post('/navigator/advance', ['day' => 1, 'scenario' => 'new'])->assertRedirect();
        $this->post('/navigator/advance', ['day' => 1, 'scenario' => 'new'])->assertStatus(409);
        $this->get('/navigator/check-in')->assertSee('Day 2 of 14')->assertSee('Revisit');
        $this->get('/navigator/alerts')->assertSee('An uncertain observation')->assertSee('Your daily check-in');
        $this->get('/navigator/journal')->assertSee('Social interaction')->assertSee('0 yes · 1 no · 0 no opportunity')->assertSee('2 questions remain');
        $this->get('/navigator/journal?download=1')->assertDownload('observation-summary.html');
        for ($i = 2; $i <= 14; $i++) {
            $this->post('/navigator/advance', ['day' => $i, 'scenario' => 'new'])->assertRedirect();
        }
        $this->get('/navigator/alerts')->assertSee('Your 14-day summary is ready');
        $this->get('/navigator/journal')->assertSee('Final summary')->assertDontSee('Next day');
        $this->post('/navigator/advance', ['day' => 15, 'scenario' => 'new'])->assertStatus(409);
        $this->post('/navigator/scenario', ['scenario' => 'complete']);
        $this->get('/navigator/journal')->assertSee('Worth discussing')->assertSee('14/14');
    }

    public function test_demo_attachment_is_private_and_revocable(): void
    {
        Storage::fake('local');
        $file = UploadedFile::fake()->create('demo.mp4', 20, 'video/mp4');
        $this->post('/navigator/support/larkin', ['action' => 'share', 'items' => ['Screening report'], 'sample' => $file, 'consent' => 'on'])->assertSessionHasNoErrors();
        $this->get('/navigator/sample/larkin')->assertDownload();
        $this->get('/navigator/sample/kempas')->assertNotFound();
        $this->post('/navigator/support/larkin', ['action' => 'revoke']);
        $this->get('/navigator/sample/larkin')->assertNotFound();
        $this->assertEmpty(Storage::disk('local')->allFiles());
    }

    public function test_first_visit_shows_reminder_and_revisit(): void
    {
        $this->get('/navigator')->assertOk()->assertSee('20:00')->assertSee('Revisit an observation');
        $this->get('/navigator/alerts')->assertSee('Yesterday was missed');
    }

    public function test_every_scenario_loads(): void
    {
        foreach (config('navigator.scenarios') as $key => $scenario) {
            $this->post('/navigator/scenario', ['scenario' => $key])->assertRedirect();
            $this->get('/navigator')->assertOk()->assertSee($scenario[1].' likelihood');
            $this->get('/navigator/journal')->assertOk();
        }
        foreach (['support', 'alerts', 'dashboard', 'report'] as $page) {
            $this->get('/navigator/'.$page)->assertOk();
        }
    }

    public function test_repeats_and_crud(): void
    {
        $this->post('/navigator/scenario', ['scenario' => 'new']);
        $this->post('/navigator/start')->assertRedirect();
        $this->post('/navigator/entry/1', [])->assertSessionHasErrors();
        $sample = ['answers' => [['value' => 'No', 'confidence' => 'Low'], ['value' => 'No opportunity']], 'concern' => 1];
        $this->post('/navigator/entry/1', $sample)->assertSessionHasNoErrors();
        $this->get('/navigator')->assertSee('Find professional help');
        $this->travel(1)->days();
        $this->get('/navigator/check-in')->assertSee('Revisit');
        $this->post('/navigator/entry/1', $sample + ['note' => 'Updated'])->assertSessionHasNoErrors();
        $this->get('/navigator/journal')->assertSee('Updated');
        $this->delete('/navigator/entry/1')->assertRedirect();
        $this->assertDatabaseCount('navigator_entries', 0);
        $this->get('/navigator/alerts')->assertSee('Yesterday was missed');
    }

    public function test_support_and_preferences(): void
    {
        $this->post('/navigator/support/larkin', ['action' => 'save', 'note' => 'Ask about visits'])->assertSessionHasNoErrors();
        $this->get('/navigator/support?saved=1')->assertSee('Ask about visits')->assertDontSee('Klinik Kesihatan Kempas');
        $this->post('/navigator/support/larkin', ['action' => 'share'])->assertSessionHasErrors('consent');
        $this->post('/navigator/support/larkin', ['action' => 'share', 'items' => ['Screening report'], 'consent' => 'on'])->assertSessionHasNoErrors();
        $this->get('/navigator/history')->assertSee('Revoke consent');
        $this->post('/navigator/support/larkin', ['action' => 'revoke']);
        $this->post('/navigator/support/larkin', ['action' => 'remove']);
        $this->get('/navigator/support?saved=1')->assertSee('No matching clinics');
        $this->post('/navigator/alerts', ['time' => '18:30', 'enabled' => 1]);
        $this->get('/navigator')->assertSee('18:30');
    }
}

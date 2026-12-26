<?php

namespace Tests\Feature;

use App\Models\Child;
use App\Models\NavigatorCase;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class NavigatorTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $user = User::factory()->create(['role' => 'parent', 'contact_no' => '123', 'relationship' => 'Mother']);
        Child::create(['user_id' => $user->id, 'child_name' => 'Lily', 'gender' => 'female', 'birth_date' => '2024-08-10']);
        $this->actingAs($user)->withSession(['child_id' => 1]);
        $this->post('/screening', ['action' => 'submit', 'answers' => array_replace(array_fill(1, 20, '1'), [2 => '0', 5 => '0', 12 => '0'])]);
    }

    public function test_real_dates_repeats_and_observations(): void
    {
        $this->post('/navigator/start')->assertRedirect();
        $case = NavigatorCase::firstOrFail();
        foreach ($case->questions(1) as $id) {
            $answers[$id] = ['value' => 'Yes', 'confidence' => 'Low'];
        }
        $this->post('/navigator/entry/1', ['answers' => $answers, 'note' => 'Example note'])->assertSessionHasNoErrors();
        $this->get('/navigator/journal')->assertOk()->assertSee('Example note');
        $this->get('/navigator/journal?download=1')->assertOk()->assertSee('Lily');
        $this->get('/reporting')->assertOk()->assertSee('1/14');
        $this->travel(1)->days();
        $this->get('/navigator/check-in')->assertOk()->assertSee('Revisit');
        $this->get('/notifications')->assertOk()->assertSee('uncertain');
        $this->delete('/navigator/entry/1')->assertRedirect();
        $this->assertDatabaseCount('navigator_entries', 0);
    }

    public function test_journal_guidance_reflects_each_category_and_confidence(): void
    {
        $this->post('/navigator/start')->assertRedirect();
        $case = NavigatorCase::firstOrFail();
        $case->entries()->create(['concern' => false, 'day' => 1, 'answers' => [
            0 => ['value' => 'Yes', 'confidence' => 'High'],
            1 => ['value' => 'No', 'confidence' => 'Low'],
        ]]);
        $case->entries()->create(['concern' => false, 'day' => 2, 'answers' => [
            2 => ['value' => 'No opportunity', 'confidence' => null],
            4 => ['value' => 'Yes', 'confidence' => 'Medium'],
        ]]);
        $this->get('/navigator/journal')->assertOk()
            ->assertSee('Follow what your child points to')
            ->assertSee('with low confidence')
            ->assertSee('Play alongside your child')
            ->assertSee('There was no chance')
            ->assertSee('At snack time')
            ->assertSee('with medium confidence')
            ->assertSee('Repeat the shared action');
        $case->entries()->create(['concern' => false, 'day' => 3, 'answers' => [1 => ['value' => 'No', 'confidence' => 'High']]]);
        $this->get('/navigator/journal')->assertDontSee('2 separate days');
        $case->entries()->create(['concern' => false, 'day' => 4, 'answers' => [1 => ['value' => 'No', 'confidence' => 'Medium']]]);
        $this->get('/navigator/journal?download=1')->assertOk()->assertSee('2 separate days');
        $case->entries()->create(['concern' => false, 'day' => 5, 'answers' => [1 => ['value' => 'Yes', 'confidence' => 'High']]]);
        $this->get('/navigator/journal')->assertOk()->assertSee('Compare the setting')->assertSee('Join the activity')->assertDontSee('2 separate days');
    }

    public function test_feedback_and_private_sharing(): void
    {
        Storage::fake('local');
        foreach (['overview', 'support', 'feedback', 'alerts', 'history', 'journal'] as $page) {
            $this->get('/navigator/'.$page)->assertOk()->assertSee('Lily')->assertDontSee('Adam Tan');
        }
        $send = ['action' => 'share', 'items' => ['Screening report']];
        $this->post('/navigator/support/indah', $send)->assertSessionHasErrors('consent');
        $this->post('/navigator/support/indah', $send + ['consent' => 'on', 'sample' => UploadedFile::fake()->create('a.png', 10, 'image/png')])->assertSessionHasNoErrors();
        $this->get('/navigator/history')->assertOk()->assertSee('a.png');
        $this->get('/navigator/feedback')->assertSee('No replies yet');
        $this->travel(1)->days();
        $this->get('/notifications')->assertOk()->assertSee('feedback');
        $this->get('/navigator/feedback')->assertOk()->assertSee('Sample clinic reply');
        $this->get('/reporting/1')->assertOk()->assertSee('Simulated feedback');
        $this->get('/navigator/sample/indah')->assertOk();
        $this->post('/navigator/support/indah', ['action' => 'revoke'])->assertRedirect();
        $this->get('/navigator/sample/indah')->assertNotFound();
    }

    public function test_rescreening_preserves_journal(): void
    {
        $this->post('/navigator/start');
        $this->post('/screening', ['action' => 'submit', 'answers' => array_fill(1, 20, '0')]);
        $this->get('/navigator')->assertSee('High likelihood')->assertSee('hero high')->assertSee('Find professional help')->assertDontSee('Example · Screening');
        $this->post('/navigator/start')->assertStatus(409);
        $this->get('/navigator?screen=1')->assertSee('Day 1 of 14')->assertSee('hero journey');
        $this->get('/navigator/check-in?screen=1')->assertOk()->assertSee('Day 1 of 14');
        $this->get('/reporting/1')->assertOk()->assertSee('Low likelihood');
        $this->assertDatabaseCount('navigator_cases', 2);
    }
}

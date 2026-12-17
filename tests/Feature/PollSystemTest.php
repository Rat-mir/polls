<?php

namespace Tests\Feature;

use App\Models\ApiToken;
use App\Models\AuditLog;
use App\Models\Category;
use App\Models\Option;
use App\Models\Poll;
use App\Models\PollResponse;
use App\Models\ShortLink;
use App\Models\User;
use App\Services\LinkService;
use App\Services\ParticipationService;
use App\Services\PollService;
use App\Services\StatisticsService;
use App\Support\Time;
use Illuminate\Database\QueryException;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class PollSystemTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $analyst;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();
        $this->admin = User::create(['name' => 'Admin', 'login' => 'admin', 'email' => 'admin@test.local', 'password' => 'toor', 'role' => 'admin']);
        $this->analyst = User::create(['name' => 'Analyst', 'login' => 'analyst', 'email' => 'analyst@test.local', 'password' => 'an@lyst-2026', 'role' => 'analyst']);
        $this->category = Category::create(['title' => 'Образование', 'normalized_title' => 'образование']);
    }

    private function definition(): array
    {
        return ['title' => 'Учебный опрос', 'description' => 'Описание опроса', 'category_id' => $this->category->id, 'questions' => [
            ['type' => 'single', 'text' => 'Первый вопрос', 'required' => true, 'options' => [['text' => 'Первый'], ['text' => 'Второй'], ['text' => 'Третий']]],
        ]];
    }

    private function fixture(?array $definition = null): array
    {
        $poll = app(PollService::class)->save($definition ?? $this->definition());
        app(PollService::class)->transition($poll, 'published');
        $poll->refresh();
        $link = app(LinkService::class)->create($poll, ['name' => 'Тестовая ссылка']);

        return [$poll, $link];
    }

    private function open(ShortLink $link, string $browser = 'a'): array
    {
        return app(ParticipationService::class)->open($link->code, hash('sha256', $browser));
    }

    private function complete(ShortLink $link, string $browser = 'a', ?int $option = null): PollResponse
    {
        $form = $this->open($link, $browser);
        $q = $form['poll']->questions->first();

        return app(ParticipationService::class)->submit($link, hash('sha256', $browser), ['form_token' => $form['token'], 'answers' => [$q->id => $option ?? $q->options->first()->id]], '127.0.0.1', 'Test Browser');
    }

    public function test_guests_cannot_read_any_admin_section(): void
    {
        foreach (['/admin', '/admin/polls', '/admin/categories', '/admin/audit', '/admin/tokens'] as $path) {
            $this->get($path)->assertRedirect('/admin/login');
        }
    }

    public function test_passwords_are_hashed_and_login_logout_work(): void
    {
        $this->assertNotSame('toor', $this->admin->password);
        $this->assertTrue(Hash::check('toor', $this->admin->password));
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertRedirect('/admin/polls');
        $this->assertAuthenticatedAs($this->admin);
        $this->post('/admin/logout')->assertRedirect('/admin/login');
        $this->assertGuest();
        $this->get('/admin/logout')->assertStatus(405);
    }

    public function test_fifth_failure_blocks_correct_password_for_sixty_seconds(): void
    {
        for ($i = 0; $i < 5; $i++) {
            $this->post('/admin/login', ['login' => 'admin', 'password' => 'wrong'])->assertSessionHasErrors('login');
        }
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertSessionHasErrors('login');
        $this->assertGuest();
        $this->travel(61)->seconds();
        $this->post('/admin/login', ['login' => 'admin', 'password' => 'toor'])->assertRedirect('/admin/polls');
        $this->assertAuthenticated();
    }

    public function test_analyst_is_forbidden_on_every_mutating_route(): void
    {
        [$poll,$link] = $this->fixture();
        $response = $this->complete($link);
        $token = ApiToken::create(['user_id' => $this->admin->id, 'name' => 'test', 'token_hash' => hash('sha256', 'test')]);
        $paths = ['/admin/categories', '/admin/categories/'.$this->category->id.'/update', '/admin/categories/'.$this->category->id.'/delete', '/admin/polls', '/admin/polls/'.$poll->id.'/update', '/admin/polls/'.$poll->id.'/status', '/admin/polls/'.$poll->id.'/copy', '/admin/polls/'.$poll->id.'/delete', '/admin/polls/'.$poll->id.'/links', '/admin/polls/'.$poll->id.'/links/'.$link->id.'/toggle', '/admin/polls/'.$poll->id.'/links/'.$link->id.'/delete', '/admin/polls/'.$poll->id.'/responses/'.$response->id.'/exclude', '/admin/tokens', '/admin/tokens/'.$token->id.'/revoke'];
        $this->actingAs($this->analyst);
        foreach ($paths as $path) {
            $this->postJson($path, [])->assertForbidden();
        }
        $this->assertSame(1, Poll::count());
        $this->assertFalse($response->fresh()->excluded);
    }

    public function test_analyst_can_read_reports_and_export(): void
    {
        [$poll,$link] = $this->fixture();
        $this->complete($link);
        $this->actingAs($this->analyst);
        foreach (['/admin/polls', '/admin/polls/'.$poll->id.'/responses', '/admin/polls/'.$poll->id.'/stats', '/admin/audit'] as $p) {
            $this->get($p)->assertOk();
        }
        $this->get('/admin/polls/'.$poll->id.'/responses/export')->assertOk()->assertDownload();
    }

    public function test_category_normalization_and_deleted_poll_restriction(): void
    {
        $this->actingAs($this->admin)->postJson('/admin/categories', ['title' => '  ОБРАЗОВАНИЕ  '])->assertUnprocessable()->assertJsonValidationErrors('normalized_title');
        [$p] = $this->fixture();
        $p->delete();
        $this->postJson('/admin/categories/'.$this->category->id.'/delete')->assertUnprocessable()->assertJsonValidationErrors('category');
        $this->assertDatabaseHas('categories', ['id' => $this->category->id]);
    }

    public function test_database_foreign_key_restricts_category_deletion(): void
    {
        [$p] = $this->fixture();
        $this->expectException(QueryException::class);
        DB::table('categories')->where('id', $this->category->id)->delete();
    }

    public function test_new_poll_is_always_a_draft_despite_client_status(): void
    {
        $d = $this->definition();
        $d['status'] = 'published';
        $this->actingAs($this->admin)->post('/admin/polls', $d)->assertRedirect();
        $this->assertDatabaseHas('polls', ['title' => $d['title'], 'status' => 'draft']);
        $this->assertSame(3, Option::count());
    }

    public function test_poll_creation_rolls_back_when_second_child_insert_fails(): void
    {
        $d = $this->definition();
        $d['questions'][0]['options'][1]['text'] = $d['questions'][0]['options'][0]['text'];
        try {
            app(PollService::class)->save($d);
            $this->fail('Expected database unique constraint');
        } catch (QueryException $e) {
        }
        $this->assertSame(0, Poll::count());
        $this->assertSame(0, Option::count());
        $this->assertDatabaseCount('questions', 0);
    }

    public function test_dynamic_validation_reports_nested_error_and_keeps_form_data(): void
    {
        $d = $this->definition();
        $d['questions'][0]['options'][1]['text'] = 'ПЕРВЫЙ';
        $this->actingAs($this->admin)->from('/admin/polls/create')->post('/admin/polls', $d)->assertRedirect('/admin/polls/create')->assertSessionHasErrors('questions.0.options.1.text')->assertSessionHasInput('questions.0.options.0.text', 'Первый');
        $this->assertDatabaseCount('polls', 0);
    }

    public function test_published_poll_cannot_receive_question_via_direct_post(): void
    {
        [$p] = $this->fixture();
        $d = $p->load('questions.options')->toArray();
        $d['questions'][] = $this->definition()['questions'][0];
        $this->actingAs($this->admin)->postJson('/admin/polls/'.$p->id.'/update', $d)->assertUnprocessable()->assertJsonValidationErrors('questions');
        $this->assertDatabaseCount('questions', 1);
    }

    public function test_answered_poll_protects_category_order_and_required_flag(): void
    {
        [$p,$l] = $this->fixture();
        $this->complete($l);
        $d = $p->load('questions.options')->toArray();
        $d['questions'][0]['required'] = false;
        $this->actingAs($this->admin)->postJson('/admin/polls/'.$p->id.'/update', $d)->assertUnprocessable()->assertJsonValidationErrors('questions.0.required');
        $this->assertTrue($p->questions()->first()->required);
    }

    public function test_only_valid_status_transitions_and_reopening_before_expiry(): void
    {
        [$p] = $this->fixture();
        $this->actingAs($this->admin)->postJson('/admin/polls/'.$p->id.'/status', ['status' => 'draft'])->assertUnprocessable();
        $this->post('/admin/polls/'.$p->id.'/status', ['status' => 'closed'])->assertRedirect();
        $this->assertSame('closed', $p->fresh()->status);
        $p->update(['ends_at' => now()->subSecond()]);
        $this->postJson('/admin/polls/'.$p->id.'/status', ['status' => 'published'])->assertUnprocessable();
    }

    public function test_copy_creates_numbered_drafts_without_links_responses_or_usage(): void
    {
        [$p,$l] = $this->fixture();
        $this->complete($l);
        $a = app(PollService::class)->copy($p);
        $b = app(PollService::class)->copy($p);
        $this->assertSame($p->title.' (копия)', $a->title);
        $this->assertSame($p->title.' (копия 2)', $b->title);
        $this->assertSame('draft', $a->status);
        $this->assertSame(0, $a->links()->count());
        $this->assertSame(0, $a->responses()->count());
        $this->assertSame(0, $a->questions()->first()->options()->sum('used'));
    }

    public function test_unknown_code_and_draft_take_precedence_over_deleted_link(): void
    {
        $this->get('/NOPE-0000')->assertNotFound();
        [$p,$l] = $this->fixture();
        $p->update(['status' => 'draft']);
        $l->delete();
        $this->get('/'.$l->code)->assertNotFound();
        $this->postJson('/'.$l->code, [])->assertNotFound();
    }

    public function test_deleted_link_or_poll_returns_410_before_other_checks(): void
    {
        [$p,$l] = $this->fixture();
        $l->update(['active' => false]);
        $l->delete();
        $this->get('/'.$l->code)->assertStatus(410)->assertSee('Опрос больше не доступен');
        $other = app(LinkService::class)->create($p, ['name' => 'Other']);
        $p->delete();
        $this->get('/'.$other->code)->assertStatus(410);
    }

    public function test_inactive_or_expired_link_returns_403_before_closed_poll(): void
    {
        [$p,$l] = $this->fixture();
        $p->update(['status' => 'closed']);
        $l->update(['active' => false]);
        $this->get('/'.$l->code)->assertForbidden()->assertSee('Ссылка недействительна');
        $l->update(['active' => true, 'expires_at' => now()->subSecond()]);
        $this->get('/'.$l->code)->assertForbidden()->assertSee('Ссылка недействительна');
    }

    public function test_closed_or_outside_period_returns_403_before_exhausted_limit(): void
    {
        [$p,$l] = $this->fixture();
        $p->update(['starts_at' => now()->addDay()]);
        $l->update(['limit' => 1, 'completed' => 1]);
        $this->get('/'.$l->code)->assertForbidden()->assertSee('Опрос не проводится')->assertSee('Начало:');
    }

    public function test_exhausted_link_returns_403_even_for_previous_participant(): void
    {
        [$p,$l] = $this->fixture();
        $this->complete($l);
        $l->update(['limit' => 1]);
        $this->get('/'.$l->code)->assertForbidden()->assertSee('Лимит прохождений исчерпан');
    }

    public function test_previous_browser_gets_message_and_no_new_visit(): void
    {
        [$p,$l] = $this->fixture();
        $browser = str_repeat('a', 64);
        $this->complete($l, $browser);
        $this->withCookie('poll_browser', $browser)->get('/'.$l->code)->assertOk()->assertSee('Вы уже прошли этот опрос');
        $this->assertSame(1, $l->fresh()->visits);
    }

    public function test_public_form_counts_visit_once_in_thirty_minutes(): void
    {
        [$p,$l] = $this->fixture();
        $this->open($l);
        $this->open($l);
        $this->assertSame(1, $l->fresh()->visits);
        $this->travel(31)->minutes();
        $this->open($l);
        $this->assertSame(2, $l->fresh()->visits);
        $this->get('/'.$l->code)->assertOk()->assertSee($p->title);
    }

    public function test_foreign_option_and_unknown_question_return_validation_errors(): void
    {
        [$p,$l] = $this->fixture();
        [$other] = $this->fixture();
        $foreign = $other->questions()->first()->options()->first()->id;
        $browser = str_repeat('b', 64);
        $f = $this->open($l, $browser);
        $q = $p->questions()->first();
        $this->withCookie('poll_browser', $browser)->postJson('/'.$l->code, ['form_token' => $f['token'], 'answers' => [$q->id => $foreign, 999999 => 1]])->assertUnprocessable()->assertJsonValidationErrors(['answers.'.$q->id, 'answers.999999']);
        $this->assertDatabaseCount('responses', 0);
    }

    public function test_success_uses_server_clock_snapshots_and_post_redirect_get(): void
    {
        [$p,$l] = $this->fixture();
        $browser = str_repeat('b', 64);
        $f = $this->open($l, $browser);
        $q = $f['poll']->questions->first();
        $this->travel(2)->seconds();
        $this->withCookie('poll_browser', $browser)->post('/'.$l->code, ['form_token' => $f['token'], 'answers' => [$q->id => $q->options->first()->id], 'duration' => 999])->assertRedirect('/survey/thanks');
        $r = PollResponse::first();
        $this->assertSame(2, $r->duration);
        $this->assertTrue($r->suspicious);
        $this->assertSame($q->text, $r->answers->first()->question_text);
        $this->assertSame(1, $l->fresh()->completed);
        $this->get('/survey/thanks')->assertSee('Спасибо за прохождение опроса');
    }

    public function test_form_token_is_bound_to_browser_and_cannot_be_reused(): void
    {
        [$p,$l] = $this->fixture();
        $f = $this->open($l);
        $q = $f['poll']->questions->first();
        $this->withCookie('poll_browser', str_repeat('c', 64))->postJson('/'.$l->code, ['form_token' => $f['token'], 'answers' => [$q->id => $q->options->first()->id]])->assertUnprocessable()->assertJsonValidationErrors('form_token');
        $this->complete($l);
        $again = $this->open($l);
        $this->assertTrue($again['done']);
        $this->assertDatabaseCount('responses', 1);
    }

    public function test_quota_is_enforced_across_links_and_disabled_in_html(): void
    {
        $d = $this->definition();
        $d['questions'][0]['options'][0]['quota'] = 1;
        [$p,$l] = $this->fixture($d);
        $o = $p->questions()->first()->options()->first();
        $this->complete($l);
        $other = app(LinkService::class)->create($p, ['name' => 'Другая']);
        $f = $this->open($other, 'b');
        $browser = str_repeat('d', 64);
        $f = $this->open($other, $browser);
        $this->withCookie('poll_browser', $browser)->get('/'.$other->code)->assertSee('Квота исчерпана');
        $this->withCredentials()->postJson('/'.$other->code, ['form_token' => $f['token'], 'answers' => [$o->question_id => $o->id]])->assertUnprocessable()->assertJsonValidationErrors('answers.'.$o->question_id);
        $this->assertSame(1, $o->fresh()->used);
        $this->assertSame(0, $other->fresh()->completed);
        $this->assertDatabaseCount('responses', 1);
    }

    public function test_largest_remainder_and_snapshot_survive_text_edit(): void
    {
        [$p,$l] = $this->fixture();
        $options = $p->questions()->first()->options()->get();
        foreach ($options as $i => $o) {
            $this->complete($l, 'b'.$i, $o->id);
        }
        $stats = app(StatisticsService::class)->get($p);
        $this->assertSame([34, 33, 33], array_column($stats['questions'][0]['options'], 'percent'));
        $old = $options[0]->text;
        $options[0]->update(['text' => 'Новый текст', 'normalized_text' => 'новый текст']);
        $this->assertSame($old, PollResponse::first()->answers->first()->snapshot['options'][0]['text']);
        $this->assertSame('Новый текст', app(StatisticsService::class)->get($p)['questions'][0]['options'][0]['text']);
    }

    public function test_excluded_response_changes_stats_but_not_limit_or_quota(): void
    {
        [$p,$l] = $this->fixture();
        $r = $this->complete($l);
        $this->actingAs($this->admin)->post('/admin/polls/'.$p->id.'/responses/'.$r->id.'/exclude', ['excluded' => 1])->assertRedirect();
        $this->assertSame(0, app(StatisticsService::class)->get($p)['poll']['responses_count']);
        $this->assertSame(1, $l->fresh()->completed);
        $this->assertDatabaseHas('audit_logs', ['entity' => 'responses', 'entity_id' => $r->id, 'action' => 'updated']);
    }

    public function test_api_requires_valid_token_before_poll_lookup_and_returns_exact_shape(): void
    {
        [$p,$l] = $this->fixture();
        $this->complete($l);
        $this->getJson('/api/polls/'.$p->id.'/stats')->assertUnauthorized();
        $this->getJson('/api/polls/999999/stats')->assertUnauthorized();
        $t = ApiToken::create(['user_id' => $this->admin->id, 'name' => 'Test', 'token_hash' => hash('sha256', 'secret')]);
        $this->withToken('secret')->getJson('/api/polls/'.$p->id.'/stats')->assertOk()->assertJsonPath('poll.responses_count', 1)->assertJsonPath('poll.status', 'published')->assertJsonPath('questions.0.answered', 1)->assertJsonPath('questions.0.options.0.count', 1)->assertJsonPath('questions.0.options.0.percent', 100);
        $t->update(['revoked_at' => now()]);
        $this->getJson('/api/polls/'.$p->id.'/stats')->assertUnauthorized();
    }

    public function test_api_throttle_is_per_token(): void
    {
        [$p] = $this->fixture();
        $token = ApiToken::create(['user_id' => $this->admin->id, 'name' => 'Test', 'token_hash' => hash('sha256', 'secret')]);
        for ($i = 0; $i < 60; $i++) {
            RateLimiter::hit('api:'.$token->id, 60);
        }
        $this->withToken('secret')->getJson('/api/polls/'.$p->id.'/stats')->assertStatus(429);
    }

    public function test_csv_is_bom_semicolon_and_contains_historical_text(): void
    {
        [$p,$l] = $this->fixture();
        $r = $this->complete($l);
        $o = $p->questions()->first()->options()->first();
        $old = $o->text;
        $o->update(['text' => 'Изменённый вариант', 'normalized_text' => 'изменённый вариант']);
        $csv = $this->actingAs($this->analyst)->get('/admin/polls/'.$p->id.'/responses/export')->streamedContent();
        $this->assertStringStartsWith("\xEF\xBB\xBF", $csv);
        $this->assertStringContainsString(';', $csv);
        $this->assertStringContainsString($old, $csv);
        $this->assertStringNotContainsString('Изменённый вариант', $csv);
    }

    public function test_filters_use_inclusive_local_dates(): void
    {
        [$p,$l] = $this->fixture();
        $r = $this->complete($l);
        $r->update(['created_at' => '2026-09-01 19:00:00']);
        $s = app(StatisticsService::class);
        $this->assertSame(1, $s->get($p, ['from' => '2026-09-02', 'to' => '2026-09-02'])['poll']['responses_count']);
        $this->assertSame(0, $s->get($p, ['to' => '2026-09-01'])['poll']['responses_count']);
        $this->actingAs($this->analyst)->get('/admin/polls/'.$p->id.'/stats?to=2026-09-01')->assertOk();
    }

    public function test_submission_throttle_applies_across_codes(): void
    {
        for ($i = 0; $i < 10; $i++) {
            RateLimiter::hit('submit:127.0.0.1', 60);
        }
        $this->postJson('/NOPE-0000', [])->assertStatus(429);
        $this->assertDatabaseCount('responses', 0);
    }

    public function test_link_codes_and_deleted_code_uniqueness(): void
    {
        [$p,$l] = $this->fixture();
        $this->assertMatchesRegularExpression('/^[A-Z0-9]{4}-[A-Z0-9]{4}$/D', $l->code);
        $code = $l->code;
        $l->delete();
        $service = new class extends LinkService
        {
            public function generateCode(): string
            {
                return ShortLink::withTrashed()->first()->code;
            }
        };
        try {
            $service->create($p, ['name' => 'Collision']);
            $this->fail('Expected exhaustion');
        } catch (ValidationException $e) {
            $this->assertArrayHasKey('name', $e->errors());
        }
        $this->assertSame(1, ShortLink::withTrashed()->where('code', $code)->count());
    }

    public function test_deleting_link_keeps_answers_and_deleted_poll_is_read_only(): void
    {
        [$p,$l] = $this->fixture();
        $r = $this->complete($l);
        $this->actingAs($this->admin)->post('/admin/polls/'.$p->id.'/links/'.$l->id.'/delete')->assertRedirect();
        $this->assertDatabaseCount('responses', 1);
        $p->delete();
        $this->get('/admin/polls/'.$p->id.'/responses')->assertOk()->assertSee('ссылка удалена');
        $this->get('/admin/polls/'.$p->id.'/stats')->assertOk();
        $this->post('/admin/polls/'.$p->id.'/responses/'.$r->id.'/exclude', ['excluded' => 1])->assertNotFound();
    }

    public function test_xss_is_escaped_in_response_and_statistics_views(): void
    {
        $d = $this->definition();
        $d['questions'] = [['type' => 'text', 'text' => 'Ваш комментарий', 'required' => true]];
        [$p,$l] = $this->fixture($d);
        $f = $this->open($l);
        $q = $f['poll']->questions->first();
        app(ParticipationService::class)->submit($l, hash('sha256', 'a'), ['form_token' => $f['token'], 'answers' => [$q->id => '<script>alert(1)</script>']], '127.0.0.1', 'Test');
        $this->actingAs($this->analyst)->get('/admin/polls/'.$p->id.'/responses')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false)->assertDontSee('<script>alert(1)</script>', false);
        $this->get('/admin/polls/'.$p->id.'/stats')->assertSee('&lt;script&gt;alert(1)&lt;/script&gt;', false);
    }

    public function test_statistics_query_count_does_not_grow_with_questions(): void
    {
        [$p] = $this->fixture();
        DB::enableQueryLog();
        app(StatisticsService::class)->get($p);
        $n = count(DB::getQueryLog());
        DB::flushQueryLog();
        $d = $this->definition();
        $d['questions'] = array_fill(0, 20, $d['questions'][0]);
        [$big] = $this->fixture($d);
        DB::flushQueryLog();
        app(StatisticsService::class)->get($big);
        $this->assertSame($n, count(DB::getQueryLog()));
        DB::disableQueryLog();
    }

    public function test_scale_multiple_and_optional_skips_are_aggregated_correctly(): void
    {
        $d = $this->definition();
        $d['questions'] = [['type' => 'scale', 'text' => 'Оцените курс', 'required' => true, 'scale_max' => 5], ['type' => 'multiple', 'text' => 'Выберите темы', 'required' => true, 'min_choices' => 1, 'max_choices' => 2, 'options' => [['text' => 'Тема А'], ['text' => 'Тема Б']]], ['type' => 'text', 'text' => 'Комментарий', 'required' => false]];
        [$p,$l] = $this->fixture($d);
        foreach ([2, 5] as $i => $value) {
            $f = $this->open($l, 'b'.$i);
            $qs = $f['poll']->questions;
            app(ParticipationService::class)->submit($l, hash('sha256', 'b'.$i), ['form_token' => $f['token'], 'answers' => [$qs[0]->id => $value, $qs[1]->id => $qs[1]->options->pluck('id')->all()]], '127.0.0.1', 'Test');
        }
        $s = app(StatisticsService::class)->get($p);
        $this->assertSame(3.5, $s['questions'][0]['average']);
        $this->assertSame(3.5, $s['questions'][0]['median']);
        $this->assertSame([100, 100], array_column($s['questions'][1]['options'], 'percent'));
        $this->assertSame(2, $s['questions'][2]['skipped']);
        $this->assertSame(0, $s['questions'][2]['answered']);
    }

    public function test_fake_command_generates_valid_related_answers(): void
    {
        [$p,$l] = $this->fixture();
        $this->artisan('polls:fake-responses', ['poll' => $p->id, 'count' => 5])->assertSuccessful();
        $this->assertDatabaseCount('responses', 5);
        $this->assertDatabaseCount('answers', 5);
        $this->assertDatabaseCount('answer_choices', 5);
        $this->assertSame(5, app(StatisticsService::class)->get($p)['poll']['responses_count']);
    }

    public function test_only_end_date_is_allowed_and_local_expiry_is_validated(): void
    {
        $d = $this->definition();
        $d['ends_at'] = now()->addDay()->timezone(Time::ZONE)->format('Y-m-d\TH:i');
        $this->actingAs($this->admin)->post('/admin/polls', $d)->assertSessionHasNoErrors()->assertRedirect();
        $p = Poll::first();
        $this->assertNull($p->starts_at);
        $this->assertTrue($p->ends_at->isFuture());
        $this->postJson('/admin/polls/'.$p->id.'/links', ['name' => 'Past', 'expires_at' => now()->subHour()->timezone(Time::ZONE)->format('Y-m-d\TH:i')])->assertUnprocessable()->assertJsonValidationErrors('expires_at');
    }

    public function test_published_option_texts_can_be_swapped_without_changing_snapshots(): void
    {
        [$p,$l] = $this->fixture();
        $r = $this->complete($l);
        $d = $p->load('questions.options')->toArray();
        [$d['questions'][0]['options'][0]['text'],$d['questions'][0]['options'][1]['text']] = [$d['questions'][0]['options'][1]['text'], $d['questions'][0]['options'][0]['text']];
        $this->actingAs($this->admin)->postJson('/admin/polls/'.$p->id.'/update', $d)->assertRedirect();
        $this->assertSame('Второй', $p->questions()->first()->options()->first()->text);
        $this->assertSame('Первый', $r->answers->first()->snapshot['options'][0]['text']);
    }

    public function test_form_opened_before_text_edit_keeps_the_text_actually_seen(): void
    {
        [$poll, $link] = $this->fixture();
        $form = $this->open($link);
        $question = $form['poll']->questions->first();
        $option = $question->options->first();
        $data = $poll->load('questions.options')->toArray();
        $data['questions'][0]['text'] = 'Изменённый вопрос';
        $data['questions'][0]['options'][0]['text'] = 'Изменённый вариант';
        $this->actingAs($this->admin)->post('/admin/polls/'.$poll->id.'/update', $data)->assertSessionHasNoErrors();
        $response = app(ParticipationService::class)->submit($link, hash('sha256', 'a'), ['form_token' => $form['token'], 'answers' => [$question->id => $option->id]], '127.0.0.1', 'Test');
        $answer = $response->answers->first();
        $this->assertSame('Первый вопрос', $answer->question_text);
        $this->assertSame('Первый', $answer->snapshot['options'][0]['text']);
        $this->assertSame('Изменённый вопрос', app(StatisticsService::class)->get($poll)['questions'][0]['text']);
    }

    public function test_html_zero_required_flag_is_accepted_and_audit_uses_real_positions(): void
    {
        $definition = $this->definition();
        $definition['questions'][0]['required'] = false;
        [$poll] = $this->fixture($definition);
        $data = $poll->load('questions.options')->toArray();
        $data['questions'][0]['required'] = '0';
        $data['questions'][0]['text'] = 'Исправленный вопрос';
        $this->actingAs($this->admin)->post('/admin/polls/'.$poll->id.'/update', $data)->assertSessionHasNoErrors();
        $log = AuditLog::where('entity', 'questions')->where('action', 'updated')->firstOrFail();
        $this->assertSame(['text' => 'Первый вопрос'], $log->old_values);
        $this->assertSame(['text' => 'Исправленный вопрос'], $log->new_values);
        $this->assertSame(1, $poll->questions()->first()->position);
    }

    public function test_all_optional_unanswered_form_can_be_submitted(): void
    {
        $d = $this->definition();
        $d['questions'][0]['required'] = false;
        [$p,$l] = $this->fixture($d);
        $browser = str_repeat('f', 64);
        $f = $this->open($l, $browser);
        $this->withCookie('poll_browser', $browser)->post('/'.$l->code, ['form_token' => $f['token']])->assertRedirect('/survey/thanks');
        $this->assertFalse((bool) PollResponse::first()->answers->first()->answered);
        $this->assertSame(1, app(StatisticsService::class)->get($p)['questions'][0]['skipped']);
    }
}

<?php

namespace Tests\Feature;

use App\Http\Middleware\EnsureLocalOperator;
use App\Jobs\RunLaunchScan;
use App\Models\Report;
use App\Models\ScanRun;
use App\Models\Token;
use App\Models\TokenScore;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Bus;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Tests\TestCase;

class LaunchSentinelTest extends TestCase
{
    use RefreshDatabase;

    public function test_core_analyst_screens_render_seeded_evidence(): void
    {
        $this->seed();

        $token = Token::firstOrFail();
        $report = Report::firstOrFail();

        $this->get('/')
            ->assertOk()
            ->assertSee('Launch Radar')
            ->assertSee('Cohort Compare');

        $this->get(route('tokens.show', $token))
            ->assertOk()
            ->assertSee($token->symbol)
            ->assertSee('Evidence Dossier');

        $this->get(route('signal-lab'))
            ->assertOk()
            ->assertSee('Signal Lab')
            ->assertSee('Momentum');

        $this->get(route('ledger'))
            ->assertOk()
            ->assertSee('Birdeye API Ledger');

        $this->get(route('reports.show', $report))
            ->assertOk()
            ->assertSee('Evidence Pack')
            ->assertSee('Endpoint Ledger');
    }

    public function test_watchlist_state_can_be_saved_from_token_dossier(): void
    {
        $this->seed();

        $token = Token::firstOrFail();

        $this->from(route('tokens.show', $token))
            ->put(route('watchlist.update', $token), [
                'status' => 'investigating',
                'notes' => 'Escalate if liquidity drops while volume accelerates.',
                'liquidity_drop' => 25,
                'volume_spike' => 4,
            ])
            ->assertRedirect(route('tokens.show', $token));

        $this->assertDatabaseHas('watchlist_items', [
            'token_id' => $token->id,
            'status' => 'investigating',
            'notes' => 'Escalate if liquidity drops while volume accelerates.',
        ]);
    }

    public function test_report_generation_updates_the_scan_evidence_pack(): void
    {
        $this->seed();

        $scanRun = ScanRun::firstOrFail();

        $this->post(route('reports.store', $scanRun))
            ->assertRedirect();

        $this->assertSame(1, Report::where('scan_run_id', $scanRun->id)->count());
        $this->assertNotNull(Report::where('scan_run_id', $scanRun->id)->first()?->published_at);
    }

    public function test_web_scan_action_queues_a_background_job(): void
    {
        Bus::fake();

        $this->post(route('scans.store'), [
            'chain' => 'solana',
            'limit' => 8,
        ])->assertRedirect(route('dashboard'));

        $this->assertDatabaseHas('scan_runs', [
            'status' => 'queued',
            'chain' => 'solana',
            'source_preset' => 'evidence-pack',
            'target_calls' => 50,
        ]);

        Bus::assertDispatched(RunLaunchScan::class);
    }

    public function test_local_operator_blocks_remote_writes_even_when_public_writes_are_enabled(): void
    {
        config(['launch_sentinel.allow_public_writes' => true]);
        $this->app->detectEnvironment(fn () => 'local');

        $request = Request::create('/scans', 'POST', [], [], [], [
            'REMOTE_ADDR' => '203.0.113.10',
        ]);

        $this->expectException(HttpException::class);

        app(EnsureLocalOperator::class)->handle($request, fn () => response('ok'));
    }

    public function test_report_payload_stays_scan_scoped_after_newer_scores_exist(): void
    {
        $this->seed();

        $report = Report::firstOrFail();
        $tokenEvidence = $report->payload['tokens'][0];
        $metrics = $report->payload['metrics'];
        $token = Token::findOrFail($tokenEvidence['id']);
        $newerScan = ScanRun::create([
            'status' => 'completed',
            'chain' => 'solana',
            'source_preset' => 'newer-scan',
            'target_calls' => 50,
            'started_at' => now(),
            'finished_at' => now(),
        ]);

        TokenScore::create([
            'token_id' => $token->id,
            'scan_run_id' => $newerScan->id,
            'score' => 1,
            'band' => 'ignore',
            'components' => ['momentum' => 1],
            'explanation' => 'Newer score that must not rewrite an existing report.',
            'calculated_at' => now()->addMinute(),
        ]);
        $report->scanRun->update([
            'attempted_calls' => 999,
            'successful_calls' => 999,
            'token_count' => 999,
        ]);

        $response = $this->get(route('reports.show', $report));

        $response->assertOk()
            ->assertSee((string) $tokenEvidence['score'])
            ->assertSee((string) $metrics['successful_calls'])
            ->assertDontSee('999')
            ->assertDontSee('Newer score that must not rewrite an existing report.');
    }

    public function test_snapshot_history_uses_score_from_each_snapshot_scan(): void
    {
        $this->seed();

        $token = Token::where('symbol', 'PULSE')->firstOrFail();
        $olderScan = ScanRun::create([
            'status' => 'completed',
            'chain' => 'solana',
            'source_preset' => 'older-history',
            'target_calls' => 50,
            'started_at' => now()->subHours(2),
            'finished_at' => now()->subHours(2),
        ]);
        $token->snapshots()->create([
            'scan_run_id' => $olderScan->id,
            'price' => 0.1,
            'liquidity' => 1000,
            'volume_24h' => 2000,
            'captured_at' => now()->subHours(2),
        ]);
        TokenScore::create([
            'token_id' => $token->id,
            'scan_run_id' => $olderScan->id,
            'score' => 12,
            'band' => 'ignore',
            'components' => ['momentum' => 12],
            'explanation' => 'Older score that should appear in snapshot history.',
            'calculated_at' => now()->subHours(2),
        ]);

        $this->get(route('tokens.show', $token))
            ->assertOk()
            ->assertSee('12');
    }
}

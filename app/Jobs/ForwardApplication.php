<?php

namespace App\Jobs;

use App\Mail\ForwardingFailed;
use App\Support\ApplicationStore;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Sends a sign-up to liegenschaften.aporta-stiftung.ch. Retries for about a
 * day and a half while it is unreachable; the same submission_id makes a
 * retry of a sign-up that did arrive harmless.
 */
class ForwardApplication implements ShouldQueue
{
	use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

	public int $tries = 15;

	public int $timeout = 30;

	public function __construct(public array $payload) {}

	public function backoff(): array
	{
		return [30, 60, 120, 300, 900, 1800, 3600, 7200, 14400, 28800, 43200, 86400];
	}

	public function handle(ApplicationStore $store): void
	{
		$submissionId = $this->payload['submission_id'] ?? null;

		$response = Http::withToken((string) config('application.intake_api_key'))
			->acceptJson()
			->timeout(20)
			->post(config('application.intake_url'), $this->payload);

		if ($response->status() === 201 || $response->status() === 200) {
			if ($submissionId) {
				$store->markForwarded($submissionId);
			}

			Log::info('Application forwarded', [
				'submission_id' => $submissionId,
				'status' => $response->status(),
				'uuid' => $response->json('data.uuid'),
			]);

			return;
		}

		// Rejected (wrong key, invalid data): retrying will not help
		if ($response->clientError() && $response->status() !== 429) {
			$this->fail(new \RuntimeException("Intake rejected the sign-up: {$response->status()} {$response->body()}"));

			return;
		}

		throw new \RuntimeException("Intake not reachable: {$response->status()} {$response->body()}");
	}

	public function failed(Throwable $e): void
	{
		$submissionId = $this->payload['submission_id'] ?? 'unknown';

		if ($submissionId !== 'unknown') {
			app(ApplicationStore::class)->markFailed($submissionId);
		}

		Log::error('Application forwarding failed permanently', [
			'submission_id' => $submissionId,
			'message' => $e->getMessage(),
		]);

		if ($alertEmail = config('application.failure_alert_email')) {
			Mail::to($alertEmail)->send(new ForwardingFailed($submissionId, $e->getMessage()));
		}
	}
}

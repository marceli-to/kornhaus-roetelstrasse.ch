<?php

namespace Tests\Feature\Api;

use App\Jobs\ForwardApplication;
use App\Mail\ForwardingFailed;
use App\Support\ApplicationStore;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Queue;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ApplicationFormTest extends TestCase
{
	private const LOOKUPS_URL = 'https://intake.test/api/v1/lookups';

	private const INTAKE_URL = 'https://intake.test/api/v1/applications';

	protected function setUp(): void
	{
		parent::setUp();

		config([
			'application.open' => true,
			'application.estate' => 'kornhaus-roetelstrasse',
			'application.lookups_url' => self::LOOKUPS_URL,
			'application.intake_url' => self::INTAKE_URL,
			'application.intake_api_key' => 'test-key',
			'application.failure_alert_email' => 'alerts@example.com',
		]);

		Storage::fake('local');
	}

	public function test_a_valid_sign_up_is_kept_and_queued_for_forwarding(): void
	{
		$this->fakeLookups();
		Queue::fake();

		$response = $this->postJson('/api/form/register', $this->payload())->assertOk();

		$id = $response->json('submission_id');
		Storage::disk('local')->assertExists(ApplicationStore::PENDING."/{$id}.json");

		Queue::assertPushed(ForwardApplication::class, function (ForwardApplication $job) use ($id) {
			return $job->payload['submission_id'] === $id
				&& $job->payload['estate'] === 'kornhaus-roetelstrasse'
				&& $job->payload['housing_wish']['rooms'] === [2, 4]
				&& $job->payload['submitted_meta']['ip'] === '127.0.0.1';
		});
	}

	public function test_rooms_sent_as_strings_reach_the_intake_as_ids(): void
	{
		$this->fakeLookups();
		Queue::fake();

		$payload = $this->payload();
		$payload['housing_wish']['rooms'] = ['2'];
		$payload['housing_wish']['floors'] = ['7'];

		$this->postJson('/api/form/register', $payload)->assertOk();

		Queue::assertPushed(ForwardApplication::class, fn ($job) => $job->payload['housing_wish']['rooms'] === [2]
			&& $job->payload['housing_wish']['floors'] === [7]);
	}

	public function test_a_closed_form_takes_no_sign_ups(): void
	{
		config(['application.open' => false]);
		Queue::fake();

		$this->postJson('/api/form/register', $this->payload())
			->assertForbidden()
			->assertJson(['message' => 'Anmeldungen sind derzeit nicht möglich.']);

		Queue::assertNothingPushed();
	}

	public function test_choices_the_estate_does_not_offer_are_refused(): void
	{
		$this->fakeLookups();
		Queue::fake();

		$this->postJson('/api/form/register', $this->payload(['housing_wish' => ['rooms' => [99], 'exteriors' => ['garden']]]))
			->assertStatus(422)
			->assertJsonValidationErrors(['housing_wish.rooms.0', 'housing_wish.exteriors.0']);

		Queue::assertNothingPushed();
	}

	public function test_the_rent_limits_come_from_the_estate(): void
	{
		$this->fakeLookups();
		Queue::fake();

		$this->postJson('/api/form/register', $this->payload(['housing_wish' => ['max_gross_rent' => '5500']]))
			->assertStatus(422)
			->assertJsonValidationErrors(['housing_wish.max_gross_rent']);
	}

	public function test_errors_are_in_german(): void
	{
		$this->fakeLookups();

		$payload = $this->payload();
		$payload['main_applicant']['first_name'] = null;
		$payload['main_applicant']['mobile_phone'] = '12';
		$payload['household_info']['has_pets'] = true;
		$payload['household_info']['pets_description'] = 'Ein Hund';

		$response = $this->postJson('/api/form/register', $payload)->assertStatus(422);

		$this->assertSame('Hunde sind in den Liegenschaften nicht erlaubt.', $response->json('errors')['household_info.pets_description'][0]);
		$this->assertSame('Dieses Feld wird benötigt.', $response->json('errors')['main_applicant.first_name'][0]);
		$this->assertStringContainsString('Telefonnummer', $response->json('errors')['main_applicant.mobile_phone'][0]);
	}

	public function test_nothing_is_accepted_while_the_choices_cannot_be_loaded(): void
	{
		Http::fake([self::LOOKUPS_URL.'*' => Http::response('down', 500)]);
		Queue::fake();

		$this->postJson('/api/form/register', $this->payload())->assertStatus(503);

		Queue::assertNothingPushed();
	}

	public function test_the_job_sends_the_sign_up_with_the_key(): void
	{
		Http::fake([self::INTAKE_URL => Http::response(['data' => ['uuid' => 'abc']], 201)]);
		$payload = $this->keptPayload();

		(new ForwardApplication($payload))->handle(app(ApplicationStore::class));

		Http::assertSent(fn ($request) => $request->url() === self::INTAKE_URL
			&& $request->hasHeader('Authorization', 'Bearer test-key')
			&& $request['submission_id'] === $payload['submission_id']);
		Storage::disk('local')->assertExists(ApplicationStore::FORWARDED."/{$payload['submission_id']}.json");
	}

	public function test_a_sign_up_the_intake_refuses_is_not_retried_and_reported(): void
	{
		Http::fake([self::INTAKE_URL => Http::response(['message' => 'invalid'], 422)]);
		Mail::fake();
		$payload = $this->keptPayload();

		$this->app['config']->set('queue.default', 'sync');
		dispatch(new ForwardApplication($payload));

		Http::assertSentCount(1);
		Storage::disk('local')->assertExists(ApplicationStore::FAILED."/{$payload['submission_id']}.json");
		Mail::assertSent(ForwardingFailed::class, fn ($mail) => $mail->hasTo('alerts@example.com'));
	}

	public function test_an_unreachable_intake_is_retried(): void
	{
		Http::fake([self::INTAKE_URL => Http::response('error', 503)]);
		$payload = $this->keptPayload();

		$this->expectException(\RuntimeException::class);

		try {
			(new ForwardApplication($payload))->handle(app(ApplicationStore::class));
		} finally {
			Storage::disk('local')->assertExists(ApplicationStore::PENDING."/{$payload['submission_id']}.json");
		}
	}

	private function payload(array $overrides = []): array
	{
		$payload = json_decode(file_get_contents(__DIR__.'/payload.json'), true);
		$payload['housing_wish']['earliest_move_in'] = now()->addMonths(3)->toDateString();

		return array_replace_recursive($payload, $overrides);
	}

	private function keptPayload(): array
	{
		$payload = $this->payload() + [
			'estate' => 'kornhaus-roetelstrasse',
			'submission_id' => '01M9SZJ52H21XEC8XAPV1H7YQA',
		];
		app(ApplicationStore::class)->store($payload);

		return $payload;
	}

	private function fakeLookups(): void
	{
		$list = fn (array $slugs) => array_map(fn ($slug) => ['slug' => (string) $slug, 'label' => (string) $slug, 'sort_order' => 1, 'active' => true], $slugs);

		Http::fake([self::LOOKUPS_URL.'*' => Http::response([
			'salutations' => $list(['frau', 'herr']),
			'marital_statuses' => $list(['single', 'married']),
			'employment_statuses' => $list(['employed', 'student']),
			'residence_permits' => $list(['B', 'C']),
			'relationships' => $list(['spouse']),
			'tenant_roles' => $list(['main_tenant']),
			'income_brackets' => $list(['20k_30k']),
			'nationalities' => $list(['CH', 'DE']),
			'rooms' => $list([1, 2, 4, 6]),
			'floors' => $list([7, 1, 2]),
			'exteriors' => $list(['balcony', 'loggia', 'patio']),
			'max_gross_rent' => ['min' => 500, 'max' => 5000],
		])]);
	}
}

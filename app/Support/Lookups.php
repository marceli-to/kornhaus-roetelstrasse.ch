<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * The choices of the sign-up form (enums, the estate's rooms, floors and
 * exteriors), owned by liegenschaften. The form fetches them itself; the
 * server needs them to check a sign-up before it promises to forward it.
 */
class Lookups
{
	public function all(): array
	{
		return Cache::remember('application.lookups', 300, function () {
			$response = Http::acceptJson()
				->timeout(10)
				->get(config('application.lookups_url'), ['estate' => config('application.estate')]);

			if (! $response->successful() || ! is_array($response->json())) {
				throw new RuntimeException("Lookups not available: {$response->status()}");
			}

			return $response->json();
		});
	}

	/**
	 * Slugs of the active entries of a list
	 */
	public function slugs(string $key): array
	{
		return collect($this->all()[$key] ?? [])
			->filter(fn ($entry) => ($entry['active'] ?? true) !== false)
			->pluck('slug')
			->map(fn ($slug) => (string) $slug)
			->values()
			->all();
	}

	public function rentLimits(): array
	{
		return $this->all()['max_gross_rent'] ?? ['min' => 500, 'max' => 5000];
	}
}

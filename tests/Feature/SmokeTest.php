<?php

namespace Tests\Feature;

use Statamic\Facades\Collection;
use Statamic\Facades\Entry;
use Statamic\Facades\GlobalSet;
use Statamic\Facades\Nav;
use Statamic\Facades\User;
use Tests\TestCase;

class SmokeTest extends TestCase
{
	public function test_every_published_entry_renders(): void
	{
		$entries = Entry::query()->whereStatus('published')->get()->filter->url();

		$this->assertNotEmpty($entries);

		foreach ($entries as $entry) {
			$this->get($entry->url())->assertOk();
		}
	}

	public function test_an_unknown_page_gets_the_404_page_in_the_site_layout(): void
	{
		$this->get('/gibt-es-nicht')
			->assertNotFound()
			->assertSee('<h1>Seite nicht gefunden</h1>', false)
			->assertSee('<header', false)
			->assertSee('<footer', false);
	}

	public function test_control_panel_screens_load(): void
	{
		// Unsaved, so the test never writes a file into users/.
		$this->actingAs(User::make()->id('smoke-test')->email('smoke@example.com')->makeSuper());

		$entry = Entry::query()->first();

		$urls = [
			cp_route('dashboard'),
			cp_route('collections.index'),
			$entry->editUrl(),
			cp_route('navigation.index'),
			cp_route('globals.index'),
			cp_route('assets.browse.show', 'assets'),
			cp_route('blueprints.index'),
			cp_route('forms.index'),
			cp_route('users.index'),
		];

		foreach (Collection::all() as $collection) {
			$urls[] = cp_route('collections.show', $collection->handle());
		}

		foreach (Nav::all() as $nav) {
			$urls[] = cp_route('navigation.show', $nav->handle());
		}

		foreach (GlobalSet::all() as $set) {
			$urls[] = $set->in('default')->editUrl();
		}

		foreach ($urls as $url) {
			$response = $this->get($url);
			$this->assertSame(200, $response->status(), "[{$url}] -> ".$response->headers->get("Location"));
		}
	}
}

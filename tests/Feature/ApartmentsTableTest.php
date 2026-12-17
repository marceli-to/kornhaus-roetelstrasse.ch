<?php

namespace Tests\Feature;

use App\Console\Commands\ApartmentTypesToText;
use Tests\TestCase;

class ApartmentsTableTest extends TestCase
{
	private function table(array $apartments, array $data = []): string
	{
		return view('partials.components.apartments', ['apartments' => $apartments, ...$data])->render();
	}

	public function test_without_area_and_rent_the_table_has_two_columns(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ A'],
		]);

		$this->assertSame(2, substr_count($html, '<th '));
		$this->assertStringNotContainsString('apartments-stacked', $html);
		$this->assertStringNotContainsString('Fläche', $html);
		$this->assertStringNotContainsString('Mietzins', $html);
		$this->assertStringNotContainsString('<sup>', $html);
	}

	public function test_area_and_rent_get_their_own_columns(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ A', 'area' => 'ca. 12', 'rent' => '34'],
			['quantity' => 5, 'description' => 'Typ B'],
		]);

		$this->assertSame(4, substr_count($html, '<th '));
		$this->assertStringContainsString('>Fläche</th>', $html);
		$this->assertStringContainsString('>Nettomietzins*</th>', $html);
		// Each row has both cells, so a row without values keeps the columns aligned.
		$this->assertSame(2, substr_count($html, '<td data-label="Fläche"'));
		$this->assertSame(2, substr_count($html, '<td data-label="Nettomietzins*"'));
		// Left truly empty, so the stacked mobile layout can hide it with :empty.
		$this->assertStringContainsString('whitespace-nowrap"></td>', $html);
		$this->assertStringContainsString('apartments-stacked', $html);
		$this->assertStringContainsString('whitespace-nowrap">ca. 12 m<sup>2</sup></td>', $html);
		$this->assertStringContainsString('whitespace-nowrap">34</td>', $html);
		// The row without an area gets no stray unit.
		$this->assertSame(1, substr_count($html, 'm<sup>2</sup>'));
		$this->assertStringContainsString('>* Nettomietzinse in CHF</p>', $html);
	}

	public function test_a_note_replaces_the_currency_line(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ A', 'rent' => '34'],
		], ['note' => 'Ein Hinweis <zur> Tabelle']);

		$this->assertStringContainsString('>* Ein Hinweis &lt;zur&gt; Tabelle</p>', $html);
		$this->assertStringNotContainsString('Nettomietzinse in CHF', $html);
	}

	public function test_a_note_shows_without_rents_too(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ A'],
		], ['note' => 'Ein Hinweis']);

		// No rent column, so no asterisk to refer to.
		$this->assertStringContainsString('>Ein Hinweis</p>', $html);
	}

	public function test_the_type_is_plain_text(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ <b>A</b>'],
		]);

		$this->assertStringContainsString('Typ &lt;b&gt;A&lt;/b&gt;', $html);
	}

	public function test_bard_nodes_become_their_text(): void
	{
		$nodes = [
			['type' => 'paragraph', 'content' => [
				['type' => 'text', 'text' => 'Typ '],
				['type' => 'text', 'marks' => [['type' => 'bold']], 'text' => 'A'],
				['type' => 'hardBreak'],
				['type' => 'text', 'text' => 'gross'],
			]],
			['type' => 'paragraph', 'content' => [['type' => 'text', 'text' => 'zweite Zeile']]],
		];

		$this->assertSame('Typ A gross zweite Zeile', ApartmentTypesToText::plainText($nodes));
	}

	public function test_a_column_only_appears_when_a_row_has_a_value_for_it(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ A', 'rent' => '34'],
		]);

		$this->assertSame(3, substr_count($html, '<th '));
		$this->assertStringNotContainsString('Fläche', $html);
		$this->assertStringNotContainsString('<sup>', $html);
		$this->assertStringContainsString('>* Nettomietzinse in CHF</p>', $html);
	}
}

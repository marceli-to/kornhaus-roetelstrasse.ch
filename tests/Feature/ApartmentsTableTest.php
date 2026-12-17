<?php

namespace Tests\Feature;

use Tests\TestCase;

class ApartmentsTableTest extends TestCase
{
	private function table(array $apartments): string
	{
		return view('partials.components.apartments', ['apartments' => $apartments])->render();
	}

	public function test_without_area_and_rent_the_table_has_two_columns(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ A'],
		]);

		$this->assertSame(2, substr_count($html, '<th '));
		$this->assertStringNotContainsString('Fläche', $html);
		$this->assertStringNotContainsString('Mietzins', $html);
	}

	public function test_area_and_rent_get_their_own_columns(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ A', 'area' => '12 m²', 'rent' => 'CHF 34'],
			['quantity' => 5, 'description' => 'Typ B'],
		]);

		$this->assertSame(4, substr_count($html, '<th '));
		$this->assertStringContainsString('>Fläche</th>', $html);
		$this->assertStringContainsString('>Mietzins</th>', $html);
		// Each row has both cells, so a row without values keeps the columns aligned.
		$this->assertSame(4, substr_count($html, 'hidden sm:table-cell pl-24 md:pl-36 lg:pl-48 whitespace-nowrap'));
		$this->assertStringContainsString('whitespace-nowrap">12 m²</td>', $html);
		$this->assertStringContainsString('whitespace-nowrap">CHF 34</td>', $html);
	}

	public function test_a_column_only_appears_when_a_row_has_a_value_for_it(): void
	{
		$html = $this->table([
			['quantity' => 3, 'description' => 'Typ A', 'rent' => 'CHF 34'],
		]);

		$this->assertSame(3, substr_count($html, '<th '));
		$this->assertStringNotContainsString('Fläche', $html);
	}
}

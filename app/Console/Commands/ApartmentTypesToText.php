<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Statamic\Facades\Entry;

/**
 * One-off for the deploy that turns the apartment type from a Bard field into
 * a text field: content is not in git, so the rows already saved on the server
 * still hold Bard nodes.
 */
class ApartmentTypesToText extends Command
{
	protected $signature = 'apartments:types-to-text';

	protected $description = 'Convert the apartment rows\' type from Bard content to plain text';

	public function handle(): int
	{
		$converted = 0;

		foreach (Entry::whereCollection('pages') as $entry) {
			$elements = $entry->get('page_elements');

			if (! is_array($elements)) {
				continue;
			}

			$before = $converted;

			foreach ($elements as &$element) {
				if (($element['type'] ?? null) !== 'apartments') {
					continue;
				}

				foreach ($element['apartments'] ?? [] as $i => $row) {
					if (is_array($row['description'] ?? null)) {
						$element['apartments'][$i]['description'] = self::plainText($row['description']);
						$converted++;
					}
				}
			}
			unset($element);

			if ($converted > $before) {
				$entry->set('page_elements', $elements)->saveQuietly();
			}
		}

		$this->info("Converted {$converted} apartment rows.");

		return self::SUCCESS;
	}

	/**
	 * The text of Bard nodes: paragraphs and line breaks become a space.
	 */
	public static function plainText(array $nodes): string
	{
		$blocks = [];

		foreach ($nodes as $node) {
			$blocks[] = self::nodeText($node);
		}

		return trim(implode(' ', array_filter($blocks, fn ($block) => $block !== '')));
	}

	private static function nodeText(array $node): string
	{
		if (($node['type'] ?? null) === 'hardBreak') {
			return ' ';
		}

		$text = $node['text'] ?? '';

		foreach ($node['content'] ?? [] as $child) {
			$text .= self::nodeText($child);
		}

		return $text;
	}
}

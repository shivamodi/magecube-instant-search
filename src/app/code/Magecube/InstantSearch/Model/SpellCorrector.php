<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Model;

use Magecube\InstantSearch\Model\OpenSearch\Client;

class SpellCorrector
{
    public function __construct(
        private readonly Client $client,
        private readonly RuleMatcher $ruleMatcher
    ) {
    }

    public function correct(string $query): ?string
    {
        $normalized = $this->ruleMatcher->normalize($query);
        if ($normalized === '' || strlen($normalized) < 3) {
            return null;
        }

        if ($this->client->countMatches($normalized) > 0) {
            return null;
        }

        $response = $this->client->search([
            'suggest' => [
                'magecube_dym' => [
                    'text' => $normalized,
                    'term' => [
                        'field' => '_search',
                        'suggest_mode' => 'always',
                        'min_word_length' => 3,
                        'prefix_length' => 1,
                        'max_edits' => 2,
                    ],
                ],
            ],
        ]);

        $options = $response['suggest']['magecube_dym'][0]['options'] ?? [];
        foreach ($options as $option) {
            $text = $this->ruleMatcher->normalize((string) ($option['text'] ?? ''));
            $score = (float) ($option['score'] ?? 0);
            if ($text === '' || $text === $normalized || $score < 0.7) {
                continue;
            }
            if ($this->client->countMatches($text) > 0) {
                return $text;
            }
        }

        return null;
    }
}

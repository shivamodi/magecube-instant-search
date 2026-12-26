<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Plugin;

use Magecube\InstantSearch\Model\SpellCorrector;
use Magento\AdvancedSearch\Block\Suggestions;
use Magento\Framework\App\RequestInterface;
use Magento\Framework\DataObject;

class SuggestionsPlugin
{
    public function __construct(
        private readonly RequestInterface $request,
        private readonly SpellCorrector $spellCorrector
    ) {
    }

    /**
     * @param mixed $result
     * @return mixed
     */
    public function afterGetItems(Suggestions $subject, $result)
    {
        $query = trim((string) $this->request->getParam('q', ''));
        $corrected = $this->spellCorrector->correct($query);
        if (!$corrected) {
            return $result;
        }

        return [
            new DataObject([
                'query_text' => $corrected,
                'results_count' => 0,
            ]),
        ];
    }
}

<?php
declare(strict_types=1);

namespace Magecube\InstantSearch\Setup\Patch\Data;

use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;

class InstallSearchRules implements DataPatchInterface
{
    public function __construct(
        private readonly ModuleDataSetupInterface $moduleDataSetup
    ) {
    }

    public function apply(): self
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('magecube_search_rule');
        $this->moduleDataSetup->startSetup();

        $existing = (int) $connection->fetchOne("SELECT COUNT(*) FROM {$table}");
        if ($existing === 0) {
            $connection->insertMultiple($table, [
                [
                    'query_text' => 'shirt',
                    'synonyms' => 'tee, tshirt, t-shirt',
                    'redirect_url' => '',
                    'pinned_skus' => '',
                    'is_active' => 1,
                    'sort_order' => 10,
                ],
                [
                    'query_text' => 'yoga',
                    'synonyms' => 'pilates',
                    'redirect_url' => '',
                    'pinned_skus' => '24-WG080',
                    'is_active' => 1,
                    'sort_order' => 20,
                ],
                [
                    'query_text' => 'magecube',
                    'synonyms' => 'house brand',
                    'redirect_url' => '/brands/magecube',
                    'pinned_skus' => '',
                    'is_active' => 1,
                    'sort_order' => 30,
                ],
            ]);
        }

        $this->moduleDataSetup->endSetup();
        return $this;
    }

    public static function getDependencies(): array
    {
        return [];
    }

    public function getAliases(): array
    {
        return [];
    }
}

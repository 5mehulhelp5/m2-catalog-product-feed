<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductFeed\Setup;

use Infrangible\Core\Helper\Database;
use Magento\Catalog\Model\Product;

/**
 * Adds the feed attributes of an integration; for the data patches of integrations.
 *
 * @phpstan-type SourceArray array{
 *     eav?: string,
 *     custom?: string,
 *     fixed?: string,
 *     product?: bool,
 *     variant?: bool,
 *     strip_tags?: bool
 * }
 */
class FeedAttributes
{
    /**
     * @param Database $databaseHelper
     */
    public function __construct(protected Database $databaseHelper)
    {
    }

    /**
     * Adds the feed attributes, unless the integration has feed attributes already.
     *
     * The source of a feed attribute is a product attribute (eav), a custom field (custom) or a fixed value (fixed).
     * It is exported for products and variants unless set to false. Product attributes that the shop does not have are
     * left out.
     *
     * @param string $integration
     * @param array $attributes the sources by code of the feed attribute
     * @phpstan-param array<string, SourceArray> $attributes
     *
     * @return void
     */
    public function add(string $integration, array $attributes): void
    {
        $connection = $this->databaseHelper->getDefaultConnection();
        $table = $this->databaseHelper->getTableName('catalog_product_feed_attribute');

        $existing = $connection->fetchOne(
            $connection->select()->from($table, ['COUNT(*)'])->where('integration = ?', $integration)
        );

        if (is_numeric($existing) && (int)$existing > 0) {
            return;
        }

        $eavAttributeIds = $this->getProductAttributeIds(
            array_values(array_filter(array_column($attributes, 'eav')))
        );
        $now = gmdate('Y-m-d H:i:s');
        $position = 0;
        $rows = [];

        foreach ($attributes as $attributeCode => $source) {
            $position += 10;
            $eavAttributeId = null;

            if (isset($source[ 'eav' ])) {
                $eavAttributeId = $eavAttributeIds[ $source[ 'eav' ] ] ?? null;

                if ($eavAttributeId === null) {
                    // for example a shop without the attribute manufacturer
                    continue;
                }
            }

            $rows[] = [
                'eav_attribute_id' => $eavAttributeId,
                'custom_field'     => $source[ 'custom' ] ?? null,
                'fixed_value'      => $source[ 'fixed' ] ?? null,
                'position'         => $position,
                'attribute_code'   => $attributeCode,
                'is_product'       => ($source[ 'product' ] ?? true) ? 1 : 0,
                'is_variant'       => ($source[ 'variant' ] ?? true) ? 1 : 0,
                'use_for_delta'    => 1,
                'character_data'   => 0,
                'strip_tags'       => ($source[ 'strip_tags' ] ?? false) ? 1 : 0,
                'integration'      => $integration,
                'created_at'       => $now,
                'updated_at'       => $now
            ];
        }

        $connection->insertMultiple($table, $rows);
    }

    /**
     * Returns the IDs of the product attributes of the feed attributes by attribute code.
     *
     * @param string[] $attributeCodes
     *
     * @return array<string, int>
     */
    private function getProductAttributeIds(array $attributeCodes): array
    {
        $connection = $this->databaseHelper->getDefaultConnection();

        $select = $connection->select()->from(
            ['attribute' => $this->databaseHelper->getTableName('eav_attribute')],
            ['attribute_code', 'attribute_id']
        );

        $select->join(
            ['entity_type' => $this->databaseHelper->getTableName('eav_entity_type')],
            'entity_type.entity_type_id = attribute.entity_type_id',
            []
        );

        $select->where('entity_type.entity_type_code = ?', Product::ENTITY);
        $select->where(
            'attribute.attribute_code IN (?)',
            $attributeCodes
        );

        $attributeIds = [];

        foreach ($connection->fetchPairs($select) as $attributeCode => $attributeId) {
            if (is_numeric($attributeId)) {
                $attributeIds[ (string)$attributeCode ] = (int)$attributeId;
            }
        }

        return $attributeIds;
    }
}

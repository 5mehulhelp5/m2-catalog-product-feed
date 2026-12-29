<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductFeed\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\Core\Helper\Database;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;

/**
 * The stock status and the prices that the products had when the delta export last looked at them.
 *
 * Magento only reports changes of products that are saved. Orders, imports, stock updates, catalog price rules and the
 * dates of special prices change the stock and price index without saving the product; comparing the index with the
 * last known state finds all of them, and deleted products.
 */
class ProductState
{
    private const TABLE = 'catalog_product_feed_state';

    /** The stock of Magento whose status the export reads. */
    private const STOCK_ID = 1;

    private const VALUE_COLUMNS = ['stock_status', 'price', 'final_price', 'min_price'];

    private const BATCH_SIZE = 5000;

    /**
     * @param Database $databaseHelper
     * @param Variables $variables
     */
    public function __construct(protected Database $databaseHelper, protected Variables $variables)
    {
    }

    /**
     * Returns the products whose stock status or prices changed since the last call, and remembers their new state.
     *
     * The first call only remembers the state of all products.
     *
     * @return int[]
     * @throws Exception
     */
    public function fetchChangedProductIds(): array
    {
        $connection = $this->databaseHelper->getDefaultConnection();
        $table = $this->databaseHelper->getTableName(self::TABLE);

        if (count($connection->fetchCol($connection->select()->from($table, ['product_id'])->limit(1))) === 0) {
            $connection->query(
                $connection->insertFromSelect(
                    $this->getStateSelect($connection),
                    $table,
                    ['product_id', 'website_id', ...self::VALUE_COLUMNS],
                    AdapterInterface::INSERT_ON_DUPLICATE
                )
            );

            return [];
        }

        $productIds = $this->removeStatesWithoutProduct($connection, $table);

        do {
            // the rows are saved as they were read: a later change is found by the next call
            $rows = $connection->fetchAll($this->getChangedStateSelect($connection, $table));

            if (count($rows) > 0) {
                $connection->insertOnDuplicate($table, $rows, self::VALUE_COLUMNS);
            }

            foreach ($rows as $row) {
                if (is_array($row)) {
                    $productIds[] = $this->variables->intValue($row[ 'product_id' ] ?? null);
                }
            }
        } while (count($rows) === self::BATCH_SIZE);

        return array_values(array_unique($productIds));
    }

    /**
     * Returns the current stock status and prices of all products per website.
     *
     * @param AdapterInterface $connection
     *
     * @return Select
     */
    private function getStateSelect(AdapterInterface $connection): Select
    {
        $select = $connection->select()->from(
            ['website' => $this->databaseHelper->getTableName('catalog_product_website')],
            ['product_id', 'website_id']
        );

        $select->joinLeft(
            ['stock' => $this->databaseHelper->getTableName('cataloginventory_stock_status')],
            $connection->quoteInto(
                'stock.product_id = website.product_id AND stock.website_id = 0 AND stock.stock_id = ?',
                self::STOCK_ID
            ),
            ['stock_status']
        );

        $select->joinLeft(
            ['price' => $this->databaseHelper->getTableName('catalog_product_index_price')],
            'price.entity_id = website.product_id AND price.website_id = website.website_id' .
            ' AND price.customer_group_id = 0',
            ['price', 'final_price', 'min_price']
        );

        return $select;
    }

    /**
     * Returns the next products whose state differs from the last known one.
     *
     * @param AdapterInterface $connection
     * @param string $table
     *
     * @return Select
     */
    private function getChangedStateSelect(AdapterInterface $connection, string $table): Select
    {
        $select = $this->getStateSelect($connection);

        $select->joinLeft(
            ['state' => $table],
            'state.product_id = website.product_id AND state.website_id = website.website_id',
            []
        );

        $select->where(
            'state.product_id IS NULL OR NOT (state.stock_status <=> stock.stock_status)' .
            ' OR NOT (state.price <=> price.price) OR NOT (state.final_price <=> price.final_price)' .
            ' OR NOT (state.min_price <=> price.min_price)'
        );

        $select->limit(self::BATCH_SIZE);

        return $select;
    }

    /**
     * Removes the states of products that were deleted or removed from the website, and returns their IDs.
     *
     * @param AdapterInterface $connection
     * @param string $table
     *
     * @return int[]
     */
    private function removeStatesWithoutProduct(AdapterInterface $connection, string $table): array
    {
        $select = $connection->select()->from(['state' => $table], ['product_id', 'website_id']);

        $select->joinLeft(
            ['website' => $this->databaseHelper->getTableName('catalog_product_website')],
            'website.product_id = state.product_id AND website.website_id = state.website_id',
            []
        );

        $select->where('website.product_id IS NULL');

        $productIds = [];

        foreach ($connection->fetchAll($select) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $productId = $this->variables->intValue($row[ 'product_id' ] ?? null);

            $connection->delete(
                $table,
                [
                    'product_id = ?' => $productId,
                    'website_id = ?' => $this->variables->intValue($row[ 'website_id' ] ?? null)
                ]
            );

            $productIds[] = $productId;
        }

        return $productIds;
    }
}

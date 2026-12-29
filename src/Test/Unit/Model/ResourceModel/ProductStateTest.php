<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductFeed\Test\Unit\Model\ResourceModel;

use Exception;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductFeed\Model\ResourceModel\ProductState;
use Infrangible\Core\Helper\Database;
use Magento\Framework\DB\Adapter\AdapterInterface;
use Magento\Framework\DB\Select;
use PHPUnit\Framework\TestCase;

/**
 * Tests finding the products whose stock status or prices changed in the index.
 */
class ProductStateTest extends TestCase
{
    /** @var list<array<int, mixed>> the saved states */
    private array $savedStates = [];

    /** @var list<array<string, int>> the conditions of the removed states */
    private array $removedStates = [];

    /** @var int number of statements that remember the state of all products */
    private int $initializations = 0;

    /**
     * Creates the resource model with the results of its queries.
     *
     * @param bool $hasStates
     * @param list<list<array<string, mixed>>> $results the removed products, then the changed products
     *
     * @return ProductState
     */
    private function createProductState(bool $hasStates, array $results = []): ProductState
    {
        $select = $this->createStub(Select::class);

        foreach (['from', 'joinLeft', 'where', 'limit'] as $method) {
            $select->method($method)->willReturnSelf();
        }

        $connection = $this->createStub(AdapterInterface::class);
        $connection->method('select')->willReturn($select);
        $connection->method('fetchCol')->willReturn($hasStates ? ['1'] : []);
        $connection->method('fetchAll')->willReturnOnConsecutiveCalls(...$results);
        $connection->method('query')->willReturnCallback(
            function (): void {
                $this->initializations++;
            }
        );
        $connection->method('insertOnDuplicate')->willReturnCallback(
            function (string $table, array $rows): int {
                $this->savedStates[] = array_values($rows);

                return count($rows);
            }
        );
        $connection->method('delete')->willReturnCallback(
            function (string $table, array $conditions): int {
                $this->removedStates[] = $conditions;

                return 1;
            }
        );

        $database = $this->createStub(Database::class);
        $database->method('getDefaultConnection')->willReturn($connection);
        $database->method('getTableName')->willReturnArgument(0);

        return new ProductState($database, new Variables());
    }

    /**
     * The first call remembers the state of all products and reports no changes.
     *
     * @return void
     * @throws Exception
     */
    public function testRemembersTheStateOfAllProductsFirst(): void
    {
        $this->assertSame([], $this->createProductState(false)->fetchChangedProductIds());
        $this->assertSame(1, $this->initializations);
        $this->assertSame([], $this->savedStates);
    }

    /**
     * Changed products are returned once, also if they changed in several websites, and their state is saved.
     *
     * @return void
     * @throws Exception
     */
    public function testReturnsChangedProducts(): void
    {
        $changedStates = [
            ['product_id' => '5', 'website_id' => '1', 'stock_status' => '0', 'final_price' => '34.000000'],
            ['product_id' => '5', 'website_id' => '2', 'stock_status' => '0', 'final_price' => '39.000000'],
            ['product_id' => '7', 'website_id' => '1', 'stock_status' => '1', 'final_price' => '10.000000']
        ];

        $this->assertSame([5, 7], $this->createProductState(true, [[], $changedStates])->fetchChangedProductIds());
        $this->assertSame([$changedStates], $this->savedStates);
        $this->assertSame(0, $this->initializations);
    }

    /**
     * Products that were deleted or removed from a website are changed products, their state is removed.
     *
     * @return void
     * @throws Exception
     */
    public function testReturnsDeletedProducts(): void
    {
        $productState = $this->createProductState(true, [[['product_id' => '9', 'website_id' => '1']], []]);

        $this->assertSame([9], $productState->fetchChangedProductIds());
        $this->assertSame([['product_id = ?' => 9, 'website_id = ?' => 1]], $this->removedStates);
        $this->assertSame([], $this->savedStates);
    }
}

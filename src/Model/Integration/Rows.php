<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductFeed\Model\Integration;

use Exception;
use FeWeDev\Base\Arrays;
use FeWeDev\Base\Variables;
use Infrangible\CatalogProductFeed\Helper\Custom;
use Infrangible\CatalogProductFeed\Helper\Data;
use Infrangible\CatalogProductFeed\Model\FeedFile;
use Infrangible\CatalogProductFeed\Model\ResourceModel\Attribute\Collection;
use Infrangible\CatalogProductFeed\Model\ResourceModel\SuperAttributes;
use Infrangible\Core\Helper\Attribute;
use Infrangible\Core\Helper\Stores;
use Magento\Framework\Exception\NoSuchEntityException;
use Psr\Log\LoggerInterface;

/**
 * Base of integrations that write a feed file with one row per product that can be bought: the variants of configurable
 * products are rows with the values of their parent where they have none, the delta export replaces the rows of the
 * changed products.
 */
abstract class Rows extends Simple
{
    /** @var string the mode of the running export */
    private string $mode = '';

    /** @var bool whether the store view is skipped: a delta export without feed */
    private bool $skipStore = false;

    /** @var string */
    private string $storeCode = '';

    /** @var array<string, mixed> the values of all rows of the store view */
    private array $storeValues = [];

    /** @var array<string, array<string, mixed>> the rows of the delta export by item ID */
    private array $rows = [];

    /** @var array<string, array<string, mixed>> the rows that the delta export replaces, by item ID */
    private array $previousRows = [];

    /** @var array<string, list<string>> the item IDs of the rows by product ID */
    private array $index = [];

    /** @var string the ID of the exported product */
    private string $productId = '';

    /** @var array<string, mixed> the data of the exported product */
    private array $productData = [];

    /** @var array<string, mixed> the review summary of the exported product */
    private array $reviewSummary = [];

    /** @var array<string, mixed>|null the values of the configurable product whose variants are exported */
    private ?array $parentValues = null;

    /** @var list<array{attribute_id: int, attribute_code: string, label: string}> */
    private array $superAttributes = [];

    /** @var array<string, mixed> the data of the exported variant */
    private array $childData = [];

    /** @var int */
    private int $rowCount = 0;

    /** @var int */
    private int $skippedCount = 0;

    /**
     * @param Variables $variables
     * @param Arrays $arrays
     * @param Attribute $attributeHelper
     * @param Custom $productFeedCustomHelper
     * @param FeedFile $feedFile
     * @param SuperAttributes $superAttributesResource
     * @param Stores $storeHelper
     * @param LoggerInterface $logging
     */
    public function __construct(
        Variables $variables,
        Arrays $arrays,
        Attribute $attributeHelper,
        Custom $productFeedCustomHelper,
        protected FeedFile $feedFile,
        protected SuperAttributes $superAttributesResource,
        protected Stores $storeHelper,
        protected LoggerInterface $logging
    ) {
        parent::__construct($variables, $arrays, $attributeHelper, $productFeedCustomHelper);
    }

    /**
     * Returns the name of the feed in the log.
     *
     * @return string
     */
    abstract protected function getFeedName(): string;

    /**
     * Returns the field with the ID of the row.
     *
     * @return string
     */
    abstract protected function getIdField(): string;

    /**
     * Returns the field with the address of the product page.
     *
     * @return string
     */
    abstract protected function getLinkField(): string;

    /**
     * Returns the fields that variants do not take from their parent.
     *
     * @return string[]
     */
    abstract protected function getOwnVariantFields(): array;

    /**
     * Returns the fields that the integration computes for every row.
     *
     * @return string[]
     */
    abstract protected function getComputedFields(): array;

    /**
     * Returns the values of the settings that all rows of the store view have.
     *
     * @param int $storeId
     *
     * @return array
     * @phpstan-return array<string, mixed>
     * @throws NoSuchEntityException
     */
    abstract protected function getStoreValues(int $storeId): array;

    /**
     * Returns the values of the fields that connect the variant with the other variants of its parent.
     *
     * @param string $parentId ID of the row of the parent
     * @param array $variantValues
     * @phpstan-param list<array{attribute_code: string, label: string, value: string}> $variantValues
     *
     * @return array
     * @phpstan-return array<string, mixed>
     */
    abstract protected function getVariantFields(string $parentId, array $variantValues): array;

    /**
     * Checks the values and returns the row, and the required fields that it misses.
     *
     * @param array $values
     * @phpstan-param array<string, mixed> $values
     *
     * @return array
     * @phpstan-return array{row: array<string, mixed>, missing: string[]}
     */
    abstract protected function buildRow(array $values): array;

    /**
     * Returns the values of the product that its feed attributes do not have.
     *
     * @param array $productData
     * @param array $reviewSummary
     * @phpstan-param array<string, mixed> $productData
     * @phpstan-param array<string, mixed> $reviewSummary
     *
     * @return array
     * @phpstan-return array<string, mixed>
     *
     * @noinspection PhpUnusedParameterInspection
     */
    protected function getProductValues(array $productData, array $reviewSummary): array
    {
        return [];
    }

    /**
     * Returns the conditions which product attributes are exported: none besides the needed ones.
     *
     * @return string[]
     */
    public function getAttributeConditions(): array
    {
        return [];
    }

    /**
     * Returns the product attributes of the feed attributes and the attributes the variants differ in.
     *
     * @return string[]
     */
    public function getRequiredEavAttributeCodes(): array
    {
        return array_values(
            array_unique(
                array_merge(
                    parent::getRequiredEavAttributeCodes(),
                    $this->superAttributesResource->getAllAttributeCodes()
                )
            )
        );
    }

    /**
     * Starts the feed of the store view.
     *
     * The full export starts a new feed, the delta export reads the feed without the rows of the changed products.
     *
     * @param string $mode
     * @param int $storeId
     * @param int[] $productIds
     * @param Collection $attributeCollection
     *
     * @return void
     * @throws Exception
     */
    public function startStore(string $mode, int $storeId, array $productIds, Collection $attributeCollection): void
    {
        parent::startStore($mode, $storeId, $productIds, $attributeCollection);

        $store = $this->storeHelper->getStore($storeId);

        $this->mode = $mode;
        $this->storeCode = $store->getCode();
        $this->storeValues = $this->getStoreValues($storeId);
        $this->rows = [];
        $this->previousRows = [];
        $this->index = [];
        $this->rowCount = 0;
        $this->skippedCount = 0;
        $this->skipStore = false;

        if ($mode !== Data::MODE_DELTA) {
            $this->feedFile->start($this->storeCode);

            return;
        }

        if (! $this->feedFile->exists($this->storeCode)) {
            // without a full export, the feed would only contain the changed products
            $this->skipStore = true;

            return;
        }

        $this->rows = $this->feedFile->readRows($this->storeCode);
        $this->index = $this->feedFile->readIndex($this->storeCode);

        foreach ($productIds as $productId) {
            foreach ($this->index[ (string)$productId ] ?? [] as $itemId) {
                if (array_key_exists($itemId, $this->rows)) {
                    $this->previousRows[ $itemId ] = $this->rows[ $itemId ];

                    unset($this->rows[ $itemId ]);
                }
            }

            unset($this->index[ (string)$productId ]);
        }
    }

    /**
     * Remembers the product, its review summary and the attributes of its variants, then exports it.
     *
     * @param string $mode
     * @param int $storeId
     * @param array $productData
     * @param array $categoryPaths
     * @param array $urlRewrites
     * @param array $galleryImages
     * @param array $indexedPrices
     * @param array $stockItem
     * @param array $reviewSummary
     * @param array $children
     * @param array $bundled
     * @param array $grouped
     * @phpstan-param array<string, mixed> $productData
     * @phpstan-param array<int|string, array<string, mixed>> $categoryPaths
     * @phpstan-param array<int|string, mixed> $urlRewrites
     * @phpstan-param array<int|string, mixed> $galleryImages
     * @phpstan-param array<string, mixed> $indexedPrices
     * @phpstan-param array<string, mixed> $stockItem
     * @phpstan-param array<string, mixed> $reviewSummary
     * @phpstan-param array<int|string, array<string, mixed>> $children
     * @phpstan-param array<int|string, array<string, mixed>> $bundled
     * @phpstan-param array<int|string, array<string, mixed>> $grouped
     *
     * @return void
     * @throws Exception
     */
    public function exportProductData(
        string $mode,
        int $storeId,
        array $productData,
        array $categoryPaths,
        array $urlRewrites,
        array $galleryImages,
        array $indexedPrices,
        array $stockItem,
        array $reviewSummary,
        array $children,
        array $bundled,
        array $grouped
    ): void {
        if ($this->skipStore) {
            return;
        }

        $this->productId = $this->variables->stringValueOrDefault($productData[ 'entity_id' ] ?? null);
        $this->productData = $productData;
        $this->reviewSummary = $reviewSummary;
        $this->parentValues = null;
        $this->superAttributes = $this->isConfigurable($productData) ?
            $this->superAttributesResource->getAttributes($this->variables->intValue($this->productId), $storeId) : [];

        parent::exportProductData(
            $mode,
            $storeId,
            $productData,
            $categoryPaths,
            $urlRewrites,
            $galleryImages,
            $indexedPrices,
            $stockItem,
            $reviewSummary,
            $children,
            $bundled,
            $grouped
        );
    }

    /**
     * Writes the row of the product; configurable products only pass their values to their variants.
     *
     * @param string $mode
     * @param int $storeId
     * @param array $exportData
     * @phpstan-param array<string, mixed> $exportData
     *
     * @return void
     * @throws Exception
     */
    protected function exportProduct(string $mode, int $storeId, array $exportData): void
    {
        $values = $this->mergeValues(
            array_merge($this->storeValues, $this->getProductValues($this->productData, $this->reviewSummary)),
            $exportData
        );

        if ($this->isConfigurable($this->productData)) {
            $this->parentValues = $values;

            return;
        }

        $this->writeRow($values);
    }

    /**
     * Remembers the variant, then exports it.
     *
     * @param string $mode
     * @param int $storeId
     * @param array $productData
     * @param array $categoryPaths
     * @param array $urlRewrites
     * @param array $galleryImages
     * @param array $indexedPrices
     * @param array $stockItem
     * @phpstan-param array<string, mixed> $productData
     * @phpstan-param array<int|string, array<string, mixed>> $categoryPaths
     * @phpstan-param array<int|string, mixed> $urlRewrites
     * @phpstan-param array<int|string, mixed> $galleryImages
     * @phpstan-param array<string, mixed> $indexedPrices
     * @phpstan-param array<string, mixed> $stockItem
     *
     * @return void
     */
    public function exportChildData(
        string $mode,
        int $storeId,
        array $productData,
        array $categoryPaths,
        array $urlRewrites,
        array $galleryImages,
        array $indexedPrices,
        array $stockItem
    ): void {
        if ($this->skipStore || $this->parentValues === null) {
            return;
        }

        $this->childData = $productData;

        parent::exportChildData(
            $mode,
            $storeId,
            $productData,
            $categoryPaths,
            $urlRewrites,
            $galleryImages,
            $indexedPrices,
            $stockItem
        );
    }

    /**
     * Writes the row of a variant of a configurable product, with the values of its parent where it has none.
     *
     * @param string $mode
     * @param int $storeId
     * @param array $exportData
     * @phpstan-param array<string, mixed> $exportData
     *
     * @return void
     * @throws Exception
     */
    protected function exportChild(string $mode, int $storeId, array $exportData): void
    {
        if ($this->parentValues === null) {
            return;
        }

        // the variant has its own ID, price, stock and identifiers
        $values = $this->mergeValues(
            array_diff_key($this->parentValues, array_flip($this->getOwnVariantFields())),
            $exportData
        );
        $variantValues = [];
        $fragment = [];

        foreach ($this->superAttributes as $superAttribute) {
            $value = $this->childData[ $superAttribute[ 'attribute_code' ] ] ?? null;

            if (is_array($value) && isset($value[ 'id' ], $value[ 'value' ]) && is_scalar($value[ 'value' ]) &&
                is_scalar($value[ 'id' ])) {
                $variantValues[] = [
                    'attribute_code' => $superAttribute[ 'attribute_code' ],
                    'label'          => $superAttribute[ 'label' ],
                    'value'          => (string)$value[ 'value' ]
                ];
                $fragment[] = sprintf('%d=%s', $superAttribute[ 'attribute_id' ], $value[ 'id' ]);
            }
        }

        $parentId = $this->variables->stringValueOrDefault($this->parentValues[ $this->getIdField() ] ?? null);

        foreach ($this->getVariantFields($parentId, $variantValues) as $field => $value) {
            $values[ $field ] = $value;
        }

        // Magento selects the options of the variant on the product page with the attribute and option IDs
        $link = $values[ $this->getLinkField() ] ?? null;

        if (is_string($link) && count($fragment) > 0 && ! str_contains($link, '#')) {
            $values[ $this->getLinkField() ] = $link . '#' . implode('&', $fragment);
        }

        $this->writeRow($values);
    }

    /**
     * Products of bundle products are not exported: the bundle product is bought as one item.
     *
     * @param string $mode
     * @param int $storeId
     * @param array $exportData
     * @phpstan-param array<string, mixed> $exportData
     *
     * @return void
     */
    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock -- the feed has a row of the bundle product only
    protected function exportBundled(string $mode, int $storeId, array $exportData): void
    {
    }

    /**
     * Products of grouped products are not exported with them: they have rows of their own if they are visible.
     *
     * @param string $mode
     * @param int $storeId
     * @param array $exportData
     * @phpstan-param array<string, mixed> $exportData
     *
     * @return void
     */
    // phpcs:ignore Magento2.CodeAnalysis.EmptyBlock -- the feed has a row of the grouped product only
    protected function exportGrouped(string $mode, int $storeId, array $exportData): void
    {
    }

    /**
     * Completes the feed of the store view.
     *
     * @param string $mode
     * @param int $storeId
     * @param int[] $productIds
     *
     * @return void
     * @throws Exception
     */
    public function finishStore(string $mode, int $storeId, array $productIds): void
    {
        if ($this->skipStore) {
            $this->logging->info(
                sprintf(
                    'Skipping the delta export of the %s feed of store: %s, its feed has no full export yet',
                    $this->getFeedName(),
                    $this->storeCode
                )
            );

            return;
        }

        if ($mode === Data::MODE_DELTA) {
            $this->feedFile->writeRows($this->storeCode, $this->rows);
        } else {
            $this->feedFile->finish($this->storeCode);
        }

        $this->feedFile->writeIndex($this->storeCode, $this->index);

        $this->logging->info(
            sprintf(
                'Wrote %d product(s) to the %s feed of store: %s, skipped %d product(s) without required values',
                $this->rowCount,
                $this->getFeedName(),
                $this->storeCode,
                $this->skippedCount
            )
        );
    }

    /**
     * Writes the row of the values, unless it misses a required value.
     *
     * @param array $values
     * @phpstan-param array<string, mixed> $values
     *
     * @return void
     * @throws Exception
     */
    private function writeRow(array $values): void
    {
        if ($this->mode === Data::MODE_DELTA) {
            $itemId = $this->variables->stringValueOrDefault($values[ $this->getIdField() ] ?? null);

            $exportedFields = array_flip(
                array_merge($this->attributeCodes, array_keys($this->storeValues), $this->getComputedFields())
            );

            // the fields of feed attributes without Delta-Index stay as they were
            foreach ($this->previousRows[ $itemId ] ?? [] as $field => $value) {
                if (! array_key_exists($field, $exportedFields) && ! array_key_exists($field, $values)) {
                    $values[ $field ] = $value;
                }
            }
        }

        $result = $this->buildRow($values);
        $row = $result[ 'row' ];

        if (count($result[ 'missing' ]) > 0) {
            $this->skippedCount++;

            $this->logging->warning(
                sprintf(
                    'Skipping product with id: %s in the %s feed of store: %s, missing: %s',
                    $this->productId,
                    $this->getFeedName(),
                    $this->storeCode,
                    implode(', ', $result[ 'missing' ])
                )
            );

            return;
        }

        $itemId = $this->variables->stringValueOrDefault($row[ $this->getIdField() ] ?? null);

        if ($this->mode === Data::MODE_DELTA) {
            $this->rows[ $itemId ] = $row;
        } else {
            $this->feedFile->write($row);
        }

        $this->index[ $this->productId ][] = $itemId;
        $this->rowCount++;
    }

    /**
     * Returns the values with the values of the export data that are not empty.
     *
     * @param array $values
     * @param array $exportData
     * @phpstan-param array<string, mixed> $values
     * @phpstan-param array<string, mixed> $exportData
     *
     * @return array
     * @phpstan-return array<string, mixed>
     */
    private function mergeValues(array $values, array $exportData): array
    {
        foreach ($exportData as $field => $value) {
            if (! $this->variables->isEmpty($value)) {
                $values[ $field ] = $value;
            }
        }

        return $values;
    }

    /**
     * Checks whether the product is a configurable product.
     *
     * @param array $productData
     * @phpstan-param array<string, mixed> $productData
     *
     * @return bool
     */
    private function isConfigurable(array $productData): bool
    {
        return ($productData[ 'type_id' ] ?? null) === 'configurable';
    }
}

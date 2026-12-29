<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductFeed\Test\Unit\Model;

use Infrangible\CatalogProductFeed\Model\FeedFile;

/**
 * Feed file of the tests: the ID and the title separated by a semicolon, with a line before and after the rows.
 */
class TextFeedFile extends FeedFile
{
    /**
     * Returns the directory of the feeds.
     *
     * @return string
     */
    protected function getDirectory(): string
    {
        return 'feeds';
    }

    /**
     * Returns the extension of the feed files.
     *
     * @return string
     */
    protected function getExtension(): string
    {
        return 'txt';
    }

    /**
     * Returns the field of the rows with their ID.
     *
     * @return string
     */
    protected function getIdField(): string
    {
        return 'id';
    }

    /**
     * Returns the line before the rows.
     *
     * @param string $storeCode
     *
     * @return string
     */
    protected function getHeader(string $storeCode): string
    {
        return "store $storeCode\n";
    }

    /**
     * Returns the line after the rows.
     *
     * @return string
     */
    protected function getFooter(): string
    {
        return "end\n";
    }

    /**
     * Returns the row as line.
     *
     * @param array<string, mixed> $row
     *
     * @return string
     */
    protected function encode(array $row): string
    {
        return implode(';', array_filter($row, 'is_string'));
    }

    /**
     * Returns the row of the line.
     *
     * @param string $line
     *
     * @return array<string, mixed>|null
     */
    protected function decode(string $line): ?array
    {
        $values = explode(';', $line);

        return count($values) === 2 ? ['id' => $values[ 0 ], 'title' => $values[ 1 ]] : null;
    }
}

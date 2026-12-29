<?php

declare(strict_types=1);

/**
 * @author      Andreas Knollmann
 * @copyright   Copyright (c) 2014-2026 Softwareentwicklung Andreas Knollmann
 * @license     http://www.opensource.org/licenses/mit-license.php MIT
 */

namespace Infrangible\CatalogProductFeed\Test\Unit\Model;

use Exception;
use Magento\Framework\App\Filesystem\DirectoryList;
use Magento\Framework\Filesystem;
use Magento\Framework\Filesystem\Directory\ReadInterface;
use Magento\Framework\Filesystem\Directory\WriteInterface;
use Magento\Framework\Filesystem\File\WriteInterface as FileWriteInterface;
use PHPUnit\Framework\TestCase;

/**
 * Tests writing and reading feed files.
 */
class FeedFileTest extends TestCase
{
    /** @var array<string, string> the files by path */
    private array $files = [];

    /**
     * Creates the open file with the path.
     *
     * @param string $path
     *
     * @return FileWriteInterface
     */
    private function createStream(string $path): FileWriteInterface
    {
        $stream = $this->createStub(FileWriteInterface::class);
        $stream->method('write')->willReturnCallback(
            function (string $data) use ($path): int {
                $this->files[ $path ] = ($this->files[ $path ] ?? '') . $data;

                return strlen($data);
            }
        );

        return $stream;
    }

    /**
     * Creates the feed file with the files of the test.
     *
     * @return TextFeedFile
     */
    private function createFeedFile(): TextFeedFile
    {
        $write = $this->createStub(WriteInterface::class);
        $write->method('openFile')->willReturnCallback(
            function (string $path): FileWriteInterface {
                $this->files[ $path ] = '';

                return $this->createStream($path);
            }
        );
        $write->method('renameFile')->willReturnCallback(
            function (string $path, string $newPath): bool {
                $this->files[ $newPath ] = $this->files[ $path ];
                unset($this->files[ $path ]);

                return true;
            }
        );
        $write->method('writeFile')->willReturnCallback(
            function (string $path, string $content): int {
                $this->files[ $path ] = $content;

                return strlen($content);
            }
        );

        $read = $this->createStub(ReadInterface::class);
        $read->method('isFile')->willReturnCallback(fn(string $path): bool => array_key_exists($path, $this->files));
        $read->method('readFile')->willReturnCallback(fn(string $path): string => $this->files[ $path ] ?? '');

        $filesystem = $this->createStub(Filesystem::class);
        $filesystem->method('getDirectoryWrite')->willReturn($write);
        $filesystem->method('getDirectoryRead')->willReturnMap(
            [
                [DirectoryList::MEDIA, 'file', $read],
                [DirectoryList::VAR_DIR, 'file', $read]
            ]
        );

        return new TextFeedFile($filesystem);
    }

    /**
     * The full export replaces the feed only when it is complete.
     *
     * @return void
     * @throws Exception
     */
    public function testReplacesTheFeedWhenItIsComplete(): void
    {
        $this->files[ 'feeds/default.txt' ] = 'old feed';
        $feedFile = $this->createFeedFile();

        $feedFile->start('default');
        $feedFile->write(['id' => 'A', 'title' => 'Bag']);

        $this->assertSame('old feed', $this->files[ 'feeds/default.txt' ]);

        $feedFile->finish('default');

        $this->assertSame(['feeds/default.txt' => "store default\nA;Bag\nend\n"], $this->files);
    }

    /**
     * The rows are read without the lines around them.
     *
     * @return void
     * @throws Exception
     */
    public function testReadsTheWrittenRows(): void
    {
        $feedFile = $this->createFeedFile();
        $rows = ['A' => ['id' => 'A', 'title' => 'Bag'], 'B' => ['id' => 'B', 'title' => 'Hoodie']];

        $this->assertFalse($feedFile->exists('default'));
        $this->assertSame([], $feedFile->readRows('default'));

        $feedFile->writeRows('default', $rows);

        $this->assertTrue($feedFile->exists('default'));
        $this->assertSame($rows, $feedFile->readRows('default'));
    }

    /**
     * The index keeps the IDs of the rows by product; a damaged index is empty.
     *
     * @return void
     * @throws Exception
     */
    public function testReadsTheIndex(): void
    {
        $feedFile = $this->createFeedFile();

        $this->assertSame([], $feedFile->readIndex('default'));

        $feedFile->writeIndex('default', ['product5' => ['A', 'B']]);

        $this->assertSame(['product5' => ['A', 'B']], $feedFile->readIndex('default'));

        $this->files[ 'feeds/default.json' ] = '{"product5":';

        $this->assertSame([], $feedFile->readIndex('default'));
    }
}

<?php

declare(strict_types=1);

namespace Phrity\DevKit\Test;

use LogicException;
use PHPUnit\Framework\TestCase;
use Phrity\DevKit\InstallerConsole;
use Symfony\Component\Console\Tester\ApplicationTester;
use Symfony\Component\Console\Tester\CommandTester;

class SynopsisTest extends TestCase
{
    public function tearDown(): void
    {
        $dir = escapeshellarg(__DIR__ . '/../test-install-area/');
        exec("rm -rf {$dir}");
    }

    public function testSynopsisCommand(): void
    {
        $console = new InstallerConsole();
        $command = $console->find('synopsis');

        $tester = new CommandTester($command);
        $tester->execute([
            '--source' => __DIR__ . '/../Mock/',
            '--target' => __DIR__ . '/../test-install-area/synopsis.txt',
        ]);
        $tester->assertCommandIsSuccessful();
    }

    public function testBadSource(): void
    {
        $console = new InstallerConsole();
        $command = $console->find('synopsis');

        $tester = new CommandTester($command);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage("Not a readable directory:");
        $tester->execute([
            '--source' => __DIR__ . '/../../phpunit.xml',
            '--target' => __DIR__ . '/../test-install-area/synopsis.txt',
        ]);
    }

    public function testBadTarget(): void
    {
        $console = new InstallerConsole();
        $command = $console->find('synopsis');

        $tester = new CommandTester($command);
        $this->expectException(LogicException::class);
        $this->expectExceptionMessage("Not a writable file:");
        $tester->execute([
            '--source' => __DIR__ . '/../Mock/',
            '--target' => __DIR__ . '/../../src/',
        ]);
    }
}

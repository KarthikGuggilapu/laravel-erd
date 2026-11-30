<?php

namespace KarthikGuggilapu\LaravelErd\Tests;

use Illuminate\Filesystem\Filesystem;
use KarthikGuggilapu\LaravelErd\ErdServiceProvider;
use Orchestra\Testbench\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected string $tempRoot;

    protected function setUp(): void
    {
        $fs = new Filesystem();
        $this->tempRoot = sys_get_temp_dir() . DIRECTORY_SEPARATOR . 'laravel-erd-test-' . str_replace('.', '', uniqid('', true));
        $fs->ensureDirectoryExists($this->tempRoot . DIRECTORY_SEPARATOR . 'migrations');
        $fs->ensureDirectoryExists($this->tempRoot . DIRECTORY_SEPARATOR . 'Models');
        $fs->ensureDirectoryExists($this->tempRoot . DIRECTORY_SEPARATOR . 'storage');

        parent::setUp();
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        $fs = new Filesystem();
        if ($fs->isDirectory($this->tempRoot)) {
            $fs->deleteDirectory($this->tempRoot);
        }
    }

    protected function getPackageProviders($app): array
    {
        return [
            ErdServiceProvider::class,
        ];
    }

    protected function defineEnvironment($app): void
    {
        $app['config']->set('app.key', 'base64:' . base64_encode(str_repeat('a', 32)));
        $app['config']->set('erd.enabled', true);
        $app['config']->set('erd.storage.path', $this->tempRoot . DIRECTORY_SEPARATOR . 'storage');
        $app['config']->set('erd.paths.migrations', $this->tempRoot . DIRECTORY_SEPARATOR . 'migrations');
        $app['config']->set('erd.paths.models', [$this->tempRoot . DIRECTORY_SEPARATOR . 'Models']);
    }

    protected function writeMigration(string $filename, string $contents): string
    {
        $path = $this->tempRoot . DIRECTORY_SEPARATOR . 'migrations' . DIRECTORY_SEPARATOR . $filename;
        (new Filesystem())->put($path, $contents);

        return $path;
    }

    protected function writeModel(string $filename, string $contents): string
    {
        $fs = new Filesystem();
        $path = $this->tempRoot . DIRECTORY_SEPARATOR . 'Models' . DIRECTORY_SEPARATOR . $filename;
        $fs->ensureDirectoryExists(dirname($path));
        $fs->put($path, $contents);

        return $path;
    }
}

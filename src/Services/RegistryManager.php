<?php

namespace KarthikGuggilapu\LaravelErd\Services;

use Illuminate\Support\Facades\File;
use RuntimeException;

class RegistryManager
{
    protected ?string $path;

    protected array $files = [
        'metadata.json',
        'migrations.json',
        'models.json',
        'relations.json',
        'history.json',
        'layout.json',
    ];

    public function __construct(?string $path = null)
    {
        $this->path = $path;
    }

    public function storagePath(): string
    {
        return $this->path ?? config('erd.storage.path', storage_path('erd'));
    }

    public function initialize(): void
    {
        $basePath = $this->storagePath();
        File::ensureDirectoryExists($basePath);

        $this->initializeFile('metadata.json', [
            'version' => 1,
            'package_version' => $this->packageVersion(),
            'created_at' => now()->toIso8601String(),
            'updated_at' => now()->toIso8601String(),
        ]);

        $this->initializeFile('migrations.json', [
            'version' => 1,
            'migrations' => [],
        ]);

        $this->initializeFile('models.json', [
            'version' => 1,
            'models' => [],
        ]);

        $this->initializeFile('relations.json', [
            'version' => 1,
            'relations' => [],
        ]);

        $this->initializeFile('history.json', [
            'version' => 1,
            'tables' => [],
        ]);

        $this->initializeFile('layout.json', [
            'version' => 1,
            'tables' => [],
        ]);
    }

    public function get(string $file): array
    {
        $this->assertValidFile($file);

        $path = $this->filePath($file);

        if (!File::exists($path)) {
            return [];
        }

        $contents = File::get($path);

        return json_decode($contents, true) ?? [];
    }

    public function put(string $file, array $data): void
    {
        $this->assertValidFile($file);

        $basePath = $this->storagePath();
        File::ensureDirectoryExists($basePath);

        $path = $this->filePath($file);
        $temporary = $path . '.tmp';

        File::put(
            $temporary,
            json_encode(
                $data,
                JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES
            )
        );

        if (File::exists($path)) {
            File::delete($path);
        }

        File::move($temporary, $path);
    }

    public function update(string $file, callable $callback): array
    {
        $data = $this->get($file);

        $data = $callback($data);

        $this->put($file, $data);

        return $data;
    }

    public function exists(): bool
    {
        return File::exists($this->filePath('metadata.json'));
    }

    public function isOwnedDirectory(): bool
    {
        $basePath = $this->storagePath();

        if (!File::isDirectory($basePath) || !$this->exists()) {
            return false;
        }

        if (File::directories($basePath) !== []) {
            return false;
        }

        $allowed = array_merge(
            $this->files,
            array_map(fn (string $file) => $file . '.tmp', $this->files)
        );

        foreach (File::files($basePath) as $file) {
            if (!in_array($file->getFilename(), $allowed, true)) {
                return false;
            }
        }

        return true;
    }

    protected function assertValidFile(string $file): void
    {
        if (!in_array($file, $this->files, true)) {
            throw new RuntimeException("Invalid ERD registry file: {$file}");
        }
    }

    protected function initializeFile(string $file, array $data): void
    {
        if (!File::exists($this->filePath($file))) {
            $this->put($file, $data);
        }
    }

    protected function filePath(string $file): string
    {
        return $this->storagePath() . DIRECTORY_SEPARATOR . $file;
    }

    protected function packageVersion(): string
    {
        $composer = dirname(__DIR__, 2) . '/composer.json';

        if (!File::exists($composer)) {
            return '0.0.1';
        }

        $data = json_decode(File::get($composer), true);

        return $data['version'] ?? '0.0.1';
    }
}

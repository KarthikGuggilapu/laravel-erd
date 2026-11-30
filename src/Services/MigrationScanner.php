<?php

namespace KarthikGuggilapu\LaravelErd\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;
use Throwable;

class MigrationScanner
{
    protected array $columnTypes = [
        'id',
        'bigIncrements',
        'increments',
        'mediumIncrements',
        'smallIncrements',
        'tinyIncrements',
        'uuid',
        'ulid',
        'string',
        'char',
        'text',
        'tinyText',
        'mediumText',
        'longText',
        'integer',
        'bigInteger',
        'mediumInteger',
        'smallInteger',
        'tinyInteger',
        'unsignedBigInteger',
        'unsignedInteger',
        'unsignedMediumInteger',
        'unsignedSmallInteger',
        'unsignedTinyInteger',
        'boolean',
        'decimal',
        'float',
        'double',
        'date',
        'dateTime',
        'dateTimeTz',
        'timestamp',
        'timestampTz',
        'time',
        'timeTz',
        'year',
        'json',
        'jsonb',
        'binary',
        'enum',
        'set',
        'ipAddress',
        'macAddress',
        'foreignId',
        'foreignUuid',
        'foreignUlid',
    ];

    public function scan(): array
    {
        $path = config('erd.paths.migrations', database_path('migrations'));

        if (!is_string($path) || !File::isDirectory($path)) {
            return [];
        }

        $files = File::glob($path . DIRECTORY_SEPARATOR . '*.php') ?: [];
        sort($files);

        $executed = $this->executedMigrations();
        $migrations = [];

        foreach ($files as $file) {
            $migration = $this->parseFile($file, $executed);

            if ($migration) {
                $migrations[] = $migration;
            }
        }

        return $migrations;
    }

    protected function executedMigrations(): ?array
    {
        try {
            if (!Schema::hasTable('migrations')) {
                return null;
            }

            $rows = DB::table('migrations')->get(['migration', 'batch']);
            $map = [];

            foreach ($rows as $row) {
                $map[$row->migration] = (int) $row->batch;
            }

            return $map;
        } catch (Throwable) {
            return null;
        }
    }

    protected function parseFile(string $file, ?array $executed): ?array
    {
        $contents = File::get($file);
        $filename = basename($file);
        $migrationKey = pathinfo($filename, PATHINFO_FILENAME);

        if (preg_match('/^(\d{4}_\d{2}_\d{2}_\d{6})_(.+)\.php$/', $filename, $matches)) {
            $id = $matches[1] . '_' . $matches[2];
        } elseif (str_contains($contents, 'Schema::')) {
            $id = $migrationKey;
        } else {
            return null;
        }

        $tables = $this->extractTables($contents);
        $status = 'unknown';
        $batch = null;

        if ($executed !== null) {
            if (array_key_exists($migrationKey, $executed)) {
                $status = 'ran';
                $batch = $executed[$migrationKey];
            } else {
                $status = 'pending';
            }
        }

        return [
            'id' => $id,
            'file' => $filename,
            'path' => $file,
            'class' => $this->extractClass($contents),
            'tables' => $tables,
            'status' => $status,
            'batch' => $batch,
            'exists' => true,
            'scanned_at' => now()->toIso8601String(),
        ];
    }

    protected function extractClass(string $contents): ?string
    {
        if (preg_match('/\bclass\s+([A-Za-z_][A-Za-z0-9_]*)/', $contents, $matches)) {
            return $matches[1];
        }

        return null;
    }

    protected function extractTables(string $contents): array
    {
        $tables = [];
        $upContents = $this->extractUpMethodBody($contents) ?? $contents;

        preg_match_all(
            '/Schema::(create|table|rename|dropIfExists|drop)\s*\(/m',
            $upContents,
            $matches,
            PREG_OFFSET_CAPTURE
        );

        foreach ($matches[0] as $index => $fullMatch) {
            $operation = $matches[1][$index][0];
            $callOffset = $fullMatch[1];
            $openParen = strpos($upContents, '(', $callOffset);

            if ($openParen === false) {
                continue;
            }

            $callArgs = $this->extractBalanced($upContents, $openParen, '(', ')');

            if ($callArgs === null) {
                continue;
            }

            if (!preg_match('/^\s*[\'"]([^\'"]+)[\'"]/', $callArgs, $tableMatch)) {
                continue;
            }

            $table = $tableMatch[1];

            if ($operation === 'rename') {
                $toTable = null;
                if (preg_match('/^\s*[\'"][^\'"]+[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]/', $callArgs, $renameMatch)) {
                    $toTable = $renameMatch[1];
                }

                $tables[] = [
                    'name' => $table,
                    'to' => $toTable,
                    'operation' => 'rename',
                    'columns' => [],
                    'dropped_columns' => [],
                    'renamed_columns' => [],
                    'indexes' => [],
                    'foreign_keys' => [],
                ];

                continue;
            }

            if (in_array($operation, ['drop', 'dropIfExists'], true)) {
                $tables[] = [
                    'name' => $table,
                    'operation' => $operation,
                    'columns' => [],
                    'dropped_columns' => [],
                    'renamed_columns' => [],
                    'indexes' => [],
                    'foreign_keys' => [],
                ];

                continue;
            }

            $blueprintVar = 'table';
            if (preg_match('/function\s*\(\s*(?:\\\\?[\w\\\\]+\s+)?\$([A-Za-z_][A-Za-z0-9_]*)/', $callArgs, $varMatch)) {
                $blueprintVar = $varMatch[1];
            }

            $closureBody = $this->extractClosureBody($callArgs) ?? $callArgs;
            $parsed = $this->parseBlueprintBody($closureBody, $blueprintVar, $contents);

            $tables[] = [
                'name' => $table,
                'operation' => $operation,
                'columns' => $parsed['columns'],
                'dropped_columns' => $parsed['dropped_columns'],
                'renamed_columns' => $parsed['renamed_columns'],
                'indexes' => $parsed['indexes'],
                'foreign_keys' => $parsed['foreign_keys'],
            ];
        }

        return $tables;
    }

    protected function extractUpMethodBody(string $contents): ?string
    {
        if (!preg_match('/function\s+up\s*\([^)]*\)\s*(?::\s*[^{]+)?\{/', $contents, $match, PREG_OFFSET_CAPTURE)) {
            return null;
        }

        $openBrace = strpos($contents, '{', $match[0][1]);

        if ($openBrace === false) {
            return null;
        }

        return $this->extractBalanced($contents, $openBrace, '{', '}');
    }

    protected function extractClosureBody(string $callArgs): ?string
    {
        $bracePos = strpos($callArgs, '{');

        if ($bracePos === false) {
            return null;
        }

        return $this->extractBalanced($callArgs, $bracePos, '{', '}');
    }

    protected function parseBlueprintBody(
        string $body,
        string $blueprintVar,
        string $fullFileContents
    ): array {
        $columns = [];
        $droppedColumns = [];
        $renamedColumns = [];
        $indexes = [];
        $foreignKeys = [];

        $statements = $this->splitStatements($body);
        $varPattern = '/^\s*\$' . preg_quote($blueprintVar, '/') . '\s*->/';
        $uses = $this->extractFileUses($fullFileContents);

        foreach ($statements as $statement) {
            if (!preg_match($varPattern, $statement)) {
                continue;
            }

            if (preg_match('/->dropColumn\s*\(\s*(.+?)\s*\)/s', $statement, $dropMatch)) {
                foreach ($this->extractStringList($dropMatch[1]) as $col) {
                    $droppedColumns[] = $col;
                }
                continue;
            }

            if (preg_match('/->renameColumn\s*\(\s*[\'"]([^\'"]+)[\'"]\s*,\s*[\'"]([^\'"]+)[\'"]\s*\)/', $statement, $renameMatch)) {
                $renamedColumns[] = [
                    'from' => $renameMatch[1],
                    'to' => $renameMatch[2],
                ];
                continue;
            }

            if (preg_match('/->(timestamps|timestampsTz|nullableTimestamps)\s*\(/', $statement)) {
                $columns['created_at'] = $this->makeColumn('created_at', 'timestamp', nullable: true);
                $columns['updated_at'] = $this->makeColumn('updated_at', 'timestamp', nullable: true);
                continue;
            }

            if (preg_match('/->(softDeletes|softDeletesTz)\s*\(\s*(?:[\'"]([^\'"]+)[\'"])?/', $statement, $softMatch)) {
                $colName = !empty($softMatch[2]) ? $softMatch[2] : 'deleted_at';
                $columns[$colName] = $this->makeColumn($colName, 'timestamp', nullable: true);
                continue;
            }

            if (preg_match('/->rememberToken\s*\(/', $statement)) {
                $columns['remember_token'] = $this->makeColumn('remember_token', 'string', nullable: true, length: 100);
                continue;
            }

            if (preg_match('/->(morphs|nullableMorphs|uuidMorphs|ulidMorphs)\s*\(\s*[\'"]([^\'"]+)[\'"]/', $statement, $morphMatch)) {
                $method = $morphMatch[1];
                $prefix = $morphMatch[2];
                $nullable = str_starts_with($method, 'nullable');
                $idType = match ($method) {
                    'uuidMorphs' => 'uuid',
                    'ulidMorphs' => 'ulid',
                    default => 'unsignedBigInteger',
                };

                $columns["{$prefix}_type"] = $this->makeColumn("{$prefix}_type", 'string', nullable: $nullable);
                $columns["{$prefix}_id"] = $this->makeColumn(
                    "{$prefix}_id",
                    $idType,
                    nullable: $nullable,
                    unsigned: $idType === 'unsignedBigInteger'
                );
                $indexes[] = [
                    'type' => 'index',
                    'columns' => ["{$prefix}_type", "{$prefix}_id"],
                ];
                continue;
            }

            if (preg_match('/->foreignIdFor\s*\(\s*([^\),]+?)\s*(?:,\s*[\'"]([^\'"]+)[\'"])?\s*\)/', $statement, $forMatch)) {
                $rawModel = trim($forMatch[1]);
                $explicitCol = $forMatch[2] ?? null;
                $modelBase = class_basename(str_replace('::class', '', trim($rawModel, '\\\'" ')));
                $colName = $explicitCol ?: Str::snake($modelBase) . '_id';
                $resolvedClass = $this->resolveModelClass($rawModel, $uses);
                $inferredTable = Str::snake(Str::pluralStudly(class_basename($resolvedClass)));

                $modifiers = $this->parseModifiers($statement, 'foreignId');
                $columns[$colName] = $this->makeColumn(
                    $colName,
                    'foreignId',
                    nullable: $modifiers['nullable'],
                    unique: $modifiers['unique'],
                    unsigned: true,
                    primary: $modifiers['primary']
                );

                $fk = $this->extractChainedForeignKey($statement, $colName, $inferredTable);
                if ($fk) {
                    $foreignKeys[] = $fk;
                }
                continue;
            }

            if (preg_match('/->foreign\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/', $statement, $fkMatch)) {
                $fk = $this->extractExplicitForeignKey($statement, $fkMatch[1]);
                if ($fk) {
                    $foreignKeys[] = $fk;
                }
                continue;
            }

            if (preg_match('/^\s*\$' . preg_quote($blueprintVar, '/') . '\s*->(index|unique|primary|fullText|spatialIndex)\s*\(\s*(.+?)\s*\)/s', $statement, $idxMatch)) {
                $idxCols = $this->extractIndexColumns($idxMatch[2]);
                if ($idxCols !== []) {
                    $indexes[] = [
                        'type' => $idxMatch[1],
                        'columns' => $idxCols,
                    ];
                }
                continue;
            }

            if (preg_match(
                '/^\s*\$' . preg_quote($blueprintVar, '/') . '\s*->(' . implode('|', $this->columnTypes) . ')\s*\(/',
                $statement,
                $colMethodMatch,
                PREG_OFFSET_CAPTURE
            )) {
                $type = $colMethodMatch[1][0];
                $openParen = strpos($statement, '(', $colMethodMatch[0][1]);
                $argsRaw = $openParen !== false ? $this->extractBalanced($statement, $openParen, '(', ')') : '';
                $args = $argsRaw !== null ? $this->splitArguments($argsRaw) : [];

                $name = $this->unquote($args[0] ?? null);

                if ($type === 'id' && ($name === null || $name === '')) {
                    $name = 'id';
                }

                if ($name === null || $name === '') {
                    continue;
                }

                $modifiers = $this->parseModifiers($statement, $type);
                $column = $this->makeColumn(
                    $name,
                    $type,
                    nullable: $modifiers['nullable'],
                    unique: $modifiers['unique'],
                    unsigned: $modifiers['unsigned'],
                    primary: $modifiers['primary']
                );

                if (isset($args[1]) && ctype_digit(trim($args[1]))) {
                    if (in_array($type, ['decimal', 'float', 'double'], true)) {
                        $column['precision'] = (int) trim($args[1]);
                        if (isset($args[2]) && ctype_digit(trim($args[2]))) {
                            $column['scale'] = (int) trim($args[2]);
                        }
                    } else {
                        $column['length'] = (int) trim($args[1]);
                    }
                }

                $columns[$name] = $column;

                if ($modifiers['index']) {
                    $indexes[] = [
                        'type' => 'index',
                        'columns' => [$name],
                    ];
                }

                if ($modifiers['unique']) {
                    $indexes[] = [
                        'type' => 'unique',
                        'columns' => [$name],
                    ];
                }

                $fk = $this->extractChainedForeignKey($statement, $name);
                if ($fk) {
                    $foreignKeys[] = $fk;
                }
            }
        }

        return [
            'columns' => array_values($columns),
            'dropped_columns' => array_values(array_unique($droppedColumns)),
            'renamed_columns' => $renamedColumns,
            'indexes' => $indexes,
            'foreign_keys' => $foreignKeys,
        ];
    }

    protected function makeColumn(
        string $name,
        string $type,
        bool $nullable = false,
        bool $unique = false,
        bool $unsigned = false,
        bool $primary = false,
        ?int $length = null
    ): array {
        $column = [
            'name' => $name,
            'type' => $type,
            'nullable' => $nullable,
            'unique' => $unique,
            'unsigned' => $unsigned,
            'primary' => $primary,
        ];

        if ($length !== null) {
            $column['length'] = $length;
        }

        return $column;
    }

    protected function parseModifiers(string $statement, string $type): array
    {
        $nullable = (bool) preg_match('/->nullable\s*\(\s*(?:true)?\s*\)/', $statement);
        if (preg_match('/->nullable\s*\(\s*false\s*\)/', $statement)) {
            $nullable = false;
        }

        $unique = str_contains($statement, '->unique(');
        $index = str_contains($statement, '->index(');

        $isAutoPrimary = in_array($type, [
            'id',
            'increments',
            'bigIncrements',
            'mediumIncrements',
            'smallIncrements',
            'tinyIncrements',
        ], true);

        $isUnsigned = $isAutoPrimary
            || str_starts_with($type, 'unsigned')
            || $type === 'foreignId'
            || str_contains($statement, '->unsigned(');

        $primary = $isAutoPrimary || str_contains($statement, '->primary(');

        return [
            'nullable' => $nullable,
            'unique' => $unique,
            'index' => $index,
            'unsigned' => $isUnsigned,
            'primary' => $primary,
        ];
    }

    protected function extractChainedForeignKey(
        string $statement,
        string $column,
        ?string $defaultTable = null
    ): ?array {
        if (preg_match('/->constrained\s*\(\s*(.*?)\s*\)/s', $statement, $constrainedMatch)) {
            $args = $this->splitArguments($constrainedMatch[1]);
            $referencedTable = $this->unquote($args[0] ?? null)
                ?: $defaultTable
                ?: $this->inferTableFromColumn($column);
            $referencedColumn = $this->unquote($args[1] ?? null) ?: 'id';

            return [
                'column' => $column,
                'referenced_table' => $referencedTable,
                'referenced_column' => $referencedColumn,
                'on_delete' => $this->extractForeignAction($statement, 'Delete'),
                'on_update' => $this->extractForeignAction($statement, 'Update'),
            ];
        }

        if (preg_match(
            '/->references\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)\s*->on\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/s',
            $statement,
            $refMatch
        )) {
            return [
                'column' => $column,
                'referenced_table' => $refMatch[2],
                'referenced_column' => $refMatch[1],
                'on_delete' => $this->extractForeignAction($statement, 'Delete'),
                'on_update' => $this->extractForeignAction($statement, 'Update'),
            ];
        }

        return null;
    }

    protected function extractExplicitForeignKey(string $statement, string $column): ?array
    {
        if (!preg_match(
            '/->references\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)\s*->on\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/s',
            $statement,
            $matches
        )) {
            return null;
        }

        return [
            'column' => $column,
            'referenced_table' => $matches[2],
            'referenced_column' => $matches[1],
            'on_delete' => $this->extractForeignAction($statement, 'Delete'),
            'on_update' => $this->extractForeignAction($statement, 'Update'),
        ];
    }

    protected function extractForeignAction(string $statement, string $kind): ?string
    {
        if (preg_match('/->on' . $kind . '\s*\(\s*[\'"]([^\'"]+)[\'"]\s*\)/i', $statement, $match)) {
            return strtolower($match[1]);
        }

        $shorthands = [
            'cascadeOn' . $kind => 'cascade',
            'nullOn' . $kind => 'set null',
            'restrictOn' . $kind => 'restrict',
            'noActionOn' . $kind => 'no action',
        ];

        foreach ($shorthands as $method => $action) {
            if (preg_match('/->' . $method . '\s*\(/', $statement)) {
                return $action;
            }
        }

        return null;
    }

    protected function inferTableFromColumn(string $column): string
    {
        $base = str_ends_with($column, '_id')
            ? Str::beforeLast($column, '_id')
            : $column;

        return Str::plural($base);
    }

    protected function extractIndexColumns(string $argList): array
    {
        $args = $this->splitArguments($argList);
        $first = $args[0] ?? '';

        return $this->extractStringList($first);
    }

    protected function extractStringList(string $expression): array
    {
        preg_match_all('/[\'"]([^\'"]+)[\'"]/', $expression, $matches);

        return array_values(array_filter($matches[1] ?? []));
    }

    protected function splitStatements(string $body): array
    {
        $statements = [];
        $current = '';
        $depth = 0;
        $quote = null;
        $length = strlen($body);

        for ($i = 0; $i < $length; $i++) {
            $char = $body[$i];

            if ($quote !== null) {
                $current .= $char;
                if ($char === '\\' && $i + 1 < $length) {
                    $current .= $body[++$i];
                    continue;
                }
                if ($char === $quote) {
                    $quote = null;
                }
                continue;
            }

            if ($char === '/' && $i + 1 < $length && $body[$i + 1] === '/') {
                while ($i < $length && $body[$i] !== "\n") {
                    $i++;
                }
                continue;
            }

            if ($char === '/' && $i + 1 < $length && $body[$i + 1] === '*') {
                $end = strpos($body, '*/', $i + 2);
                $i = $end === false ? $length - 1 : $end + 1;
                continue;
            }

            if ($char === "'" || $char === '"') {
                $quote = $char;
                $current .= $char;
                continue;
            }

            if ($char === '(' || $char === '[' || $char === '{') {
                $depth++;
                $current .= $char;
                continue;
            }

            if ($char === ')' || $char === ']' || $char === '}') {
                $depth = max(0, $depth - 1);
                $current .= $char;
                continue;
            }

            if ($char === ';' && $depth === 0) {
                if (trim($current) !== '') {
                    $statements[] = trim($current);
                }
                $current = '';
                continue;
            }

            $current .= $char;
        }

        if (trim($current) !== '') {
            $statements[] = trim($current);
        }

        return $statements;
    }

    protected function extractBalanced(
        string $text,
        int $start,
        string $open,
        string $close
    ): ?string {
        $length = strlen($text);
        $depth = 0;
        $quote = null;

        for ($i = $start; $i < $length; $i++) {
            $char = $text[$i];

            if ($quote !== null) {
                if ($char === '\\') {
                    $i++;
                    continue;
                }
                if ($char === $quote) {
                    $quote = null;
                }
                continue;
            }

            if ($char === "'" || $char === '"') {
                $quote = $char;
                continue;
            }

            if ($char === $open) {
                $depth++;
                continue;
            }

            if ($char === $close) {
                $depth--;
                if ($depth === 0) {
                    return substr($text, $start + 1, $i - $start - 1);
                }
            }
        }

        return null;
    }

    protected function splitArguments(string $arguments): array
    {
        $result = [];
        $current = '';
        $depth = 0;
        $quote = null;
        $length = strlen($arguments);

        for ($i = 0; $i < $length; $i++) {
            $char = $arguments[$i];

            if ($quote !== null) {
                $current .= $char;
                if ($char === '\\' && $i + 1 < $length) {
                    $current .= $arguments[++$i];
                    continue;
                }
                if ($char === $quote) {
                    $quote = null;
                }
                continue;
            }

            if ($char === "'" || $char === '"') {
                $quote = $char;
                $current .= $char;
                continue;
            }

            if ($char === '(' || $char === '[' || $char === '{') {
                $depth++;
                $current .= $char;
                continue;
            }

            if ($char === ')' || $char === ']' || $char === '}') {
                $depth = max(0, $depth - 1);
                $current .= $char;
                continue;
            }

            if ($char === ',' && $depth === 0) {
                $result[] = trim($current);
                $current = '';
                continue;
            }

            $current .= $char;
        }

        if (trim($current) !== '') {
            $result[] = trim($current);
        }

        return $result;
    }

    protected function unquote(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $value = trim($value);

        if (preg_match('/^[\'"]([^\'"]*)[\'"]$/', $value, $matches)) {
            return $matches[1];
        }

        return null;
    }

    protected function extractFileUses(string $contents): array
    {
        preg_match_all('/^\s*use\s+([^;]+);/m', $contents, $matches);
        $uses = [];

        foreach ($matches[1] ?? [] as $use) {
            $clean = trim($use);
            if (preg_match('/^(.+?)\s+as\s+([A-Za-z_][A-Za-z0-9_]*)$/i', $clean, $aliasMatch)) {
                $uses[$aliasMatch[2]] = trim($aliasMatch[1], '\\ ');
            } else {
                $fqcn = trim($clean, '\\ ');
                $uses[class_basename($fqcn)] = $fqcn;
            }
        }

        return $uses;
    }

    protected function resolveModelClass(string $raw, array $uses): string
    {
        $clean = trim(str_replace('::class', '', $raw), '\\\'" ');

        return $uses[$clean] ?? $clean;
    }
}

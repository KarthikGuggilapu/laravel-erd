<?php

namespace KarthikGuggilapu\LaravelErd\Services;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;

class ModelScanner
{
    protected array $modelTables = [];

    protected array $relationMethods = [
        'hasOne',
        'hasMany',
        'hasOneThrough',
        'hasManyThrough',
        'belongsTo',
        'belongsToMany',
        'morphOne',
        'morphMany',
        'morphTo',
        'morphToMany',
        'morphedByMany',
    ];

    public function scan(): array
    {
        $configuredPaths = config('erd.paths.models', [app_path('Models')]);
        $paths = is_array($configuredPaths) ? $configuredPaths : [$configuredPaths];

        $files = [];
        $this->modelTables = [];

        foreach ($paths as $modelsPath) {
            if (!is_string($modelsPath) || !File::isDirectory($modelsPath)) {
                continue;
            }

            foreach (File::allFiles($modelsPath) as $file) {
                if ($file->getExtension() !== 'php') {
                    continue;
                }

                $content = File::get($file->getPathname());

                if (preg_match('/\babstract\s+class\b/', $content)) {
                    continue;
                }

                $namespace = $this->extractNamespace($content);
                $class = $this->extractClass($content);

                if (!$class) {
                    continue;
                }

                $fqcn = $namespace ? $namespace . '\\' . $class : $class;
                $table = $this->extractTable($content)
                    ?? Str::snake(Str::pluralStudly($class));

                $files[] = [
                    'content' => $content,
                    'path' => $file->getPathname(),
                    'namespace' => $namespace,
                    'class' => $class,
                    'fqcn' => $fqcn,
                    'table' => $table,
                ];
            }
        }

        foreach ($files as $file) {
            $this->modelTables[$file['fqcn']] = $file['table'];
        }

        $models = [];

        foreach ($files as $file) {
            $models[] = $this->parseModel(
                $file['content'],
                $file['path'],
                $file['namespace'],
                $file['class'],
                $file['fqcn'],
                $file['table']
            );
        }

        return $models;
    }

    protected function parseModel(
        string $content,
        string $path,
        ?string $namespace,
        string $class,
        string $fqcn,
        string $table
    ): array {
        $uses = $this->extractUses($content);
        $methods = $this->extractMethods($content);

        $fillable = $this->extractArrayProperty($content, 'fillable');
        $casts = $this->extractCasts($content, $methods);
        $traits = $this->extractClassTraits($content);
        $primaryKey = $this->extractStringProperty($content, 'primaryKey') ?? 'id';

        $relations = $this->extractRelations(
            $methods,
            $namespace,
            $class,
            $uses,
            $primaryKey
        );

        $relativePath = Str::after($path, base_path() . DIRECTORY_SEPARATOR);

        return [
            'name' => $class,
            'class' => $fqcn,
            'file' => str_replace(DIRECTORY_SEPARATOR, '/', $relativePath),
            'table' => $table,
            'primary_key' => $primaryKey,
            'traits' => $traits,
            'fillable' => $fillable,
            'casts' => $casts,
            'relations' => $relations,
            'status' => 'active',
        ];
    }

    protected function extractNamespace(string $content): ?string
    {
        if (preg_match('/^\s*namespace\s+([^;]+);/m', $content, $matches)) {
            return trim($matches[1]);
        }

        return null;
    }

    protected function extractClass(string $content): ?string
    {
        if (preg_match('/\bclass\s+([A-Za-z_][A-Za-z0-9_]*)/', $content, $matches)) {
            return $matches[1];
        }

        return null;
    }

    protected function extractTable(string $content): ?string
    {
        if (preg_match('/#\[\s*Table\s*\(\s*[\'"]([^\'"]+)[\'"]/', $content, $attrMatch)) {
            return trim($attrMatch[1]);
        }

        return $this->extractStringProperty($content, 'table');
    }

    protected function extractStringProperty(string $content, string $property): ?string
    {
        if (preg_match(
            '/(?:protected|private|public)\s+\$' . preg_quote($property, '/') . '\s*=\s*[\'"]([^\'"]+)[\'"]\s*;/',
            $content,
            $matches
        )) {
            return trim($matches[1]);
        }

        return null;
    }

    protected function extractUses(string $content): array
    {
        $tokens = token_get_all($content);
        $uses = [];
        $count = count($tokens);
        $inClass = false;

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (is_array($token) && $token[0] === T_CLASS) {
                $inClass = true;
                break;
            }

            if ($inClass || !is_array($token) || $token[0] !== T_USE) {
                continue;
            }

            $clause = '';
            for ($j = $i + 1; $j < $count; $j++) {
                if ($tokens[$j] === ';') {
                    $i = $j;
                    break;
                }
                $clause .= is_array($tokens[$j]) ? $tokens[$j][1] : $tokens[$j];
            }

            $this->parseUseClause($uses, $clause);
        }

        return $uses;
    }

    protected function parseUseClause(array &$uses, string $clause): void
    {
        $clause = trim($clause);

        if ($clause === '') {
            return;
        }

        if (preg_match('/^(.+?)\{(.+)\}$/s', $clause, $groupMatch)) {
            $prefix = trim($groupMatch[1], '\\ ');
            foreach (explode(',', $groupMatch[2]) as $part) {
                $this->registerUse($uses, $prefix . '\\' . trim($part));
            }
            return;
        }

        foreach (explode(',', $clause) as $part) {
            $this->registerUse($uses, $part);
        }
    }

    protected function registerUse(array &$uses, string $use): void
    {
        $use = trim($use);

        if ($use === '') {
            return;
        }

        $alias = null;

        if (preg_match('/^(.+?)\s+as\s+([A-Za-z_][A-Za-z0-9_]*)$/i', $use, $matches)) {
            $use = trim($matches[1]);
            $alias = $matches[2];
        }

        $use = trim($use, '\\ ');
        $alias ??= class_basename($use);

        $uses[$alias] = $use;
    }

    protected function extractArrayProperty(string $content, string $property): array
    {
        if (!preg_match(
            '/(?:protected|private|public)\s+\$' . preg_quote($property, '/') . '\s*=\s*\[(.*?)\];/s',
            $content,
            $matches
        )) {
            return [];
        }

        preg_match_all('/[\'"]([^\'"]+)[\'"]/', $matches[1], $values);

        return array_values(array_unique($values[1] ?? []));
    }

    protected function extractCasts(string $content, array $methods): array
    {
        $body = null;

        if (preg_match('/(?:protected|private|public)\s+\$casts\s*=\s*\[(.*?)\];/s', $content, $matches)) {
            $body = $matches[1];
        } else {
            foreach ($methods as $method) {
                if ($method['name'] === 'casts' && preg_match('/return\s*\[(.*?)\];/s', $method['body'], $returnMatch)) {
                    $body = $returnMatch[1];
                    break;
                }
            }
        }

        if ($body === null) {
            return [];
        }

        preg_match_all('/[\'"]([^\'"]+)[\'"]\s*=>\s*([^\r\n,]+)/', $body, $values, PREG_SET_ORDER);

        $casts = [];

        foreach ($values as $value) {
            $casts[$value[1]] = trim($value[2], " \t\r\n'\"");
        }

        return $casts;
    }

    protected function extractClassTraits(string $content): array
    {
        $tokens = token_get_all($content);
        $count = count($tokens);
        $traits = [];
        $depth = 0;
        $inClass = false;

        for ($i = 0; $i < $count; $i++) {
            $token = $tokens[$i];

            if (!$inClass) {
                if (is_array($token) && $token[0] === T_CLASS) {
                    $inClass = true;
                }
                continue;
            }

            if ($token === '{' || (is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                $depth++;
                continue;
            }

            if ($token === '}') {
                $depth--;
                if ($depth === 0) {
                    break;
                }
                continue;
            }

            if ($depth === 1 && is_array($token) && $token[0] === T_USE) {
                $clause = '';
                for ($j = $i + 1; $j < $count; $j++) {
                    if ($tokens[$j] === ';' || $tokens[$j] === '{') {
                        if ($tokens[$j] === '{') {
                            $braceDepth = 1;
                            for ($k = $j + 1; $k < $count && $braceDepth > 0; $k++) {
                                if ($tokens[$k] === '{') {
                                    $braceDepth++;
                                } elseif ($tokens[$k] === '}') {
                                    $braceDepth--;
                                }
                                $j = $k;
                            }
                        }
                        $i = $j;
                        break;
                    }
                    $clause .= is_array($tokens[$j]) ? $tokens[$j][1] : $tokens[$j];
                }

                foreach (preg_split('/\s*,\s*/', $clause) ?: [] as $trait) {
                    $trait = trim(preg_replace('/\s+as\s+.*$/', '', trim($trait)) ?? '', '\\ ');
                    if ($trait !== '' && !str_contains($trait, '::')) {
                        $traits[] = $trait;
                    }
                }
            }
        }

        return array_values(array_unique($traits));
    }

    protected function extractRelations(
        array $methods,
        ?string $namespace,
        string $class,
        array $uses,
        string $primaryKey
    ): array {
        $relations = [];
        $pattern = '/\$this\s*->\s*(' . implode('|', $this->relationMethods) . ')\s*\(/';

        foreach ($methods as $method) {
            $body = $method['body'];

            if (!preg_match($pattern, $body, $match, PREG_OFFSET_CAPTURE)) {
                continue;
            }

            $relationMethod = $match[1][0];
            $openPosition = strpos($body, '(', $match[0][1]);

            if ($openPosition === false) {
                continue;
            }

            $argumentString = $this->extractBalanced($body, $openPosition, '(', ')');

            if ($argumentString === null) {
                continue;
            }

            $arguments = $this->splitArguments($argumentString);

            if ($relationMethod === 'morphTo') {
                $morphName = $this->argumentString($arguments[0] ?? null) ?: Str::snake($method['name']);
                $relations[] = [
                    'name' => $method['name'],
                    'type' => 'morphTo',
                    'related_class' => null,
                    'related_table' => null,
                    'morph_name' => $morphName,
                    'foreign_key' => $this->argumentString($arguments[2] ?? null) ?: $morphName . '_id',
                    'morph_type' => $this->argumentString($arguments[1] ?? null) ?: $morphName . '_type',
                    'local_key' => $this->argumentString($arguments[3] ?? null) ?: $primaryKey,
                ];
                continue;
            }

            $relatedClass = $this->resolveClass($arguments[0] ?? null, $namespace, $uses, $class);

            if (!$relatedClass) {
                continue;
            }

            $relatedTable = $this->resolveModelTable($relatedClass);
            $relatedBase = class_basename($relatedClass);

            $entry = [
                'name' => $method['name'],
                'type' => $relationMethod,
                'related_class' => $relatedClass,
                'related_table' => $relatedTable,
                'foreign_key' => null,
                'local_key' => null,
            ];

            if ($relationMethod === 'belongsTo') {
                $entry['foreign_key'] = $this->argumentString($arguments[1] ?? null)
                    ?? Str::snake($method['name']) . '_id';
                $entry['local_key'] = $this->argumentString($arguments[2] ?? null) ?? 'id';
            } elseif (in_array($relationMethod, ['hasOne', 'hasMany'], true)) {
                $entry['foreign_key'] = $this->argumentString($arguments[1] ?? null)
                    ?? Str::snake($class) . '_id';
                $entry['local_key'] = $this->argumentString($arguments[2] ?? null) ?? $primaryKey;
            } elseif ($relationMethod === 'belongsToMany') {
                $pivotTable = $this->argumentString($arguments[1] ?? null)
                    ?? $this->inferPivotTable($class, $relatedBase);

                $entry['pivot_table'] = $pivotTable;
                $entry['foreign_pivot_key'] = $this->argumentString($arguments[2] ?? null)
                    ?? Str::snake($class) . '_id';
                $entry['related_pivot_key'] = $this->argumentString($arguments[3] ?? null)
                    ?? Str::snake($relatedBase) . '_id';
                $entry['foreign_key'] = $this->argumentString($arguments[4] ?? null) ?? $primaryKey;
                $entry['local_key'] = $this->argumentString($arguments[5] ?? null) ?? 'id';
            } elseif (in_array($relationMethod, ['hasOneThrough', 'hasManyThrough'], true)) {
                $throughClass = $this->resolveClass($arguments[1] ?? null, $namespace, $uses, $class);
                $throughBase = $throughClass ? class_basename($throughClass) : null;

                $entry['through_class'] = $throughClass;
                $entry['through_table'] = $throughClass ? $this->resolveModelTable($throughClass) : null;
                $entry['first_key'] = $this->argumentString($arguments[2] ?? null)
                    ?? Str::snake($class) . '_id';
                $entry['second_key'] = $this->argumentString($arguments[3] ?? null)
                    ?? ($throughBase ? Str::snake($throughBase) . '_id' : null);
                $entry['foreign_key'] = $this->argumentString($arguments[4] ?? null) ?? $primaryKey;
                $entry['local_key'] = $this->argumentString($arguments[5] ?? null) ?? 'id';
            } elseif (in_array($relationMethod, ['morphOne', 'morphMany'], true)) {
                $morphName = $this->argumentString($arguments[1] ?? null) ?? Str::snake($method['name']);
                $entry['morph_name'] = $morphName;
                $entry['morph_type'] = $this->argumentString($arguments[2] ?? null) ?? $morphName . '_type';
                $entry['foreign_key'] = $this->argumentString($arguments[3] ?? null) ?? $morphName . '_id';
                $entry['local_key'] = $this->argumentString($arguments[4] ?? null) ?? $primaryKey;
            } elseif (in_array($relationMethod, ['morphToMany', 'morphedByMany'], true)) {
                $morphName = $this->argumentString($arguments[1] ?? null) ?? Str::snake($method['name']);
                $entry['morph_name'] = $morphName;
                $entry['pivot_table'] = $this->argumentString($arguments[2] ?? null) ?? Str::plural($morphName);
                $entry['foreign_pivot_key'] = $this->argumentString($arguments[3] ?? null)
                    ?? ($relationMethod === 'morphedByMany' ? Str::snake($class) . '_id' : $morphName . '_id');
                $entry['related_pivot_key'] = $this->argumentString($arguments[4] ?? null)
                    ?? ($relationMethod === 'morphedByMany' ? $morphName . '_id' : Str::snake($relatedBase) . '_id');
                $entry['foreign_key'] = $this->argumentString($arguments[5] ?? null) ?? $primaryKey;
                $entry['local_key'] = $this->argumentString($arguments[6] ?? null) ?? 'id';
            }

            $relations[] = $entry;
        }

        return $relations;
    }

    protected function inferPivotTable(string $firstModel, string $secondModel): string
    {
        $parts = [
            Str::snake(class_basename($firstModel)),
            Str::snake(class_basename($secondModel)),
        ];

        sort($parts, SORT_STRING);

        return implode('_', $parts);
    }

    protected function extractMethods(string $content): array
    {
        $tokens = token_get_all($content);
        $methods = [];
        $count = count($tokens);

        for ($i = 0; $i < $count; $i++) {
            if (!is_array($tokens[$i]) || $tokens[$i][0] !== T_FUNCTION) {
                continue;
            }

            $name = null;
            $openBrace = null;

            for ($j = $i + 1; $j < $count; $j++) {
                $token = $tokens[$j];

                if (is_array($token) && $token[0] === T_STRING && $name === null) {
                    $name = $token[1];
                }

                if ($token === '{') {
                    $openBrace = $j;
                    break;
                }

                if ($token === ';') {
                    break;
                }
            }

            if (!$name || $openBrace === null) {
                continue;
            }

            $depth = 1;
            $body = '';

            for ($j = $openBrace + 1; $j < $count; $j++) {
                $token = $tokens[$j];

                if ($token === '{' || (is_array($token) && in_array($token[0], [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES], true))) {
                    $depth++;
                }

                if ($token === '}') {
                    $depth--;
                    if ($depth === 0) {
                        $i = $j;
                        break;
                    }
                }

                $body .= is_array($token) ? $token[1] : $token;
            }

            $methods[] = [
                'name' => $name,
                'body' => $body,
            ];
        }

        return $methods;
    }

    protected function resolveClass(
        ?string $expression,
        ?string $namespace,
        array $uses,
        string $currentClass
    ): ?string {
        if (!$expression) {
            return null;
        }

        $expression = trim($expression);

        if (preg_match('/^(.+?)::class$/', $expression, $matches)) {
            $class = trim($matches[1]);
        } elseif (preg_match('/^[\'"]([A-Za-z_\\\\][A-Za-z0-9_\\\\]*)[\'"]$/', $expression, $strMatches)) {
            $class = trim($strMatches[1]);
        } else {
            return null;
        }

        if ($class === 'self' || $class === 'static') {
            return $namespace ? $namespace . '\\' . $currentClass : $currentClass;
        }

        if (str_starts_with($class, '\\')) {
            return trim($class, '\\');
        }

        if (isset($uses[$class])) {
            return $uses[$class];
        }

        if (str_contains($class, '\\')) {
            return $class;
        }

        return $namespace ? $namespace . '\\' . $class : $class;
    }

    protected function resolveModelTable(string $class): string
    {
        if (isset($this->modelTables[$class])) {
            return $this->modelTables[$class];
        }

        return Str::snake(Str::pluralStudly(class_basename($class)));
    }

    protected function argumentString(?string $argument): ?string
    {
        if (!$argument) {
            return null;
        }

        $argument = trim($argument);

        if (preg_match('/^[\'"]([^\'"]+)[\'"]$/', $argument, $matches)) {
            return $matches[1];
        }

        return null;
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
}

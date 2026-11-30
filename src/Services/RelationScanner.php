<?php

namespace KarthikGuggilapu\LaravelErd\Services;

use Illuminate\Support\Str;

class RelationScanner
{
    public function scan(
        array $migrations,
        array $models = []
    ): array {
        $relations = [];

        foreach ($migrations as $migration) {
            foreach ($migration['tables'] ?? [] as $table) {
                $tableName = $table['name'] ?? null;

                if (!$tableName) {
                    continue;
                }

                foreach ($this->extractForeignKeys($table) as $foreignKey) {
                    $relation = $this->normalizeMigrationRelation($tableName, $foreignKey);

                    if ($relation) {
                        $relation['source'] = 'migration';
                        $relation['source_file'] = $migration['file'] ?? $migration['id'] ?? null;
                        $relation['migration'] = $relation['source_file'];

                        $relations[] = $relation;
                    }
                }
            }
        }

        foreach ($models as $model) {
            $modelTable = $model['table'] ?? null;

            if (!$modelTable) {
                continue;
            }

            foreach ($model['relations'] ?? [] as $modelRelation) {
                $relation = $this->normalizeModelRelation($model, $modelRelation, $models);

                if ($relation) {
                    $relations[] = $relation;
                }
            }
        }

        return $this->mergeRelations($relations);
    }

    protected function extractForeignKeys(array $table): array
    {
        $foreignKeys = [];

        foreach (['foreign_keys', 'foreignKeys', 'foreign', 'constraints'] as $key) {
            if (!isset($table[$key]) || !is_array($table[$key])) {
                continue;
            }

            foreach ($table[$key] as $foreignKey) {
                if (is_array($foreignKey)) {
                    $foreignKeys[] = $foreignKey;
                }
            }
        }

        foreach ($table['columns'] ?? [] as $column) {
            if (!is_array($column)) {
                continue;
            }

            $columnName = $column['name'] ?? $column['column'] ?? null;

            if (!$columnName) {
                continue;
            }

            $foreignTable = $column['on']
                ?? $column['on_table']
                ?? $column['constrained_table']
                ?? $column['foreign_table']
                ?? null;

            $foreignColumn = $column['references']
                ?? $column['referenced_column']
                ?? $column['foreign_column']
                ?? 'id';

            if ($foreignTable) {
                $foreignKeys[] = [
                    'column' => $columnName,
                    'table' => $foreignTable,
                    'references' => $foreignColumn,
                ];
            }

            foreach (['foreign', 'references', 'constrained'] as $key) {
                if (!array_key_exists($key, $column)) {
                    continue;
                }

                $value = $column[$key];

                if (is_array($value)) {
                    $foreignKeys[] = array_merge($value, ['column' => $columnName]);
                }
            }
        }

        return $foreignKeys;
    }

    protected function normalizeMigrationRelation(
        string $fromTable,
        array $foreignKey
    ): ?array {
        $fromColumn = $this->firstValue($foreignKey, ['column', 'from_column', 'local_column']);

        $toTable = $this->firstValue($foreignKey, [
            'table',
            'to_table',
            'referenced_table',
            'references_table',
            'on',
            'on_table',
            'constrained_table',
        ]);

        $toColumn = $this->firstValue($foreignKey, [
            'to_column',
            'referenced_column',
            'references_column',
        ]);

        if (isset($foreignKey['references']) && is_array($foreignKey['references'])) {
            $references = $foreignKey['references'];
            $toTable = $toTable ?? $references['table'] ?? $references['to_table'] ?? $references['referenced_table'] ?? null;
            $toColumn = $toColumn ?? $references['column'] ?? $references['to_column'] ?? $references['referenced_column'] ?? null;
        } elseif (isset($foreignKey['references']) && is_string($foreignKey['references'])) {
            $toColumn = $toColumn ?? $foreignKey['references'];
        }

        $constrained = $foreignKey['constrained'] ?? null;

        if (is_array($constrained)) {
            $toTable = $toTable ?? $constrained['table'] ?? $constrained['on'] ?? null;
            $toColumn = $toColumn ?? $constrained['column'] ?? $constrained['references'] ?? null;
        } elseif (is_string($constrained) && $constrained !== '') {
            $toTable = $toTable ?? $constrained;
        }

        if (!$toTable && $fromColumn) {
            $candidate = Str::beforeLast($fromColumn, '_id');
            if ($candidate !== $fromColumn) {
                $toTable = Str::plural($candidate);
            }
        }

        if (!$fromColumn || !$toTable) {
            return null;
        }

        return [
            'from_table' => $this->normalizeName($fromTable),
            'from_column' => $this->normalizeName($fromColumn),
            'to_table' => $this->normalizeName($toTable),
            'to_column' => $this->normalizeName($toColumn ?: 'id'),
            'type' => 'foreignKey',
            'source' => 'migration',
            'sources' => ['migration'],
            'source_file' => null,
            'migration' => null,
            'model' => null,
            'model_file' => null,
            'relation' => null,
            'foreign_key' => $this->normalizeName($fromColumn),
            'local_key' => $this->normalizeName($toColumn ?: 'id'),
            'on_delete' => $foreignKey['on_delete'] ?? null,
            'on_update' => $foreignKey['on_update'] ?? null,
            'database_constraint' => true,
            'eloquent_relation' => false,
            'status' => 'database_only',
        ];
    }

    protected function normalizeModelRelation(
        array $model,
        array $relation,
        array $models
    ): ?array {
        $fromTable = $model['table'] ?? null;

        if (!$fromTable) {
            return null;
        }

        $relatedClass = $relation['related_class'] ?? $relation['related'] ?? null;

        if (!$relatedClass) {
            return null;
        }

        $relatedModel = null;

        foreach ($models as $candidate) {
            if (($candidate['class'] ?? null) === $relatedClass) {
                $relatedModel = $candidate;
                break;
            }
        }

        $toTable = $relatedModel['table']
            ?? $relation['related_table']
            ?? $relation['table']
            ?? $this->classToTable($relatedClass);

        if (!$toTable) {
            return null;
        }

        $type = $relation['type'] ?? 'belongsTo';
        $foreignKey = $relation['foreign_key'] ?? null;
        $localKey = $relation['local_key'] ?? $relation['owner_key'] ?? null;
        $method = $relation['name'] ?? $relation['method'] ?? null;

        if ($type === 'belongsTo') {
            $fromColumn = $foreignKey ?? ($method ? $this->snakeCase($method) . '_id' : null);
            $toColumn = $localKey ?? ($relatedModel['primary_key'] ?? 'id');
        } elseif (in_array($type, ['hasOne', 'hasMany', 'morphOne', 'morphMany'], true)) {
            $fromColumn = $localKey ?? ($model['primary_key'] ?? 'id');
            $toColumn = $foreignKey ?? ($model['name'] ? $this->snakeCase($model['name']) . '_id' : null);
        } elseif (in_array($type, ['belongsToMany', 'morphToMany', 'morphedByMany'], true)) {
            $fromColumn = $foreignKey ?? ($model['primary_key'] ?? 'id');
            $toColumn = $localKey ?? ($relatedModel['primary_key'] ?? 'id');
        } elseif (in_array($type, ['hasOneThrough', 'hasManyThrough'], true)) {
            $fromColumn = $foreignKey ?? ($model['primary_key'] ?? 'id');
            $toColumn = $localKey ?? ($relatedModel['primary_key'] ?? 'id');
        } else {
            $fromColumn = $foreignKey ?? 'id';
            $toColumn = $localKey ?? 'id';
        }

        if (!$fromColumn || !$toColumn) {
            return null;
        }

        $entry = [
            'from_table' => $this->normalizeName($fromTable),
            'from_column' => $this->normalizeName($fromColumn),
            'to_table' => $this->normalizeName($toTable),
            'to_column' => $this->normalizeName($toColumn),
            'type' => $type,
            'source' => 'model',
            'sources' => ['model'],
            'source_file' => $model['file'] ?? null,
            'migration' => null,
            'model' => $model['name'] ?? $model['class'] ?? null,
            'model_file' => $model['file'] ?? null,
            'relation' => $method,
            'foreign_key' => $this->normalizeName($foreignKey ?? $fromColumn),
            'local_key' => $this->normalizeName($localKey ?? $toColumn),
            'database_constraint' => false,
            'eloquent_relation' => true,
            'status' => 'model_only',
        ];

        foreach (['pivot_table', 'foreign_pivot_key', 'related_pivot_key', 'through_table', 'morph_name'] as $extra) {
            if (!empty($relation[$extra])) {
                $entry[$extra] = $this->normalizeName($relation[$extra]);
            }
        }

        return $entry;
    }

    protected function mergeRelations(array $relations): array
    {
        $migrationEdges = [];
        $modelEdges = [];

        foreach ($relations as $relation) {
            if (($relation['source'] ?? null) === 'migration') {
                $edgeKey = $this->edgeKey($relation);
                if (!isset($migrationEdges[$edgeKey])) {
                    $migrationEdges[$edgeKey] = $relation;
                }
            } else {
                $modelEdges[] = $relation;
            }
        }

        $fkLookup = [];
        foreach ($migrationEdges as $edgeKey => $fk) {
            $fkLookup[$edgeKey] = $fk;
        }

        $results = [];
        $matchedModelKeys = [];

        foreach ($modelEdges as $modelRelation) {
            $edgeKey = $this->edgeKey($modelRelation);

            if (isset($migrationEdges[$edgeKey]) && !isset($matchedModelKeys[$edgeKey])) {
                $fk = $migrationEdges[$edgeKey];
                $matchedModelKeys[$edgeKey] = true;

                $merged = array_merge($fk, $modelRelation, [
                    'source' => 'matched',
                    'sources' => ['migration', 'model'],
                    'source_file' => $fk['source_file'] ?? $modelRelation['source_file'],
                    'migration' => $fk['migration'] ?? $fk['source_file'],
                    'on_delete' => $fk['on_delete'] ?? null,
                    'on_update' => $fk['on_update'] ?? null,
                    'database_constraint' => true,
                    'eloquent_relation' => true,
                    'status' => 'matched',
                ]);

                $results[] = $merged;
                continue;
            }

            $reverseKey = implode('|', [
                $this->normalizeName($modelRelation['to_table'] ?? ''),
                $this->normalizeName($modelRelation['to_column'] ?? ''),
                $this->normalizeName($modelRelation['from_table'] ?? ''),
                $this->normalizeName($modelRelation['from_column'] ?? ''),
            ]);

            if (isset($fkLookup[$reverseKey])) {
                $modelRelation['inverse_database_constraint'] = true;
                $modelRelation['inverse_migration'] = $fkLookup[$reverseKey]['migration'] ?? null;
            }

            $results[] = $modelRelation;
        }

        foreach ($migrationEdges as $edgeKey => $fk) {
            if (!isset($matchedModelKeys[$edgeKey])) {
                $results[] = $fk;
            }
        }

        $deduped = [];
        foreach ($results as $relation) {
            $uniqueKey = implode('|', [
                $this->edgeKey($relation),
                $relation['type'] ?? '',
                $relation['relation'] ?? '',
                $relation['status'] ?? '',
            ]);

            $deduped[$uniqueKey] = $relation;
        }

        return array_values($deduped);
    }

    protected function edgeKey(array $relation): string
    {
        return implode('|', [
            $this->normalizeName($relation['from_table'] ?? ''),
            $this->normalizeName($relation['from_column'] ?? ''),
            $this->normalizeName($relation['to_table'] ?? ''),
            $this->normalizeName($relation['to_column'] ?? ''),
        ]);
    }

    protected function classToTable(string $class): string
    {
        return Str::snake(Str::pluralStudly(class_basename($class)));
    }

    protected function snakeCase(string $value): string
    {
        return Str::snake($value);
    }

    protected function firstValue(array $data, array $keys): mixed
    {
        foreach ($keys as $key) {
            if (isset($data[$key]) && $data[$key] !== '') {
                return $data[$key];
            }
        }

        return null;
    }

    protected function normalizeName(mixed $value): string
    {
        return strtolower(trim(str_replace('`', '', (string) $value)));
    }
}

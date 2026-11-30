<?php

namespace KarthikGuggilapu\LaravelErd\Services;

class SchemaAnalyzer
{
    public function __construct(
        protected RegistryManager $registry,
        protected MigrationScanner $migrationScanner,
        protected ModelScanner $modelScanner,
        protected RelationScanner $relationScanner
    ) {
    }

    public function analyze(): array
    {
        $this->registry->initialize();

        $timestamp = now()->toIso8601String();

        $migrations = $this->migrationScanner->scan();
        $this->registry->put('migrations.json', [
            'version' => 1,
            'updated_at' => $timestamp,
            'migrations' => $migrations,
        ]);

        $models = $this->modelScanner->scan();
        $this->registry->put('models.json', [
            'version' => 1,
            'updated_at' => $timestamp,
            'models' => $models,
        ]);

        $relations = $this->relationScanner->scan($migrations, $models);
        $this->registry->put('relations.json', [
            'version' => 1,
            'updated_at' => $timestamp,
            'relations' => $relations,
        ]);

        $history = $this->buildHistory($migrations, $models, $relations);
        $this->registry->put('history.json', [
            'version' => 1,
            'updated_at' => $timestamp,
            'tables' => $history,
        ]);

        $this->registry->update('metadata.json', function (array $metadata) use ($timestamp): array {
            $metadata['version'] = $metadata['version'] ?? 1;
            $metadata['updated_at'] = $timestamp;

            return $metadata;
        });

        return [
            'migrations' => $migrations,
            'models' => $models,
            'relations' => $relations,
            'history' => $history,
        ];
    }

    public function buildHistory(
        array $migrations,
        array $models,
        array $relations
    ): array {
        $history = [];

        $ensureTable = function (string $tableName) use (&$history): string {
            $key = strtolower($tableName);

            if (!isset($history[$key])) {
                $history[$key] = [
                    'table' => $tableName,
                    'migrations' => [],
                    'models' => [],
                    'relations' => [],
                ];
            }

            return $key;
        };

        foreach ($migrations as $migration) {
            foreach ($migration['tables'] ?? [] as $table) {
                $tableName = $table['name'] ?? null;

                if (!$tableName) {
                    continue;
                }

                $key = $ensureTable($tableName);

                $history[$key]['migrations'][] = [
                    'file' => $migration['file'] ?? $migration['id'] ?? null,
                    'operation' => $table['operation'] ?? 'table',
                    'status' => $migration['status'] ?? 'unknown',
                    'batch' => $migration['batch'] ?? null,
                    'columns' => $table['columns'] ?? [],
                    'indexes' => $table['indexes'] ?? [],
                    'foreign_keys' => $table['foreign_keys'] ?? [],
                ];
            }
        }

        foreach ($models as $model) {
            $tableName = $model['table'] ?? null;

            if (!$tableName) {
                continue;
            }

            $key = $ensureTable($tableName);

            $history[$key]['models'][] = [
                'name' => $model['name'] ?? null,
                'class' => $model['class'] ?? null,
                'file' => $model['file'] ?? null,
                'primary_key' => $model['primary_key'] ?? 'id',
                'traits' => $model['traits'] ?? [],
                'fillable' => $model['fillable'] ?? [],
                'casts' => $model['casts'] ?? [],
                'relations' => $model['relations'] ?? [],
            ];
        }

        foreach ($relations as $relation) {
            $fromTable = $relation['from_table'] ?? null;
            $toTable = $relation['to_table'] ?? null;

            if ($fromTable) {
                $fromKey = $ensureTable($fromTable);
                $history[$fromKey]['relations'][] = $relation;
            }

            if ($toTable && strtolower($toTable) !== strtolower($fromTable ?? '')) {
                $toKey = $ensureTable($toTable);
                $history[$toKey]['relations'][] = $relation;
            }
        }

        foreach ($history as &$tableHistory) {
            $tableHistory['migrations'] = $this->uniqueHistoryItems($tableHistory['migrations']);
            $tableHistory['models'] = $this->uniqueHistoryItems($tableHistory['models']);
            $tableHistory['relations'] = $this->uniqueHistoryItems($tableHistory['relations']);
        }

        unset($tableHistory);

        return array_values($history);
    }

    protected function uniqueHistoryItems(array $items): array
    {
        $unique = [];

        foreach ($items as $item) {
            $key = md5((string) json_encode($item, JSON_UNESCAPED_SLASHES));
            $unique[$key] = $item;
        }

        return array_values($unique);
    }
}

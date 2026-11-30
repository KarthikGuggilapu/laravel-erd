<?php

namespace KarthikGuggilapu\LaravelErd\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use KarthikGuggilapu\LaravelErd\Services\RegistryManager;
use KarthikGuggilapu\LaravelErd\Services\SchemaAnalyzer;

class ErdController extends Controller
{
    public function index(RegistryManager $registry)
    {
        return view('erd::index', [
            'metadata' => $registry->get('metadata.json'),
            'migrations' => $registry->get('migrations.json'),
            'models' => $registry->get('models.json'),
            'relations' => $registry->get('relations.json'),
            'history' => $registry->get('history.json'),
            'layout' => $registry->get('layout.json'),
        ]);
    }

    public function refresh(SchemaAnalyzer $analyzer): JsonResponse
    {
        if (!config('erd.enabled')) {
            return response()->json([
                'success' => false,
                'message' => 'Laravel ERD is disabled.',
            ], 403);
        }

        $result = $analyzer->analyze();

        return response()->json([
            'success' => true,
            'message' => 'Schema analyzed successfully.',
            'migrations' => count($result['migrations']),
            'models' => count($result['models']),
            'relations' => count($result['relations']),
            'tables' => count($result['history']),
            'registry' => [
                'metadata' => app(RegistryManager::class)->get('metadata.json'),
                'migrations' => app(RegistryManager::class)->get('migrations.json'),
                'models' => app(RegistryManager::class)->get('models.json'),
                'relations' => app(RegistryManager::class)->get('relations.json'),
                'history' => app(RegistryManager::class)->get('history.json'),
                'layout' => app(RegistryManager::class)->get('layout.json'),
            ],
        ]);
    }

    public function saveLayout(
        Request $request,
        RegistryManager $registry
    ): JsonResponse {
        if (!config('erd.enabled')) {
            return response()->json([
                'success' => false,
                'message' => 'Laravel ERD is disabled.',
            ], 403);
        }

        $tables = $request->input('tables', []);
        $reset = (bool) $request->boolean('reset', false);

        if (!is_array($tables)) {
            return response()->json([
                'success' => false,
                'message' => 'Invalid layout payload.',
            ], 422);
        }

        $registry->initialize();

        $sanitized = [];

        if (!$reset) {
            foreach ($tables as $name => $coords) {
                if (!is_string($name) || !is_array($coords)) {
                    continue;
                }

                $key = strtolower(trim($name));

                if ($key === '' || !isset($coords['x'], $coords['y'])) {
                    continue;
                }

                $sanitized[$key] = [
                    'x' => round((float) $coords['x'], 2),
                    'y' => round((float) $coords['y'], 2),
                ];
            }
        }

        $payload = [
            'version' => 1,
            'updated_at' => now()->toIso8601String(),
            'tables' => $sanitized,
        ];

        $registry->put('layout.json', $payload);

        return response()->json([
            'success' => true,
            'layout' => $payload,
        ]);
    }
}

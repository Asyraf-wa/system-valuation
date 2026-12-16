<?php

declare(strict_types=1);

namespace SystemValuation\Model;

use JsonException;
use RuntimeException;

/** Reads model files from a directory (default: models/). */
final class ModelRepository
{
    /** Model used when the input names none. */
    public const DEFAULTS = ['ucp' => 'ucp-karner', 'fp' => 'fp-china', 'loc' => 'loc-nasa93'];

    /** @var array<string, Model> keyed by id */
    private array $models = [];

    public function __construct(string $dir)
    {
        foreach (glob(rtrim($dir, '/') . '/*.json') ?: [] as $file) {
            try {
                $doc = json_decode((string) file_get_contents($file), true, 64, JSON_THROW_ON_ERROR);
            } catch (JsonException $ex) {
                throw new RuntimeException("Model $file: invalid JSON: " . $ex->getMessage());
            }
            $model = Model::fromArray($doc, basename($file));
            $existing = $this->models[$model->id] ?? null;
            if ($existing === null || version_compare($model->version, $existing->version, '>')) {
                $this->models[$model->id] = $model;
            }
        }
    }

    public static function default(): self
    {
        return new self(dirname(__DIR__, 2) . '/models');
    }

    /** Latest version of a model id, or null. */
    public function get(string $id): ?Model
    {
        return $this->models[$id] ?? null;
    }

    public function defaultFor(string $method): ?Model
    {
        $id = self::DEFAULTS[$method] ?? null;
        return $id === null ? null : $this->get($id);
    }

    /** @return list<Model> */
    public function all(): array
    {
        return array_values($this->models);
    }
}

<?php

namespace App\Services;

use App\Models\UserProgress;
use Elastic\Elasticsearch\Client;
use Elastic\Elasticsearch\ClientBuilder;

class ElasticsearchService
{
    private Client $client;
    private string $index = 'user_progress';

    public function __construct()
    {
        $host = config('elasticsearch.host');
        $port = config('elasticsearch.port');

        $this->client = ClientBuilder::create()
            ->setHosts(["{$host}:{$port}"])
            ->build();
    }

    public function createIndex(bool $fresh = false): void
    {
        if ($fresh && $this->client->indices()->exists(['index' => $this->index])->asBool()) {
            $this->client->indices()->delete(['index' => $this->index]);
        }

        if (!$this->client->indices()->exists(['index' => $this->index])->asBool()) {
            $this->client->indices()->create([
                'index' => $this->index,
                'body' => [
                    'mappings' => [
                        'properties' => [
                            'user_id' => ['type' => 'integer'],
                            'user_name' => [
                                'type' => 'text',
                                'fields' => ['keyword' => ['type' => 'keyword']],
                            ],
                            'user_email' => [
                                'type' => 'text',
                                'fields' => ['keyword' => ['type' => 'keyword']],
                            ],
                            'license_id' => ['type' => 'integer'],
                            'course_name' => [
                                'type' => 'text',
                                'fields' => ['keyword' => ['type' => 'keyword']],
                            ],
                            'progress' => ['type' => 'integer'],
                            'status' => ['type' => 'keyword'],
                            'enrolled_at' => ['type' => 'date'],
                            'completed_at' => ['type' => 'date'],
                        ],
                    ],
                ],
            ]);
        }
    }

    public function indexDocument(UserProgress $record): void
    {
        $this->client->index([
            'index' => $this->index,
            'id' => (string) $record->id,
            'body' => [
                'user_id' => $record->user_id,
                'user_name' => $record->user_name,
                'user_email' => $record->user_email,
                'license_id' => $record->license_id,
                'course_name' => $record->course_name,
                'progress' => $record->progress,
                'status' => $record->status,
                'enrolled_at' => $record->enrolled_at,
                'completed_at' => $record->completed_at,
            ],
        ]);
    }

    public function deleteByQuery(string $field, mixed $value): void
    {
        $this->client->deleteByQuery([
            'index' => $this->index,
            'body' => [
                'query' => ['term' => [$field => $value]],
            ],
        ]);
    }

    public function updateByQuery(string $field, mixed $value, array $updates): void
    {
        $scriptParts = [];
        $params = [];
        foreach ($updates as $key => $val) {
            $scriptParts[] = "ctx._source.{$key} = params.{$key}";
            $params[$key] = $val;
        }

        $this->client->updateByQuery([
            'index' => $this->index,
            'body' => [
                'query' => ['term' => [$field => $value]],
                'script' => [
                    'source' => implode('; ', $scriptParts),
                    'params' => $params,
                ],
            ],
        ]);
    }

    public function search(array $filters, string $sortBy, string $sortDir, int $page, int $perPage): array
    {
        $must = [];

        // Only return rows with a license
        $must[] = ['exists' => ['field' => 'license_id']];

        if (!empty($filters['name'])) {
            $must[] = ['wildcard' => ['user_name' => ['value' => '*' . strtolower($filters['name']) . '*', 'case_insensitive' => true]]];
        }
        if (!empty($filters['email'])) {
            $must[] = ['wildcard' => ['user_email' => ['value' => '*' . strtolower($filters['email']) . '*', 'case_insensitive' => true]]];
        }
        if (!empty($filters['course_name'])) {
            $must[] = ['wildcard' => ['course_name' => ['value' => '*' . strtolower($filters['course_name']) . '*', 'case_insensitive' => true]]];
        }
        if (!empty($filters['status'])) {
            $must[] = ['term' => ['status' => $filters['status']]];
        }

        // Use .keyword sub-field for sorting text fields
        $textFields = ['user_name', 'user_email', 'course_name'];
        $sortField = in_array($sortBy, $textFields) ? "{$sortBy}.keyword" : $sortBy;

        $from = ($page - 1) * $perPage;

        $response = $this->client->search([
            'index' => $this->index,
            'body' => [
                'query' => ['bool' => ['must' => $must]],
                'sort' => [$sortField => ['order' => $sortDir]],
                'from' => $from,
                'size' => $perPage,
            ],
        ]);

        $hits = $response['hits']['hits'] ?? [];
        $total = $response['hits']['total']['value'] ?? 0;

        $data = array_map(fn ($hit) => $hit['_source'], $hits);

        return [
            'data' => $data,
            'total' => $total,
        ];
    }
}

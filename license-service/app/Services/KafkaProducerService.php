<?php

namespace App\Services;

use Junges\Kafka\Facades\Kafka;
use Junges\Kafka\Message\Message;

class KafkaProducerService
{
    public function publish(string $topic, string $eventType, array $data): void
    {
        $message = new Message(
            body: [
                'event_type' => $eventType,
                'data' => $data,
                'occurred_at' => now()->toIso8601String(),
            ]
        );

        Kafka::publish()
            ->onTopic($topic)
            ->withMessage($message)
            ->withKafkaKey((string) ($data['user_id'] ?? $data['id'] ?? ''))
            ->send();
    }
}

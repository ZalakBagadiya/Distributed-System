<?php

namespace App\Console\Commands;

use App\Services\EventHandlerService;
use Illuminate\Console\Command;
use Junges\Kafka\Facades\Kafka;

class ConsumeKafkaEvents extends Command
{
    protected $signature = 'kafka:consume';
    protected $description = 'Consume user and license events from Kafka';

    public function handle(EventHandlerService $handler): int
    {
        $this->info('Starting Kafka consumer...');

        $consumer = Kafka::consumer(['user-events', 'license-events'])
            ->withBrokers(config('kafka.brokers'))
            ->withConsumerGroupId('aggregator-service')
            ->withAutoCommit()
            ->withHandler(function ($message) use ($handler) {
                $body = $message->getBody();
                $eventType = $body['event_type'] ?? null;
                $data = $body['data'] ?? [];

                $this->line("Received: {$eventType}");

                try {
                    if ($eventType) {
                        $handler->handle($eventType, $data);
                        $this->line("Handled: {$eventType}");
                    }
                } catch (\Throwable $e) {
                    $this->error("Error handling {$eventType}: {$e->getMessage()}");
                }
            })
            ->build();

        $consumer->consume();

        return self::SUCCESS;
    }
}

<?php

namespace App\Observers;

use App\Models\License;
use App\Services\KafkaProducerService;

class LicenseObserver
{
    public function __construct(private KafkaProducerService $producer) {}

    public function created(License $license): void
    {
        $this->producer->publish('license-events', 'LicenseCreated', $license->toArray());
    }

    public function updated(License $license): void
    {
        if ($license->wasChanged('progress')) {
            $this->producer->publish('license-events', 'LicenseProgressChanged', [
                'id' => $license->id,
                'user_id' => $license->user_id,
                'progress' => $license->progress,
                'previous_progress' => $license->getOriginal('progress'),
            ]);
        }

        if ($license->wasChanged('status')) {
            $this->producer->publish('license-events', 'LicenseStatusChanged', [
                'id' => $license->id,
                'user_id' => $license->user_id,
                'status' => $license->status,
                'previous_status' => $license->getOriginal('status'),
                'completed_at' => $license->completed_at,
            ]);
        }

        $this->producer->publish('license-events', 'LicenseUpdated', $license->toArray());
    }

    public function deleted(License $license): void
    {
        $this->producer->publish('license-events', 'LicenseDeleted', [
            'id' => $license->id,
            'user_id' => $license->user_id,
        ]);
    }
}

<?php

namespace App\Analytics;

final class AnalyticsConfig
{
    private ?string $measurementId;
    private ?string $gtmContainerId;

    public function __construct(?string $measurementId = null, ?string $gtmContainerId = null)
    {
        $this->measurementId = $measurementId ?? $_ENV['GA_MEASUREMENT_ID'] ?? $_SERVER['GA_MEASUREMENT_ID'] ?? null;
        $this->gtmContainerId = $gtmContainerId ?? $_ENV['GTM_CONTAINER_ID'] ?? $_SERVER['GTM_CONTAINER_ID'] ?? null;
    }

    public function getMeasurementId(): string
    {
        return (string) ($this->measurementId ?? '');
    }

    public function getGtmContainerId(): string
    {
        return (string) ($this->gtmContainerId ?? '');
    }

    public function hasMeasurementId(): bool
    {
        return '' !== trim($this->getMeasurementId());
    }

    public function hasGtmContainerId(): bool
    {
        return '' !== trim($this->getGtmContainerId());
    }
}

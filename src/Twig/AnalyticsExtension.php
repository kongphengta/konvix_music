<?php

namespace App\Twig;

use App\Analytics\AnalyticsConfig;
use Twig\Extension\AbstractExtension;
use Twig\TwigFunction;

final class AnalyticsExtension extends AbstractExtension
{
    public function __construct(
        private readonly AnalyticsConfig $analyticsConfig,
    ) {
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('analytics_measurement_id', fn (): string => $this->analyticsConfig->getMeasurementId()),
            new TwigFunction('analytics_gtm_container_id', fn (): string => $this->analyticsConfig->getGtmContainerId()),
            new TwigFunction('analytics_enabled', fn (): bool => $this->analyticsConfig->hasMeasurementId() || $this->analyticsConfig->hasGtmContainerId()),
        ];
    }
}

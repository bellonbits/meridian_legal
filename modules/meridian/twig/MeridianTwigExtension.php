<?php

namespace modules\meridian\twig;

use craft\helpers\App;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

class MeridianTwigExtension extends AbstractExtension
{
    public function getFunctions(): array
    {
        return [
            new TwigFunction('ga4MeasurementId', [$this, 'getGa4MeasurementId']),
            new TwigFunction('gtmContainerId', [$this, 'getGtmContainerId']),
            new TwigFunction('googleMapsApiKey', [$this, 'getGoogleMapsApiKey']),
            new TwigFunction('formRenderTimestamp', static fn(): int => time()),
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('readingTime', [$this, 'calculateReadingTime']),
        ];
    }

    public function getGa4MeasurementId(): string
    {
        return trim((string) App::env('GA4_MEASUREMENT_ID'));
    }

    public function getGtmContainerId(): string
    {
        return trim((string) App::env('GTM_CONTAINER_ID'));
    }

    public function getGoogleMapsApiKey(): string
    {
        return trim((string) App::env('GOOGLE_MAPS_API_KEY'));
    }

    public function calculateReadingTime(?string $content, int $wordsPerMinute = 220): int
    {
        if ($content === null || trim($content) === '') {
            return 1;
        }

        $plainText = strip_tags($content);
        $wordCount = str_word_count($plainText);

        return max(1, (int) ceil($wordCount / max(100, $wordsPerMinute)));
    }
}

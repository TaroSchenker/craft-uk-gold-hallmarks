<?php

declare(strict_types=1);

namespace londongoldexchange\ukgoldhallmarks\twig;

use craft\helpers\Template;
use londongoldexchange\ukgoldhallmarks\services\GoldReferenceService;
use Twig\Extension\AbstractExtension;
use Twig\Markup;
use Twig\TwigFunction;

/**
 * Registers convenience Twig functions backed by the offline GoldReferenceService.
 */
class GoldReferenceTwigExtension extends AbstractExtension
{
    private GoldReferenceService $service;

    public function __construct(?GoldReferenceService $service = null)
    {
        $this->service = $service ?? new GoldReferenceService();
    }

    public function getFunctions(): array
    {
        return [
            new TwigFunction('ukGoldHallmarks', [$this, 'renderWidget']),
            new TwigFunction('ukGoldHallmark', [$this, 'lookupHallmark']),
            new TwigFunction('ukGoldAssayOffices', [$this, 'getAssayOffices']),
            new TwigFunction('ukGoldScrapValue', [$this, 'calculateScrap']),
            new TwigFunction('ukGoldCoins', [$this, 'getCoins']),
        ];
    }

    /**
     * @param array<string, mixed> $options
     */
    public function renderWidget(array $options = []): Markup
    {
        $html = $this->service->renderHtml($options);

        if (class_exists(Template::class)) {
            return Template::raw($html);
        }

        return new Markup($html, 'UTF-8');
    }

    /**
     * @return array<string, mixed>|null
     */
    public function lookupHallmark(string $query): ?array
    {
        return $this->service->lookupHallmark($query);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getAssayOffices(): array
    {
        return $this->service->getAssayOffices();
    }

    /**
     * @return array<string, mixed>|null
     */
    public function calculateScrap(string $carat, float $weight, string $unit = 'g', float $pricePerGram = 90.0): ?array
    {
        return $this->service->calculateScrap($carat, $weight, $unit, $pricePerGram);
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    public function getCoins(): array
    {
        return $this->service->getCoins();
    }
}

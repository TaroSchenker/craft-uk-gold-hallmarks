<?php

declare(strict_types=1);

namespace londongoldexchange\ukgoldhallmarks\variables;

use craft\helpers\Template;
use londongoldexchange\ukgoldhallmarks\services\GoldReferenceService;
use Twig\Markup;

/**
 * Twig variable exposed as `craft.ukGoldHallmarks`.
 *
 * Example usage:
 *   {{ craft.ukGoldHallmarks.render() }}
 *   {% set mark = craft.ukGoldHallmarks.hallmark('750') %}
 *   {% set offices = craft.ukGoldHallmarks.assayOffices() %}
 *   {% set quote = craft.ukGoldHallmarks.calculateScrap('18ct', 12.5, 'g', 90) %}
 *   {% set coins = craft.ukGoldHallmarks.coins() %}
 */
class GoldReferenceVariable
{
    private GoldReferenceService $service;

    public function __construct(?GoldReferenceService $service = null)
    {
        $this->service = $service ?? new GoldReferenceService();
    }

    /**
     * Decode a UK statutory, bullion, comparison, or historic gold hallmark stamp.
     *
     * @return array<string, mixed>|null
     */
    public function hallmark(string $query): ?array
    {
        return $this->service->lookupHallmark($query);
    }

    /**
     * Return all bundled gold hallmark definitions in canonical order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function hallmarks(): array
    {
        return $this->service->getHallmarks();
    }

    /**
     * Return all four statutory UK Assay Offices (London, Birmingham, Sheffield, Edinburgh).
     *
     * @return array<int, array<string, mixed>>
     */
    public function assayOffices(): array
    {
        return $this->service->getAssayOffices();
    }

    /**
     * Calculate deterministic scrap gold melt value and indicative UK dealer payout range (75%–84%)
     * from a caller-supplied 24ct GBP price per gram.
     *
     * @return array<string, mixed>|null
     */
    public function calculateScrap(string $carat, float $weight, string $unit = 'g', float $pricePerGram = 90.0): ?array
    {
        return $this->service->calculateScrap($carat, $weight, $unit, $pricePerGram);
    }

    /**
     * Return all bundled Royal Mint and bullion gold coin physical specifications.
     *
     * @return array<int, array<string, mixed>>
     */
    public function coins(): array
    {
        return $this->service->getCoins();
    }

    /**
     * Calculate melt value for one or more gold coins using a caller-supplied GBP spot price per gram.
     *
     * @return array<string, mixed>|null
     */
    public function calculateCoin(string $slug, float $pricePerGram, int $quantity = 1): ?array
    {
        return $this->service->calculateCoin($slug, $pricePerGram, $quantity);
    }

    /**
     * Render the self-contained offline UK Gold Hallmark & Scrap Calculator widget.
     *
     * @param array{
     *     title?: string,
     *     theme?: string,
     *     tab?: string,
     *     carat?: string,
     *     showTitle?: bool
     * } $options
     */
    public function render(array $options = []): Markup
    {
        $html = $this->service->renderHtml($options);

        if (class_exists(Template::class)) {
            return Template::raw($html);
        }

        return new Markup($html, 'UTF-8');
    }
}

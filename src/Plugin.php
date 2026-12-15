<?php

declare(strict_types=1);

namespace londongoldexchange\ukgoldhallmarks;

use Craft;
use craft\base\Plugin as BasePlugin;
use craft\web\twig\variables\CraftVariable;
use londongoldexchange\ukgoldhallmarks\twig\GoldReferenceTwigExtension;
use londongoldexchange\ukgoldhallmarks\variables\GoldReferenceVariable;
use yii\base\Event;

/**
 * UK Gold Hallmarks & Scrap Calculator plugin for Craft CMS 4 & 5.
 *
 * Registers the `craft.ukGoldHallmarks` Twig variable (.hallmark('750'),
 * .hallmarks(), .assayOffices(), .calculateScrap('18ct', 12.5, 'g', 90),
 * .coins(), .render()) and companion Twig functions backed by a bundled
 * offline UK Hallmarking Act 1973 reference dataset.
 */
class Plugin extends BasePlugin
{
    public string $schemaVersion = '1.0.0';

    public bool $hasCpSettings = false;

    public bool $hasCpSection = false;

    public function init(): void
    {
        parent::init();

        Event::on(
            CraftVariable::class,
            CraftVariable::EVENT_INIT,
            static function (Event $event): void {
                /** @var CraftVariable $variable */
                $variable = $event->sender;
                $variable->set('ukGoldHallmarks', GoldReferenceVariable::class);
            }
        );

        Craft::$app->view->registerTwigExtension(new GoldReferenceTwigExtension());
    }
}

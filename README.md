# UK Gold Hallmarks & Scrap Calculator for Craft CMS

A 100% offline Craft CMS 4 & 5 plugin bundling statutory UK Hallmarking Act 1973 gold fineness tables, all four UK Assay Offices, Royal Mint coin specifications, and caller-supplied-spot scrap gold math as a Twig variable (`craft.ukGoldHallmarks`), companion Twig functions, and a self-contained widget.

## Requirements

- Craft CMS `^4.0` or `^5.0`
- PHP `>= 8.0.2`

## Installation

```bash
composer require londongoldexchange/craft-uk-gold-hallmarks
php craft plugin/install uk-gold-hallmarks
```

## Twig Usage

### Render the Interactive Offline Widget

```twig
{{ craft.ukGoldHallmarks.render() }}

{# Customise theme, starting tab, default carat, or heading #}
{{ craft.ukGoldHallmarks.render({
    theme: 'cream',
    tab: 'hallmarks',
    carat: '18ct',
    title: 'UK Gold Hallmark & Scrap Calculator'
}) }}
```

### Server-Side Reference Helpers

```twig
{% set mark = craft.ukGoldHallmarks.hallmark('750') %}
{# mark.carat == '18ct', mark.purityPercent == 75.0, mark.ukLegalStandard == true #}

{% set offices = craft.ukGoldHallmarks.assayOffices() %}
{# London (Leopard's Head, 1327), Birmingham (Anchor, 1773), Sheffield (York Rose, 1773), Edinburgh (Castle, 1457) #}

{% set scrap = craft.ukGoldHallmarks.calculateScrap('18ct', 12.5, 'g', 90) %}
{# scrap.meltValueGbp == 843.75, scrap.pureGoldGrams == 9.375, scrap.typicalDealerPayoutRangeGbp.min == 632.81 #}

{% set coins = craft.ukGoldHallmarks.coins() %}
```

## Offline & Privacy Guarantees

- Zero external network calls, zero third-party spot feeds, zero CDNs, and zero unsolicited frontend credit links.
- All UK statutory fineness tables (`375`, `585`, `750`, `916`, `990`, `999`, `999.9`), comparison/historic marks (`417`, `333`, `625`), Assay Office records, and Royal Mint coin weights are bundled locally in `src/data/gold-reference.json`.

## Maintainer & Links

Maintained by [London Gold Exchange](https://londongoldexchange.co.uk/) (operated by Known by One, LLC — `contact@londongoldexchange.co.uk`), an independent UK gold reference and comparison site. London Gold Exchange is not a gold buyer, jeweller, dealer, or FCA-authorised firm.

- [UK Scrap Gold Calculator](https://londongoldexchange.co.uk/scrap-gold-calculator)
- [UK Gold Hallmarks Guide](https://londongoldexchange.co.uk/blog/gold-hallmarks-uk-guide)
- [Developer Documentation](https://londongoldexchange.co.uk/developers)

## Licence

MIT — see [LICENSE](LICENSE).

<?php

declare(strict_types=1);

namespace londongoldexchange\ukgoldhallmarks\services;

/**
 * Pure-PHP offline UK Hallmarking Act 1973 decoder, Royal Mint coin reference,
 * caller-supplied-spot scrap gold calculator, and self-contained widget renderer.
 */
class GoldReferenceService
{
    public const TROY_OUNCE_GRAMS = 31.1035;
    public const PENNYWEIGHT_GRAMS = 1.555175;
    public const TOLA_GRAMS = 11.6638;
    public const TYPICAL_PAYOUT_MIN = 0.75;
    public const TYPICAL_PAYOUT_MAX = 0.84;

    private static bool $assetsEmitted = false;

    /** @var array<string, mixed>|null */
    private static ?array $catalogCache = null;

    /**
     * Reset inline asset emission state (useful between independent render passes).
     */
    public static function resetAssetState(): void
    {
        self::$assetsEmitted = false;
    }

    /**
     * Load the complete bundled offline UK gold reference catalog.
     *
     * @return array<string, mixed>
     */
    public function getCatalog(): array
    {
        if (self::$catalogCache !== null) {
            return self::$catalogCache;
        }

        $path = dirname(__DIR__) . '/data/gold-reference.json';
        if (!is_file($path) || !is_readable($path)) {
            self::$catalogCache = [];
            return self::$catalogCache;
        }

        $raw = file_get_contents($path);
        $decoded = is_string($raw) ? json_decode($raw, true) : null;
        self::$catalogCache = is_array($decoded) ? $decoded : [];

        return self::$catalogCache;
    }

    /**
     * Look up a UK statutory, bullion, comparison, or historic gold hallmark stamp.
     *
     * @return array<string, mixed>|null
     */
    public function lookupHallmark(string $query): ?array
    {
        $cleaned = strtolower(preg_replace('/\s+/', '', trim($query)) ?? '');
        if ($cleaned === '') {
            return null;
        }

        $catalog = $this->getCatalog();
        $hallmarks = $catalog['hallmarks'] ?? [];

        $numeric = preg_replace('/[^0-9.]/', '', $cleaned) ?? '';
        if ($numeric !== '' && isset($hallmarks[$numeric]) && is_array($hallmarks[$numeric])) {
            return $this->formatHallmark($query, $hallmarks[$numeric], $catalog);
        }

        $aliases = [
            '9' => '375', '9ct' => '375', '9k' => '375', '9kt' => '375',
            '14' => '585', '14ct' => '585', '14k' => '585', '14kt' => '585',
            '18' => '750', '18ct' => '750', '18k' => '750', '18kt' => '750',
            '22' => '916', '22ct' => '916', '22k' => '916', '22kt' => '916', '916.7' => '916',
            '24' => '999', '24ct' => '999', '24k' => '999', '24kt' => '999',
            '10' => '417', '10ct' => '417', '10k' => '417', '10kt' => '417',
            '8' => '333', '8ct' => '333', '8k' => '333', '8kt' => '333',
            '15' => '625', '15ct' => '625', '15k' => '625', '15kt' => '625',
        ];

        if (isset($aliases[$cleaned])) {
            $code = $aliases[$cleaned];
            if (isset($hallmarks[$code]) && is_array($hallmarks[$code])) {
                return $this->formatHallmark($query, $hallmarks[$code], $catalog);
            }
        }

        return null;
    }

    /**
     * Return all bundled hallmark specifications in canonical order.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getHallmarks(): array
    {
        $catalog = $this->getCatalog();
        $order = $catalog['hallmarkOrder'] ?? [];
        $hallmarks = $catalog['hallmarks'] ?? [];
        $list = [];

        foreach ($order as $code) {
            if (isset($hallmarks[$code]) && is_array($hallmarks[$code])) {
                $list[] = $hallmarks[$code];
            }
        }

        return $list;
    }

    /**
     * Return all four statutory UK Assay Offices.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getAssayOffices(): array
    {
        $catalog = $this->getCatalog();
        $offices = $catalog['assayOffices'] ?? [];

        return is_array($offices) ? $offices : [];
    }

    /**
     * Return all bundled Royal Mint and bullion gold coin physical specifications.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getCoins(): array
    {
        $catalog = $this->getCatalog();
        $coins = $catalog['coins'] ?? [];

        return is_array($coins) ? $coins : [];
    }

    /**
     * Deterministic caller-supplied-spot UK scrap gold valuation.
     *
     * @return array<string, mixed>|null
     */
    public function calculateScrap(string $carat, float $weight, string $unit = 'g', float $pricePerGram = 90.0): ?array
    {
        if (!is_finite($weight) || !is_finite($pricePerGram) || $weight <= 0.0 || $pricePerGram <= 0.0) {
            return null;
        }

        $caratKey = $this->normalizeCarat($carat);
        $unitKey = $this->normalizeUnit($unit);
        if ($caratKey === null || $unitKey === null) {
            return null;
        }

        $catalog = $this->getCatalog();
        $spec = $catalog['carats'][$caratKey] ?? null;
        if (!is_array($spec)) {
            return null;
        }

        $gramsPerUnit = match ($unitKey) {
            'oz' => self::TROY_OUNCE_GRAMS,
            'dwt' => self::PENNYWEIGHT_GRAMS,
            'tola' => self::TOLA_GRAMS,
            default => 1.0,
        };

        $purity = (float)$spec['purity'];
        $weightGrams = $weight * $gramsPerUnit;
        $pureGoldGrams = $weightGrams * $purity;
        $rawMelt = $pureGoldGrams * $pricePerGram;

        return [
            'carat' => (string)$spec['carat'],
            'fineness' => (string)$spec['fineness'],
            'purity' => $purity,
            'purityPercent' => (float)$spec['purityPercent'],
            'inputWeight' => $weight,
            'inputUnit' => $unitKey,
            'weightGrams' => round($weightGrams, 4),
            'pureGoldGrams' => round($pureGoldGrams, 4),
            'spotPerGramGbp' => round($pricePerGram, 2),
            'caratPerGramGbp' => round($pricePerGram * $purity, 2),
            'meltValueGbp' => round($rawMelt, 2),
            'typicalDealerPayoutRangeGbp' => [
                'min' => round($rawMelt * self::TYPICAL_PAYOUT_MIN, 2),
                'max' => round($rawMelt * self::TYPICAL_PAYOUT_MAX, 2),
                'minPercent' => 75,
                'maxPercent' => 84,
            ],
        ];
    }

    /**
     * Calculate coin pure-gold melt value from a caller-supplied GBP spot price per gram.
     *
     * @return array<string, mixed>|null
     */
    public function calculateCoin(string $slug, float $pricePerGram, int $quantity = 1): ?array
    {
        if (!is_finite($pricePerGram) || $pricePerGram <= 0.0 || $quantity < 1) {
            return null;
        }

        $target = strtolower(trim($slug));
        foreach ($this->getCoins() as $coin) {
            if (strtolower((string)($coin['slug'] ?? '')) === $target) {
                $totalPure = (float)$coin['pureGoldGrams'] * $quantity;
                $totalGross = (float)$coin['grossWeightGrams'] * $quantity;
                return [
                    'slug' => (string)$coin['slug'],
                    'name' => (string)$coin['name'],
                    'carat' => (string)$coin['carat'],
                    'quantity' => $quantity,
                    'pureGoldGrams' => round($totalPure, 4),
                    'grossWeightGrams' => round($totalGross, 4),
                    'spotPerGramGbp' => round($pricePerGram, 2),
                    'meltValueGbp' => round($totalPure * $pricePerGram, 2),
                ];
            }
        }

        return null;
    }

    /**
     * Render a self-contained, 100% offline UK Gold Hallmark & Scrap Calculator widget.
     *
     * @param array{
     *     title?: string,
     *     theme?: string,
     *     tab?: string,
     *     carat?: string,
     *     showTitle?: bool
     * } $options
     */
    public function renderHtml(array $options = []): string
    {
        $catalog = $this->getCatalog();
        if (empty($catalog['carats'])) {
            return '';
        }

        $title = isset($options['title']) && is_string($options['title']) && trim($options['title']) !== ''
            ? trim($options['title'])
            : 'UK Gold Hallmark & Scrap Calculator';

        $theme = isset($options['theme']) && strtolower((string)$options['theme']) === 'charcoal'
            ? 'charcoal'
            : 'cream';

        $tab = isset($options['tab']) && is_string($options['tab'])
            ? strtolower(trim($options['tab']))
            : 'scrap';
        if (!in_array($tab, ['scrap', 'hallmarks', 'coins'], true)) {
            $tab = 'scrap';
        }

        $carat = isset($options['carat']) && is_string($options['carat'])
            ? strtolower(trim($options['carat']))
            : '18ct';
        if (!isset($catalog['carats'][$carat])) {
            $carat = '18ct';
        }

        $showTitle = !isset($options['showTitle']) || (bool)$options['showTitle'];
        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $rowsHtml = '';
        foreach (($catalog['caratOrder'] ?? []) as $ck) {
            if (!isset($catalog['carats'][$ck])) {
                continue;
            }
            $c = $catalog['carats'][$ck];
            $rowsHtml .= sprintf(
                '<tr><td><strong>%s</strong></td><td>%s</td><td>%s%%</td><td>%s</td></tr>',
                $esc((string)$c['carat']),
                $esc((string)$c['fineness']),
                $esc((string)$c['purityPercent']),
                $esc((string)$c['ukPrevalence'])
            );
        }

        $fallbackHtml = '<div class="lge-c-panel">'
            . '<h4 class="lge-c-panel-title">UK Statutory Gold Fineness Standards (Hallmarking Act 1973)</h4>'
            . '<p class="lge-c-body">Gold items weighing 1 g or more sold in the UK require three compulsory marks in an elongated octagon surround: Sponsor mark, Millesimal fineness mark, and Assay Office town mark.</p>'
            . '<div class="lge-c-table-wrap"><table class="lge-c-table"><thead><tr><th>Carat</th><th>Mark</th><th>Purity</th><th>Context</th></tr></thead><tbody>'
            . $rowsHtml . '</tbody></table></div></div>';

        $headerHtml = $showTitle
            ? sprintf(
                '<header class="lge-c-header"><h3 class="lge-c-title">%s</h3>'
                . '<p class="lge-c-intro">Offline UK Hallmarking Act 1973 decoder, four UK Assay Offices, Royal Mint coin specs, and caller-supplied-spot scrap gold math.</p></header>',
                $esc($title)
            )
            : '';

        $prefix = '';
        if (!self::$assetsEmitted) {
            self::$assetsEmitted = true;
            $catalogJson = json_encode(
                $catalog,
                JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE
            ) ?: '{}';
            $prefix = $this->inlineStyleAndScript($catalogJson);
        }

        return $prefix . sprintf(
            '<section class="lge-c-widget lge-c-%s" data-lge-craft="1" data-tab="%s" data-carat="%s" aria-label="%s">'
            . '<div class="lge-c-surface">%s<div class="lge-c-app" data-lge-c-app>%s</div>'
            . '<p class="lge-c-disclaimer">Indicative offline reference using your entered GBP spot price and UK Hallmarking Act 1973 fineness tables. Typical UK scrap jewellery dealer payouts range from 75%% to 84%% of melt value; zero external spot feeds or purchase offers.</p>'
            . '</div></section>',
            $esc($theme),
            $esc($tab),
            $esc($carat),
            $esc($title),
            $headerHtml,
            $fallbackHtml
        );
    }

    /**
     * @param array<string, mixed> $entry
     * @param array<string, mixed> $catalog
     * @return array<string, mixed>
     */
    private function formatHallmark(string $query, array $entry, array $catalog): array
    {
        return [
            'query' => trim($query),
            'fineness' => (string)$entry['fineness'],
            'carat' => (string)$entry['carat'],
            'caratLabel' => (string)$entry['caratLabel'],
            'purity' => (float)$entry['purity'],
            'purityPercent' => (float)$entry['purityPercent'],
            'ukLegalStandard' => (bool)$entry['ukLegalStandard'],
            'category' => (string)$entry['category'],
            'notes' => (string)$entry['notes'],
            'typicalUses' => is_array($entry['typicalUses'] ?? null) ? $entry['typicalUses'] : [],
            'ukHallmarkingLaw' => $catalog['ukHallmarkingLaw'] ?? [],
            'ukAssayOffices' => $catalog['assayOffices'] ?? [],
        ];
    }

    private function normalizeCarat(string $raw): ?string
    {
        $cleaned = strtolower(preg_replace('/\s+/', '', trim($raw)) ?? '');
        $cleaned = preg_replace('/(karats?|carats?|kt|ct|k)$/', '', $cleaned) ?? '';

        return match ($cleaned) {
            '9', '375' => '9ct',
            '14', '585' => '14ct',
            '18', '750' => '18ct',
            '22', '916', '916.7' => '22ct',
            '24', '999', '999.9' => '24ct',
            default => null,
        };
    }

    private function normalizeUnit(string $raw): ?string
    {
        $cleaned = strtolower(trim($raw));

        return match ($cleaned) {
            '', 'g', 'gram', 'grams' => 'g',
            'oz', 'ozt', 'oz t', 'ounce', 'ounces', 'troy oz', 'toz' => 'oz',
            'dwt', 'pennyweight', 'pennyweights' => 'dwt',
            'tola', 'tolas' => 'tola',
            default => null,
        };
    }

    private function inlineStyleAndScript(string $catalogJson): string
    {
        return '<script type="application/json" id="lge-craft-gold-reference">' . $catalogJson . '</script>'
            . <<<'HTML'
<style>
.lge-c-widget{--c-bg:#fafaf9;--c-surface:#ffffff;--c-ink:#292524;--c-body:#44403c;--c-muted:#78716c;--c-rule:#d6d3d1;--c-soft:#e7e5e4;--c-gold:#d97706;--c-gold-deep:#b45309;--c-gold-ink:#92400e;--c-tint:#fef3c7;--c-glow:#fffbeb;--c-ok-bg:#f0fdf4;--c-ok-bd:#bbf7d0;--c-ok-ink:#166534;--c-err-bg:#fef2f2;--c-err-bd:#fecaca;--c-err-ink:#991b1b;box-sizing:border-box;color:var(--c-ink);font-family:"Inter",-apple-system,BlinkMacSystemFont,"Segoe UI",Roboto,sans-serif;font-size:15px;line-height:1.55;max-width:46rem;width:100%}
.lge-c-widget *,.lge-c-widget *::before,.lge-c-widget *::after{box-sizing:border-box}
.lge-c-charcoal{--c-bg:#1c1917;--c-surface:#292524;--c-ink:#fafaf9;--c-body:#d6d3d1;--c-muted:#a8a29e;--c-rule:#44403c;--c-soft:#36322f;--c-gold:#f59e0b;--c-gold-deep:#d97706;--c-gold-ink:#fde68a;--c-tint:rgba(217,119,6,.24);--c-glow:rgba(217,119,6,.14);--c-ok-bg:rgba(22,101,52,.28);--c-ok-bd:rgba(74,222,128,.35);--c-ok-ink:#bbf7d0;--c-err-bg:rgba(153,27,27,.28);--c-err-bd:rgba(248,113,113,.35);--c-err-ink:#fecaca}
.lge-c-surface{background:var(--c-bg);color:var(--c-ink);border:1px solid var(--c-rule);border-top:3px solid var(--c-gold);border-radius:10px;padding:18px 20px}
.lge-c-header{margin-bottom:12px}
.lge-c-title,.lge-c-panel-title{font-family:"Playfair Display",Georgia,"Times New Roman",serif;font-weight:700;line-height:1.2;margin:0;color:var(--c-ink)}
.lge-c-title{font-size:1.3rem}
.lge-c-panel-title{font-size:1rem;margin-bottom:6px}
.lge-c-intro{margin:4px 0 0;font-size:.86rem;color:var(--c-body)}
.lge-c-app{border-top:1px solid var(--c-soft);padding-top:12px}
.lge-c-bar{display:flex;flex-wrap:wrap;gap:6px;margin-bottom:10px}
.lge-c-tab,.lge-c-chip{appearance:none;background:var(--c-surface);color:var(--c-body);border:1px solid var(--c-rule);border-radius:6px;padding:6px 12px;font:inherit;font-size:.82rem;font-weight:600;cursor:pointer}
.lge-c-chip{border-radius:999px;padding:5px 11px}
.lge-c-tab:hover,.lge-c-chip:hover{border-color:var(--c-gold);color:var(--c-ink)}
.lge-c-tab[aria-selected="true"]{background:var(--c-tint);border-color:var(--c-gold);color:var(--c-gold-ink)}
.lge-c-chip[aria-pressed="true"]{background:var(--c-gold);border-color:var(--c-gold-deep);color:#fff}
.lge-c-tab:focus-visible,.lge-c-chip:focus-visible,.lge-c-input:focus-visible,.lge-c-select:focus-visible{outline:2px solid var(--c-gold);outline-offset:2px}
.lge-c-grid{display:grid;grid-template-columns:repeat(auto-fit,minmax(145px,1fr));gap:10px;align-items:end;margin-bottom:12px}
.lge-c-field{display:flex;flex-direction:column;gap:4px}
.lge-c-label{font-size:.75rem;font-weight:600;color:var(--c-body)}
.lge-c-input,.lge-c-select{width:100%;min-height:38px;padding:6px 10px;border-radius:6px;border:1px solid var(--c-rule);background:var(--c-surface);color:var(--c-ink);font:inherit;font-size:.88rem}
.lge-c-metrics{display:grid;grid-template-columns:repeat(auto-fit,minmax(190px,1fr));gap:9px;margin-bottom:10px}
.lge-c-metric{padding:10px 12px;background:var(--c-surface);border:1px solid var(--c-soft);border-radius:8px;display:flex;flex-direction:column;gap:2px}
.lge-c-metric.is-primary{background:var(--c-glow);border-color:var(--c-gold)}
.lge-c-metric-label{font-size:.7rem;font-weight:700;text-transform:uppercase;letter-spacing:.05em;color:var(--c-muted)}
.lge-c-metric-val{font-family:"Playfair Display",Georgia,"Times New Roman",serif;font-size:1.2rem;font-weight:700;color:var(--c-ink);line-height:1.2}
.lge-c-metric.is-primary .lge-c-metric-val{color:var(--c-gold-ink)}
.lge-c-metric-sub{font-size:.73rem;color:var(--c-muted)}
.lge-c-panel{padding:12px 14px;background:var(--c-surface);border:1px solid var(--c-soft);border-radius:8px;margin-bottom:10px}
.lge-c-badge{display:inline-block;padding:2px 9px;border-radius:999px;font-size:.72rem;font-weight:700;margin-bottom:6px}
.lge-c-badge-ok{background:var(--c-ok-bg);border:1px solid var(--c-ok-bd);color:var(--c-ok-ink)}
.lge-c-badge-warn{background:var(--c-err-bg);border:1px solid var(--c-err-bd);color:var(--c-err-ink)}
.lge-c-body{margin:4px 0;font-size:.84rem;color:var(--c-body)}
.lge-c-list{margin:6px 0 0;padding-left:18px;font-size:.81rem;color:var(--c-body)}
.lge-c-table-wrap{overflow-x:auto;margin-top:6px}
.lge-c-table{width:100%;border-collapse:collapse;font-size:.8rem}
.lge-c-table th,.lge-c-table td{text-align:left;padding:6px 7px;border-bottom:1px solid var(--c-soft);color:var(--c-body)}
.lge-c-table th{font-size:.7rem;text-transform:uppercase;letter-spacing:.04em;color:var(--c-muted);font-weight:700}
.lge-c-table td strong{color:var(--c-ink)}
.lge-c-disclaimer{margin:10px 0 0;padding-top:9px;border-top:1px solid var(--c-soft);font-size:.73rem;color:var(--c-muted)}
</style>
<script>
(function(){
  var dataEl=document.getElementById("lge-craft-gold-reference");
  if(!dataEl)return;
  var cat=null;
  try{cat=JSON.parse(dataEl.textContent||"{}")}catch(e){return}
  if(!cat||!cat.carats||!cat.hallmarks)return;
  function r2(n){return Math.round((n+Number.EPSILON)*100)/100}
  function r4(n){return Math.round((n+Number.EPSILON)*10000)/10000}
  function gbp(n){return "£"+r2(n).toLocaleString("en-GB",{minimumFractionDigits:2,maximumFractionDigits:2})}
  function num(n,d){return Number(n).toLocaleString("en-GB",{minimumFractionDigits:0,maximumFractionDigits:d})}
  function mk(doc,tag,props){
    var n=doc.createElement(tag);
    if(props){for(var k in props){if(!Object.prototype.hasOwnProperty.call(props,k))continue;var v=props[k];if(v===undefined||v===null||v===false)continue;if(k.indexOf("on")===0&&typeof v==="function")n.addEventListener(k.slice(2),v);else if(k==="class")n.className=String(v);else if(k==="value"&&(tag==="input"||tag==="select"||tag==="option"))n.value=String(v);else n.setAttribute(k,v===true?"":String(v))}}
    for(var i=3;i<arguments.length;i++)add(doc,n,arguments[i]);
    return n;
  }
  function add(doc,p,c){if(c===undefined||c===null||c===false)return;if(Array.isArray(c)){for(var i=0;i<c.length;i++)add(doc,p,c[i]);return}p.appendChild(typeof c==="object"&&c.nodeType?c:doc.createTextNode(String(c)))}
  function uGrams(u){var ls=cat.weightUnits||[];for(var i=0;i<ls.length;i++){if(ls[i].key===u)return Number(ls[i].gramsPerUnit)||1}return 1}
  function findMark(raw){
    var cl=String(raw||"").trim().toLowerCase().replace(/\s+/g,"");
    if(!cl)return null;
    var nu=cl.replace(/[^0-9.]/g,"");
    if(nu&&Object.prototype.hasOwnProperty.call(cat.hallmarks,nu))return cat.hallmarks[nu];
    var al={"9":"375","9ct":"375","9k":"375","14":"585","14ct":"585","14k":"585","18":"750","18ct":"750","18k":"750","22":"916","22ct":"916","22k":"916","916.7":"916","24":"999","24ct":"999","24k":"999","10":"417","10ct":"417","8":"333","8ct":"333","15":"625","15ct":"625"};
    return al[cl]?cat.hallmarks[al[cl]]||null:null;
  }
  function mount(root){
    if(root.getAttribute("data-mounted")==="1")return;
    var app=root.querySelector("[data-lge-c-app]");
    if(!app)return;
    root.setAttribute("data-mounted","1");
    var doc=root.ownerDocument;
    var t0=root.getAttribute("data-tab")||"scrap";
    var c0=cat.carats[root.getAttribute("data-carat")]?root.getAttribute("data-carat"):"18ct";
    var st={tab:(t0==="hallmarks"||t0==="coins")?t0:"scrap",carat:c0,weight:"12.5",unit:"g",spot:String((cat.constants&&cat.constants.defaultSpotPerGramGbp)||90),hallmark:"750",coin:"full-sovereign",qty:"1"};
    function drawScrapOut(box){
      box.textContent="";
      var sp=cat.carats[st.carat]||cat.carats["18ct"],w=parseFloat(st.weight),s=parseFloat(st.spot);
      if(!isFinite(w)||w<0)w=0;if(!isFinite(s)||s<0)s=0;
      var g=w*uGrams(st.unit),pure=g*sp.purity,melt=pure*s;
      var mn=(cat.constants&&cat.constants.typicalScrapPayoutMinRate)||0.75,mx=(cat.constants&&cat.constants.typicalScrapPayoutMaxRate)||0.84;
      box.appendChild(mk(doc,"div",{class:"lge-c-metrics"},
        mk(doc,"div",{class:"lge-c-metric is-primary"},mk(doc,"span",{class:"lge-c-metric-label"},"Pure Gold Melt Value"),mk(doc,"strong",{class:"lge-c-metric-val","data-lge-c-melt":"1"},gbp(melt)),mk(doc,"span",{class:"lge-c-metric-sub"},sp.carat+" ("+sp.fineness+") @ "+gbp(s)+"/g")),
        mk(doc,"div",{class:"lge-c-metric"},mk(doc,"span",{class:"lge-c-metric-label"},"UK Scrap Payout (75%–84%)"),mk(doc,"strong",{class:"lge-c-metric-val","data-lge-c-payout":"1"},gbp(melt*mn)+" – "+gbp(melt*mx)),mk(doc,"span",{class:"lge-c-metric-sub"},"Indicative UK scrap dealer margin")),
        mk(doc,"div",{class:"lge-c-metric"},mk(doc,"span",{class:"lge-c-metric-label"},"Pure Gold Content"),mk(doc,"strong",{class:"lge-c-metric-val","data-lge-c-pure":"1"},num(r4(pure),4)+" g"),mk(doc,"span",{class:"lge-c-metric-sub"},num(r4(g),4)+" g × "+sp.purityPercent+"%")),
        mk(doc,"div",{class:"lge-c-metric"},mk(doc,"span",{class:"lge-c-metric-label"},sp.carat+" Rate / Gram"),mk(doc,"strong",{class:"lge-c-metric-val","data-lge-c-rate":"1"},gbp(s*sp.purity)),mk(doc,"span",{class:"lge-c-metric-sub"},"Millesimal mark "+sp.fineness))
      ));
    }
    function drawMarkOut(box){
      box.textContent="";
      var e=findMark(st.hallmark),law=cat.ukHallmarkingLaw||{};
      if(!e){box.appendChild(mk(doc,"div",{class:"lge-c-panel","data-lge-c-mark":"empty"},mk(doc,"h4",{class:"lge-c-panel-title"},"No matching fineness mark"),mk(doc,"p",{class:"lge-c-body"},"Try 375, 585, 750, 916, 990, 999, 999.9, 417, 333, or 625.")))}
      else{box.appendChild(mk(doc,"div",{class:"lge-c-panel","data-lge-c-mark":e.fineness},mk(doc,"span",{class:e.ukLegalStandard?"lge-c-badge lge-c-badge-ok":"lge-c-badge lge-c-badge-warn"},e.ukLegalStandard?"UK Statutory Standard — Hallmarking Act 1973":"Not a Current UK Statutory Gold Standard"),mk(doc,"h4",{class:"lge-c-panel-title"},"Mark "+e.fineness+" — "+e.caratLabel+" ("+e.purityPercent+"% pure gold)"),mk(doc,"p",{class:"lge-c-body"},e.notes),mk(doc,"ul",{class:"lge-c-list"},mk(doc,"li",null,"Exempt below "+(law.exemptBelowGrams||1)+" g gold; surround: "+(law.goldSurroundShape||"Elongated octagon")+"."),mk(doc,"li",null,"Compulsory marks: "+(law.compulsoryMarks||[]).join("; ")+"."))))}
      box.appendChild(mk(doc,"div",{class:"lge-c-panel"},mk(doc,"h4",{class:"lge-c-panel-title"},"Four UK Assay Offices"),mk(doc,"div",{class:"lge-c-table-wrap"},mk(doc,"table",{class:"lge-c-table"},mk(doc,"thead",null,mk(doc,"tr",null,mk(doc,"th",null,"Office"),mk(doc,"th",null,"Town Mark"),mk(doc,"th",null,"Est."),mk(doc,"th",null,"Location"))),mk(doc,"tbody",null,(cat.assayOffices||[]).map(function(ao){return mk(doc,"tr",null,mk(doc,"td",null,mk(doc,"strong",null,ao.office)),mk(doc,"td",null,ao.symbol),mk(doc,"td",null,String(ao.established)),mk(doc,"td",null,ao.location))}))))));
    }
    function drawCoinOut(box){
      box.textContent="";
      var s=parseFloat(st.spot),q=parseInt(st.qty,10);if(!isFinite(s)||s<0)s=0;if(!isFinite(q)||q<1)q=1;
      var coins=cat.coins||[],ch=coins[0];for(var i=0;i<coins.length;i++){if(coins[i].slug===st.coin){ch=coins[i];break}}
      if(ch){box.appendChild(mk(doc,"div",{class:"lge-c-metrics"},mk(doc,"div",{class:"lge-c-metric is-primary"},mk(doc,"span",{class:"lge-c-metric-label"},ch.name+" Melt"),mk(doc,"strong",{class:"lge-c-metric-val","data-lge-c-coin-melt":"1"},gbp(ch.pureGoldGrams*q*s)),mk(doc,"span",{class:"lge-c-metric-sub"},q+" × "+num(ch.pureGoldGrams,4)+" g pure")),mk(doc,"div",{class:"lge-c-metric"},mk(doc,"span",{class:"lge-c-metric-label"},"Gross Weight"),mk(doc,"strong",{class:"lge-c-metric-val"},num(r4(ch.grossWeightGrams*q),4)+" g"),mk(doc,"span",{class:"lge-c-metric-sub"},ch.carat+" · "+ch.issuer))))}
      box.appendChild(mk(doc,"div",{class:"lge-c-panel"},mk(doc,"h4",{class:"lge-c-panel-title"},"Gold Coin Specifications"),mk(doc,"div",{class:"lge-c-table-wrap"},mk(doc,"table",{class:"lge-c-table"},mk(doc,"thead",null,mk(doc,"tr",null,mk(doc,"th",null,"Coin"),mk(doc,"th",null,"Carat"),mk(doc,"th",null,"Pure"),mk(doc,"th",null,"Gross"),mk(doc,"th",null,"Melt"))),mk(doc,"tbody",null,coins.map(function(c){return mk(doc,"tr",null,mk(doc,"td",null,mk(doc,"strong",null,c.name)),mk(doc,"td",null,c.carat),mk(doc,"td",null,num(c.pureGoldGrams,4)+" g"),mk(doc,"td",null,num(c.grossWeightGrams,4)+" g"),mk(doc,"td",null,gbp(c.pureGoldGrams*s)))}))))));
    }
    function draw(){
      app.textContent="";
      app.appendChild(mk(doc,"div",{class:"lge-c-bar",role:"tablist"},[["scrap","Scrap Calculator"],["hallmarks","Hallmark Decoder"],["coins","Gold Coins"]].map(function(t){return mk(doc,"button",{type:"button",role:"tab",class:"lge-c-tab","aria-selected":st.tab===t[0]?"true":"false",onclick:function(){st.tab=t[0];draw()}},t[1])})));
      if(st.tab==="scrap"){
        var ob=mk(doc,"div",null);
        app.appendChild(mk(doc,"div",{class:"lge-c-bar",role:"group"},(cat.caratOrder||[]).map(function(ck){return mk(doc,"button",{type:"button",class:"lge-c-chip","data-lge-c-carat":ck,"aria-pressed":st.carat===ck?"true":"false",onclick:function(){st.carat=ck;draw()}},ck+" ("+cat.carats[ck].fineness+")")})));
        app.appendChild(mk(doc,"div",{class:"lge-c-grid"},
          mk(doc,"div",{class:"lge-c-field"},mk(doc,"label",{class:"lge-c-label"},"Item Weight"),mk(doc,"input",{type:"number",min:"0",step:"0.01",class:"lge-c-input","data-lge-c-weight":"1",value:st.weight,oninput:function(e){st.weight=e.target.value;drawScrapOut(ob)}})),
          mk(doc,"div",{class:"lge-c-field"},mk(doc,"label",{class:"lge-c-label"},"Weight Unit"),mk(doc,"select",{class:"lge-c-select","data-lge-c-unit":"1",onchange:function(e){st.unit=e.target.value;drawScrapOut(ob)}},(cat.weightUnits||[]).map(function(u){return mk(doc,"option",{value:u.key,selected:st.unit===u.key},u.label)}))),
          mk(doc,"div",{class:"lge-c-field"},mk(doc,"label",{class:"lge-c-label"},"Your Spot Price (£/g)"),mk(doc,"input",{type:"number",min:"0",step:"0.01",class:"lge-c-input","data-lge-c-spot":"1",value:st.spot,oninput:function(e){st.spot=e.target.value;drawScrapOut(ob)}}))
        ));
        app.appendChild(ob);drawScrapOut(ob);
      }else if(st.tab==="hallmarks"){
        var hb=mk(doc,"div",null);
        app.appendChild(mk(doc,"div",{class:"lge-c-grid"},mk(doc,"div",{class:"lge-c-field"},mk(doc,"label",{class:"lge-c-label"},"Decode Stamp or Carat"),mk(doc,"input",{type:"text",class:"lge-c-input","data-lge-c-mark-input":"1",value:st.hallmark,oninput:function(e){st.hallmark=e.target.value;drawMarkOut(hb)}}))));
        app.appendChild(mk(doc,"div",{class:"lge-c-bar",role:"group"},(cat.hallmarkOrder||[]).map(function(cd){return mk(doc,"button",{type:"button",class:"lge-c-chip","data-lge-c-mark-chip":cd,"aria-pressed":String(st.hallmark).trim()===cd?"true":"false",onclick:function(){st.hallmark=cd;draw()}},cd)})));
        app.appendChild(hb);drawMarkOut(hb);
      }else{
        var cb=mk(doc,"div",null);
        app.appendChild(mk(doc,"div",{class:"lge-c-grid"},
          mk(doc,"div",{class:"lge-c-field"},mk(doc,"label",{class:"lge-c-label"},"Gold Coin"),mk(doc,"select",{class:"lge-c-select","data-lge-c-coin-sel":"1",onchange:function(e){st.coin=e.target.value;drawCoinOut(cb)}},(cat.coins||[]).map(function(c){return mk(doc,"option",{value:c.slug,selected:st.coin===c.slug},c.name)}))),
          mk(doc,"div",{class:"lge-c-field"},mk(doc,"label",{class:"lge-c-label"},"Quantity"),mk(doc,"input",{type:"number",min:"1",step:"1",class:"lge-c-input","data-lge-c-coin-qty":"1",value:st.qty,oninput:function(e){st.qty=e.target.value;drawCoinOut(cb)}})),
          mk(doc,"div",{class:"lge-c-field"},mk(doc,"label",{class:"lge-c-label"},"Your Spot Price (£/g)"),mk(doc,"input",{type:"number",min:"0",step:"0.01",class:"lge-c-input","data-lge-c-coin-spot":"1",value:st.spot,oninput:function(e){st.spot=e.target.value;drawCoinOut(cb)}}))
        ));
        app.appendChild(cb);drawCoinOut(cb);
      }
    }
    draw();
  }
  function boot(){var ls=document.querySelectorAll("[data-lge-craft]");for(var i=0;i<ls.length;i++)mount(ls[i])}
  if(document.readyState==="loading"){document.addEventListener("DOMContentLoaded",boot)}else{boot()}
})();
</script>
HTML;
    }
}

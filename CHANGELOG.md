# Release Notes for UK Gold Hallmarks & Scrap Calculator

## 1.0.1 - 2026-12-18

### Changed
- `extra.developer` and `extra.developerUrl` in `composer.json` now name the publishing Craft Console organization (Known by One, https://knownbyone.com), as the Plugin Store requires. No code changes.

## 1.0.0 - 2026-12-15

### Added
- Initial release for Craft CMS 4 and Craft CMS 5 (`PHP >= 8.0.2`).
- Registered the `craft.ukGoldHallmarks` Twig variable exposing `.hallmark()`, `.hallmarks()`, `.assayOffices()`, `.calculateScrap()`, `.coins()`, `.calculateCoin()`, and `.render()`.
- Added companion Twig functions (`ukGoldHallmarks`, `ukGoldHallmark`, `ukGoldAssayOffices`, `ukGoldScrapValue`, `ukGoldCoins`).
- Bundled 100% offline UK Hallmarking Act 1973 fineness tables (`375`, `585`, `750`, `916`, `990`, `999`, `999.9`, plus comparison/historic marks `417`, `333`, `625`), all four UK Assay Offices, and Royal Mint / bullion coin physical specifications in `src/data/gold-reference.json` with zero external requests and zero frontend credit links.

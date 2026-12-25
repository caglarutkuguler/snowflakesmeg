# Changelog

All notable changes to **Snow Effects - Christmas and Winter Atmosphere** (`snowflakesmeg`).

## 2.2.0

### Added

- **Four seasonal themes** beside the classic snowfall and the Christmas mix: autumn leaves, Halloween (pumpkins, ghosts, bats), Valentine hearts and Black Friday confetti. Leaves and confetti turn while they drift. Like the snow they are pure CSS, never block a click, and stay hidden for visitors whose device asks for reduced motion.
- **Automatic theme.** Choose "Automatic - follows the calendar" and the shop changes its effect by itself: hearts from 7 to 14 February, autumn leaves from 23 September, Halloween from 24 to 31 October, confetti from the Monday before Black Friday to Cyber Monday, the Christmas mix from 1 to 26 December and classic snow until 6 February. Nothing is shown for the rest of the year. The first and last day settings still limit it, and the configuration page says what visitors see today and what comes next.

### Changed

- The module is now called "Snow and Seasonal Effects". Existing shops keep their theme and every other setting.

## 2.1.2

### Fixed

- **Installing this module in the same step as another MEG Venture module no longer stops with an error.** When two of our modules were installed in one request, for example by a theme that brings its modules along, PHP stopped with "Cannot declare class MegVentureReviewNudge". The class now has its own name in this module (`SnowflakesmegReviewNudge`). Settings and behaviour are unchanged.

## 2.1.1

### Added

- The configuration page links to the free MEG Venture Updates module, which installs updates for this module in one click. The line is hidden once that module is installed.

## 2.1.0

### Added

- A single review-request line on the module's own configuration page. It
  appears at the earliest 21 days after installing, asks once for a short
  review on megventure.com, and disappears forever after a click, a
  "No thanks", or three unanswered views. It makes no outbound request of any
  kind and stores nothing beyond three prefixed configuration values, which
  uninstalling removes.

## 2.0.3

### Fixed

- **Uninstalling the module could delete another module's settings.** As part
  of cleaning up after old 1.x releases, the uninstall step also removed the
  shop-wide configuration rows named `SNOWFLAKES` and `sizesnowflakes`. Those
  names carry no module prefix, so if any other module on the shop stored a
  setting under one of them, uninstalling this module silently wiped it. The
  1.x-to-2.0.0 upgrade had the same cleanup after migrating the values. Both
  now leave the old rows alone — a stale leftover row is harmless, deleting
  another module's setting is not.

### Changed

- The 1.x-to-2.0.0 upgrade step now detects the old setting with
  `Configuration::get() !== false` instead of `Configuration::hasKey()`, which
  is not reliable on every supported PrestaShop core (and does not see
  shop-scoped values on multistore).

## 2.0.2

### Fixed

- **Fatal error on newer PrestaShop cores.** `implements WidgetInterface` resolves against the global namespace, but newer cores ship the interface only as `PrestaShop\PrestaShop\Core\Module\WidgetInterface` with no global alias, so the module died with `ClassNotFoundError` on those shops. Whichever name the shop provides is now aliased to the global one before the class declaration.

## 2.0.1

### Fixed

- **Upgrade could disable the module on some shops.** The 2.0.0 upgrade
  step's success hinged directly on chained `registerHook()` calls
  returning true; a transient failure there (or a hook already registered
  from a partial prior attempt) marked the whole upgrade step failed and
  PrestaShop disabled the module. Hooks are now registered idempotently and
  the step always reports success.

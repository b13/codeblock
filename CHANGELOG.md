# Changelog

All notable changes to `b13/codeblock` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [3.0.0] — 2026-09-24

### Added

- **Automatic detection can be limited to the languages you use.** Set
  `autodetectLanguages` on the data processor to a comma-separated list, and
  only those languages compete for a snippet without a chosen language. Unknown
  names are ignored, an empty list keeps all languages.
- **The configuration ships as a site set.** Assign `b13/codeblock` to a site
  (*Site Management → Sites → Edit → Sets for this Site*) and the content
  element, its wizard entry, and the TypoScript that renders it are in place.
  The set depends on `typo3/fluid-styled-content`, so the rendering definition
  is always loaded after the `lib.contentElement` it builds on.

### Changed

- **The language list in the element is sorted alphabetically.** It used to
  follow the order in which highlight.php registers its languages, which made
  a language hard to find among roughly 190 entries.
- **Breaking: the extension requires TYPO3 13.4 or 14 and PHP 8.2 or newer.**
  TYPO3 10, 11, and 12 are no longer supported. Installations on those
  versions stay on the 2.x branch, which keeps receiving fixes.
- **Breaking: the site set replaces the manual imports.** Assigning the set is
  the supported way to enable the element. The old TypoScript path still works
  for this major release (see *Deprecated*), the PageTSconfig path does not.
- **The content type is registered through `addRecordType()`.** One call covers
  the CType, the field layout, the type icon, and the wizard entry. Since
  TYPO3 13.3 the core adds the General, Language, Access, Notes, and Extended
  tabs to every `tt_content` type by itself, so the extension only declares
  the fields that actually belong to the element. A custom label that was
  placed on one of those system fields through TSconfig is no longer kept.
- **`HighlightProcessor` and `CodeLanguages` take their `Highlighter` through
  the constructor.** Both are registered as public services, because TypoScript
  and `itemsProcFunc` resolve them by class name. The highlighter itself is now
  a shared service, so its roughly 190 language definitions are loaded once per
  request instead of once per content element.
- **The page module preview truncates with `mb_strimwidth()`** instead of the
  outdated `GeneralUtility::fixed_lgd_cs()`. Editors see the same preview.

### Deprecated

- **`EXT:codeblock/Configuration/TypoScript/setup.typoscript`.** The file stays
  behind as an import of the site set, so that an installation upgrading from
  2.x does not suddenly render the element without a template. Assign the site
  set and drop the `@import`; the file is removed in 4.0.

### Removed

- **`ext_tables.sql`.** Since TYPO3 13 the `code_language` column is created
  from the TCA definition, in the same shape as before: a nullable text column.
  Run `vendor/bin/typo3 extension:setup` or *Analyze Database Structure* once
  after the upgrade. No stored data changes.
- **`ext_localconf.php`.** It held the pre-v12 `tt_content_drawItem` hook and a
  manual icon registration. The icon comes from `Configuration/Icons.php`.
- **`Classes/Hooks/CodeblockPreviewRenderer.php`**, which was built on
  `PageLayoutViewDrawItemHookInterface`—an interface TYPO3 12 removed.
- **`Classes/Listener/PageContentPreviewRendering.php`.** The truncation it
  performed happens in `ContentPreviewRenderer` now, for v13 and v14 alike.
- **`Configuration/PageTs/PageTs.tsconfig`.** The wizard entry comes from the
  TCA registration since TYPO3 13, and the `mod.wizards.newContentElement`
  settings this file carried have no effect there. Remove the `@import` of it
  from your site package.

### Fixed

- **The extension icons no longer recolour other icons.** Their colours were
  set in a `<style>` block with generic class names, which applied to every
  icon inlined in the backend. They are presentation attributes now.
- **A stored code language can no longer take the page down with a 500.** The
  column is nullable, so a record can carry `NULL` where the TCA default would
  have written an empty string—and `NULL` was handed straight to the
  highlighter, which ended the request. A language that is no longer registered
  did the same, and a record can lose its language without ever being edited.
  Both cases fall back to automatic detection now and write an entry to the
  log; a language that still resolves is used exactly as before.
- **An empty `bodytext` is handled like any other value.** The source is cast
  before highlighting, so a record without code renders an empty snippet
  instead of failing.

### Documentation

- **README rewritten** around the site set: compatibility table, installation
  including the database step, template overrides, and an *Upgrading from 2.x*
  section.
- **This changelog added.**

## [2.2.0] — 2026-06-25

### Added

- **Support for TYPO3 14.**

### Fixed

- **The page module preview works on TYPO3 14.** The preview renderer received
  a record object rather than an array there and stopped rendering.

## [2.1.0] — 2024-11-29

### Added

- **Support for TYPO3 13.**

### Changed

- **The code language dropdown uses the current select item format**, which
  TYPO3 12 introduced.

## [2.0.0] — 2022-12-13

### Added

- **Support for TYPO3 12.**

### Changed

- **The element icon is registered as the type icon of the CType**, so it shows
  up in the page module and in record lists.

Two follow-up releases corrected the database schema definition
(2.0.2, 2023-01-26) and an invalid `composer.json` (2.0.1, 2023-01-20).

## 1.4.0 and earlier

Releases before 2.0.0 targeted TYPO3 9 and 10 and are not documented here. The
[compatibility table](README.md#compatibility) shows which line to use on which
TYPO3 version.

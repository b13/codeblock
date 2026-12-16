# Code Block for TYPO3—Highlighting on the Server, Not in the Browser

The Code Block extension (`codeblock`) adds a content type for source code
snippets. The code is rendered through
[highlight.php](https://github.com/scrivo/highlight.php) while the page is
built, so the markup arrives in the browser already highlighted and is cached
with the content element like any other output. No syntax highlighter in your
JavaScript bundle, no work left for the client.

The classes on the generated markup are the ones highlight.js produces, so
every highlight.js stylesheet fits without changes.

We use it for the code snippets on [b13.com](https://b13.com/?utm_source=readme&utm_medium=referral&utm_campaign=codeblock).

## Compatibility

| Code Block | TYPO3              | PHP        |
| ---------- | ------------------ | ---------- |
| 3.x        | 13.4 LTS, 14.3 LTS | 8.2+       |
| 2.x        | 10.4 – 14          | 7.4 – 8.x  |

Version 3 drops TYPO3 10, 11, and 12 and ships its configuration as a site
set. On an older TYPO3, stay on the 2.x branch.

## Installation

```bash
composer require b13/codeblock
vendor/bin/typo3 extension:setup --extension=codeblock
```

Code Block works in Composer-based installations only. It depends on
[highlight.php](https://github.com/scrivo/highlight.php), which Composer
installs alongside it. The package in the TYPO3 Extension Repository does not
include that library, so an installation through the Extension Manager in
classic mode fails as soon as a code element is rendered.

The `code_language` column is created from the TCA definition, so the setup
call (or *Analyze Database Structure* in the Maintenance module) has to run
once before the first element is saved.

Then assign the **`b13/codeblock` site set** to your site: *Site Management →
Sites → Edit → Sets for this Site*. That registers the content element, its
entry in the New Content Element Wizard, and the TypoScript that renders it.
Nothing needs to be imported by hand.

To ship the set with your own site package instead, depend on it from your
set's `config.yaml`:

```yaml
dependencies:
  - b13/codeblock
```

## Code Languages

Every language highlight.php knows is offered in the element. Leave the field
on *detect automatically* and highlight.php picks the language from the code
itself. A language that is stored on a record but no longer registered falls
back to detection as well, so an element keeps rendering instead of taking the
page down.

Automatic detection scores the snippet against every language highlight.php
knows, which means an exotic language can win over the ones you actually
publish — a short HTML snippet may end up highlighted as `routeros`, for
example. To avoid that, limit the candidates to the languages relevant for your
site using the `autodetectLanguages` option of the data processor:

```
tt_content.codeblock.dataProcessing.1567071612 {
    autodetectLanguages = bash,css,diff,dockerfile,ini,json,php,scss,sql,typescript,xml,yaml
}
```

The value is a comma-separated list of language names as used by highlight.php
(HTML is covered by `xml`). Unknown names are ignored. If the option is empty
or missing, all languages are used, which is the default.

## Using Your Own Fluid Template

Add a template root path with a higher index than the one the extension sets:

```typoscript
tt_content.codeblock.templateRootPaths.10 = EXT:your_site_package/Resources/Private/Templates
```

The template gets `bodytext_formatted.code` (the highlighted markup),
`bodytext_formatted.language` (the language that was used), and
`bodytext_formatted.lines` (the same markup split into lines, for line
numbers).

### Whitespace and `<f:spaceless>`

highlight.php emits markup along the lines of `<span>foo</span> <span>bar</span>`,
where the spaces between the tags are part of the code being displayed. A
`Default` layout that wraps its output in `<f:spaceless>` collapses them and
the snippet becomes unreadable. Either drop `<f:spaceless>` or give the
content element a layout of its own.

## Styles

The extension ships no CSS on purpose, so it never fights your design. Pick
any [highlight.js theme](https://github.com/scrivo/highlight.php/tree/master/styles)
and include it from your own site package. A minimal dark example:

```css
.hljs              { display: block; overflow-x: auto; padding: 0.5em;
                     background: #2b2b2b; color: #bababa; }
.hljs-comment,
.hljs-deletion,
.hljs-meta         { color: #7f7f7f; }
.hljs-keyword,
.hljs-selector-tag { color: #cb7832; }
.hljs-string       { color: #6a8759; }
```

## Upgrading From 2.x

1. Assign the `b13/codeblock` site set to every site that uses the element.
2. Drop the old `@import` lines for
   `EXT:codeblock/Configuration/TypoScript/setup.typoscript` and
   `EXT:codeblock/Configuration/PageTs/PageTs.tsconfig` from your site package.

The TypoScript path still works for one more major release so that an upgrade
does not leave the element without a template, but it is deprecated and will
be removed in 4.0. The PageTSconfig file is gone: the wizard entry comes from
the TCA registration since TYPO3 13, so that file had nothing left to do.

## License

GPL-2.0-or-later, in line with TYPO3 Core. See [LICENSE](LICENSE).

## Credits

`EXT:codeblock` was written by Andreas Hämmerl and David Steeb in 2019 for
[b13](https://b13.com/?utm_source=readme&utm_medium=referral&utm_campaign=codeblock) in Stuttgart, Germany. It is a content element built
the way we build them in client projects: close to the core, with TCA, a
little TypoScript, and a Fluid template, instead of a content element builder.
The whole approach is written up in
[How to Create Custom Content Elements in TYPO3](https://b13.com/knowledge/how-to-create-custom-content-elements-in-typo3?utm_source=readme&utm_medium=referral&utm_campaign=codeblock).

[Find more TYPO3 extensions we have developed](https://b13.com/typo3-extensions?utm_source=readme&utm_medium=referral&utm_campaign=codeblock)
that help us deliver value in client projects. As part of our work, we focus on
testing and best practices to ensure long-term performance, reliability, and
results in all our code.

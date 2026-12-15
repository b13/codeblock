<?php

declare(strict_types=1);

namespace B13\Codeblock\DataProcessing;

/*
 * This file is part of TYPO3 CMS-extension codeblock by b13.
 *
 * It is free software; you can redistribute it and/or modify it under
 * the terms of the GNU General Public License, either version 2
 * of the License, or any later version.
 */

use Highlight\Highlighter;
use Psr\Log\LoggerAwareInterface;
use Psr\Log\LoggerAwareTrait;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * Runs the configured field's value through highlight.php and returns
 * the rendered HTML plus the detected language for use in Fluid.
 */
final class HighlightProcessor implements DataProcessorInterface, LoggerAwareInterface
{
    use LoggerAwareTrait;

    public function __construct(
        private readonly Highlighter $highlighter
    ) {
    }

    public function process(
        ContentObjectRenderer $cObj,
        array $contentObjectConfiguration,
        array $processorConfiguration,
        array $processedData
    ): array {
        $fieldName = (string)($processorConfiguration['field'] ?? 'bodytext');
        $targetVariableName = (string)$cObj->stdWrapValue('as', $processorConfiguration, 'bodytext_formatted');

        // Both columns are nullable, so a record can carry NULL where the TCA
        // default would have written an empty string. Cast before use, because
        // highlight.php takes neither NULL as a language nor as source code.
        $source = (string)($processedData['data'][$fieldName] ?? '');
        $language = trim((string)($processedData['data']['code_language'] ?? ''));

        $highlighted = null;
        if ($language !== '') {
            try {
                $highlighted = $this->highlighter->highlight($language, $source);
            } catch (\DomainException) {
                // The stored language is not registered - it may have been dropped
                // from the set, or the record may come from an installation that
                // had it. Detect instead, so a stale value does not end the request.
                $this->logger?->info(
                    'Unknown code language "{language}", falling back to auto detection.',
                    ['language' => $language, 'uid' => $processedData['data']['uid'] ?? null]
                );
            }
        }

        if ($highlighted === null) {
            // Let highlight.php pick the language, from the configured candidates if any.
            $this->highlighter->setAutodetectLanguages($this->getAutodetectLanguages($cObj, $processorConfiguration));
            $highlighted = $this->highlighter->highlightAuto($source);
        }

        $processedData[$targetVariableName] = [
            'code' => $highlighted->value,
            'language' => $highlighted->language,
            'lines' => preg_split('/\r\n|\r|\n/', $highlighted->value) ?: [],
        ];

        return $processedData;
    }

    /**
     * Narrowing the candidates down via the "autodetectLanguages" configuration avoids exotic languages winning the
     * detection over the ones actually in use. Unknown entries are dropped, an empty result falls back to all languages.
     */
    private function getAutodetectLanguages(ContentObjectRenderer $cObj, array $processorConfiguration): array
    {
        $availableLanguages = $this->highlighter->listLanguages();
        $configuredLanguages = GeneralUtility::trimExplode(
            ',',
            (string)$cObj->stdWrapValue('autodetectLanguages', $processorConfiguration, ''),
            true
        );

        return array_values(array_intersect($configuredLanguages, $availableLanguages)) ?: $availableLanguages;
    }
}

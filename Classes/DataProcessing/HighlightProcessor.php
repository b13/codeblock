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
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\CMS\Frontend\ContentObject\ContentDataProcessor;
use TYPO3\CMS\Frontend\ContentObject\ContentObjectRenderer;
use TYPO3\CMS\Frontend\ContentObject\DataProcessorInterface;

/**
 * This processor passes the given text through highlight.php.
 */
class HighlightProcessor implements DataProcessorInterface
{
    protected ContentDataProcessor $contentDataProcessor;

    public function __construct(ContentDataProcessor $contentDataProcessor)
    {
        $this->contentDataProcessor = $contentDataProcessor;
    }

    /**
     * Fetches records from the database as an array
     *
     * @param ContentObjectRenderer $cObj The data of the content element or page
     * @param array $contentObjectConfiguration The configuration of Content Object
     * @param array $processorConfiguration The configuration of this processor
     * @param array $processedData Key/value store of processed data (e.g. to be passed to a Fluid View)
     *
     * @return array the processed data as key/value store
     */
    public function process(ContentObjectRenderer $cObj, array $contentObjectConfiguration, array $processorConfiguration, array $processedData)
    {
        $fieldName = $processorConfiguration['field'];
        $targetVariableName = $cObj->stdWrapValue('as', $processorConfiguration, 'bodytext_formatted');
        $highlight = GeneralUtility::makeInstance(Highlighter::class);

        // The column is nullable, so a record can carry NULL rather than the empty
        // string the TCA default writes. Normalise before deciding, because "??"
        // only substitutes for NULL and would send it on to the highlighter.
        $language = trim((string)($processedData['data']['code_language'] ?? ''));
        // The source column is nullable as well, and highlight.php expects a string.
        $source = (string)($processedData['data'][$fieldName] ?? '');

        $highlighted = null;
        if ($language !== '') {
            try {
                $highlighted = $highlight->highlight($language, $source);
            } catch (\DomainException $e) {
                // The stored language is not registered - it may have been dropped from
                // the list, or the record may come from an installation that had it.
                // Detect instead, so a stale value does not take the page down.
                $highlighted = null;
            }
        }

        // Let highlight.php decide which code language to use if "detect automatically" is selected.
        if ($highlighted === null) {
            $highlight->setAutodetectLanguages($this->getAutodetectLanguages($cObj, $processorConfiguration, $highlight));
            $highlighted = $highlight->highlightAuto($source);
        }

        $processedData[$targetVariableName]['code'] = $highlighted->value;
        $processedData[$targetVariableName]['language'] = $highlighted->language;
        $processedData[$targetVariableName]['lines'] = preg_split('/\r\n|\r|\n/', $highlighted->value);
        return $processedData;
    }

    /**
     * Narrowing the candidates down via the "autodetectLanguages" configuration avoids exotic languages winning the
     * detection over the ones actually in use. Unknown entries are dropped, an empty result falls back to all languages.
     */
    protected function getAutodetectLanguages(ContentObjectRenderer $cObj, array $processorConfiguration, Highlighter $highlight): array
    {
        $availableLanguages = $highlight->listLanguages();
        $configuredLanguages = GeneralUtility::trimExplode(
            ',',
            (string)$cObj->stdWrapValue('autodetectLanguages', $processorConfiguration, ''),
            true
        );

        return array_values(array_intersect($configuredLanguages, $availableLanguages)) ?: $availableLanguages;
    }
}

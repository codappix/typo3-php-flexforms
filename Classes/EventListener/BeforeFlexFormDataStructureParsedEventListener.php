<?php

declare(strict_types=1);

namespace Codappix\Typo3PhpFlexforms\EventListener;

use InvalidArgumentException;
use RuntimeException;
use TYPO3\CMS\Core\Configuration\Event\BeforeFlexFormDataStructureParsedEvent;
use TYPO3\CMS\Core\Configuration\FlexForm\Exception\InvalidIdentifierException;
use TYPO3\CMS\Core\Utility\ArrayUtility;
use TYPO3\CMS\Core\Utility\GeneralUtility;

final class BeforeFlexFormDataStructureParsedEventListener
{
    public function __invoke(BeforeFlexFormDataStructureParsedEvent $event): void
    {
        $identifier = $event->getIdentifier();
        if ($identifier['type'] !== 'tca') {
            return;
        }

        $filePath = self::getDefaultStructureForIdentifier($identifier);

        if (self::isPhpFile($filePath) === false) {
            return;
        }

        $dataStructure = include $filePath;

        if (is_array($dataStructure) === false) {
            throw new InvalidArgumentException(
                'PHP FlexFrom file has to provide an array. ',
                1781008863
            );
        }

        $event->setDataStructure(self::enrichDataStructure($dataStructure));
    }

    private static function getDefaultStructureForIdentifier(array $identifier): string
    {
        $table = $identifier['tableName'] ?? '';
        $field = $identifier['fieldName'] ?? '';
        $dataStructureKey = $identifier['dataStructureKey'] ?? '';
        // TYPO3 v14 uses record types as key, which may be numeric, e.g. 0 of sys_file_storage.
        if (is_int($dataStructureKey)) {
            $dataStructureKey = (string) $dataStructureKey;
        }

        if ($table === '' || $field === '' || $dataStructureKey === '') {
            throw new RuntimeException(
                'Incomplete "tca" based identifier: ' . json_encode($identifier),
                1478113471
            );
        }

        if (is_string($table) === false
            || is_string($field) === false
            || is_string($dataStructureKey) === false
        ) {
            throw new RuntimeException(
                'Invalid "tca" based identifier: ' . json_encode($identifier),
                1781020489
            );
        }

        $dataStructure = self::findDataStructure($table, $field, $dataStructureKey);
        if ($dataStructure === null) {
            // This may happen for elements pointing to an unloaded extension -> catchable
            throw new InvalidIdentifierException(
                'Specified identifier ' . json_encode($identifier) . ' does not resolve to a valid'
                . ' TCA array value',
                1478105491
            );
        }

        if (str_starts_with(trim($dataStructure), 'FILE:')) {
            $dataStructure = mb_substr(trim($dataStructure), 5);
            $dataStructure = GeneralUtility::getFileAbsFileName($dataStructure);
        }

        return $dataStructure;
    }

    private static function findDataStructure(
        string $table,
        string $field,
        string $dataStructureKey
    ): ?string {
        $configurationPaths = [
            // TYPO3 v14 uses the record type as key, with an optional override per type.
            'TCA/' . $table . '/types/' . $dataStructureKey . '/columnsOverrides/' . $field . '/config/ds',
            'TCA/' . $table . '/columns/' . $field . '/config/ds',
            // TYPO3 v13 holds one data structure per key within the field.
            'TCA/' . $table . '/columns/' . $field . '/config/ds/' . $dataStructureKey,
        ];

        // TYPO3 v14 passes the TCA to FlexFormTools, but not to this event.
        // $GLOBALS['TCA'] is complete, as core sets it before building the TCA schema.
        // The TcaSchemaFactory is no option, as core dispatches this event while building it.
        // Switch once the event provides the TCA, or once core removes $GLOBALS['TCA'].
        foreach ($configurationPaths as $configurationPath) {
            if (ArrayUtility::isValidPath($GLOBALS, $configurationPath) === false) {
                continue;
            }

            $dataStructure = ArrayUtility::getValueByPath($GLOBALS, $configurationPath);
            if (is_string($dataStructure)) {
                return $dataStructure;
            }
        }

        return null;
    }

    private static function enrichDataStructure(array $dataStructure): array
    {
        $enrichedDataStructure = [];

        if (self::hasColumns($dataStructure)) {
            $enrichedDataStructure['ROOT'] = [
                'type' => 'array',
                'el' => $dataStructure['columns'],
            ];

            return $enrichedDataStructure;
        }

        foreach ($dataStructure as $sheetName => $sheet) {
            if (is_array($sheet) === false
                || self::hasColumns($sheet) === false
            ) {
                continue;
            }

            $sheetdata = [
                'sheetTitle' => $sheet['sheetTitle'] ?? '',
                'sheetDescription' => $sheet['sheetDescription'] ?? '',
                'sheetShortDescr' => $sheet['sheetShortDescr'] ?? '',
                'type' => 'array',
                'el' => $sheet['columns'],
            ];

            if (isset($sheet['displayCond'])
                && empty($sheet['displayCond']) === false
            ) {
                $sheetdata['displayCond'] = $sheet['displayCond'];
            }
            $enrichedDataStructure['sheets'][$sheetName] = ['ROOT' => $sheetdata];
        }

        return $enrichedDataStructure;
    }

    private static function hasColumns(array $dataStructure): bool
    {
        return isset($dataStructure['columns'])
            && is_array($dataStructure['columns'])
            && $dataStructure['columns'] !== [];
    }

    private static function isPhpFile(string $filePath): bool
    {
        return $filePath !== ''
            && file_exists($filePath)
            && pathinfo($filePath, PATHINFO_EXTENSION) === 'php';
    }
}

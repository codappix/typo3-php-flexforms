<?php

declare(strict_types=1);

namespace Codappix\Typo3PhpFlexforms\Tests\Functional\EventListener;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Configuration\Event\BeforeFlexFormDataStructureParsedEvent;
use TYPO3\CMS\Core\EventDispatcher\EventDispatcher;
use TYPO3\CMS\Core\Utility\GeneralUtility;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class BeforeFlexFormDataStructureParsedEventListenerTest extends FunctionalTestCase
{
    protected array $testExtensionsToLoad = [
        'codappix/typo3-php-flexforms',
    ];

    #[Test]
    public function resolvesFileWithinExtension(): void
    {
        $GLOBALS['TCA'] = [
            'tt_content' => [
                'columns' => [
                    'pi_flexform' => [
                        'config' => [
                            'ds' => [
                                '*,typo3_php_flexform_test' => 'FILE:EXT:typo3_php_flexforms/Tests/Fixtures/Configuration/FlexForm/withOneSheet/input.php',
                            ],
                        ],
                    ],
                ],
            ],
        ];
        $expected = include __DIR__ . '/../../Fixtures/Configuration/FlexForm/withOneSheet/expected.php';
        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
            'fieldName' => 'pi_flexform',
            'dataStructureKey' => '*,typo3_php_flexform_test',
        ]);

        GeneralUtility::makeInstance(EventDispatcher::class)->dispatch($event);

        self::assertSame($expected, $event->getDataStructure());
    }
}

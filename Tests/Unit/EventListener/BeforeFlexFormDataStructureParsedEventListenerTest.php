<?php

declare(strict_types=1);

namespace Codappix\Typo3PhpFlexforms\Tests\Unit\EventListener;

use Codappix\Typo3PhpFlexforms\EventListener\BeforeFlexFormDataStructureParsedEventListener;
use InvalidArgumentException;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;
use RuntimeException;
use TYPO3\CMS\Core\Configuration\Event\BeforeFlexFormDataStructureParsedEvent;
use TYPO3\CMS\Core\Configuration\FlexForm\Exception\InvalidIdentifierException;

final class BeforeFlexFormDataStructureParsedEventListenerTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // use output buffering to avoid output of normalTxtFile.php while testing
        ob_start();
    }

    protected function tearDown(): void
    {
        unset(
            $GLOBALS['TCA'],
        );
        ob_end_clean();

        parent::tearDown();
    }

    #[DataProvider('invalidReturnTypeProvider')]
    #[Test]
    public function withInvalidReturnType(string $inputFileName): void
    {
        $this->expectException(InvalidArgumentException::class);

        $inputFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/' . __FUNCTION__ . '/' . $inputFileName;

        self::configureFlexFormDataStructureFile($inputFile);

        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
            'fieldName' => 'pi_flexform',
            'dataStructureKey' => '*,typo3_php_flexform_test',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);
    }

    public static function invalidReturnTypeProvider(): iterable
    {
        yield 'empty file' => [
            'inputFileName' => 'emptyFile.php',
        ];
        yield 'normal txt file' => [
            'inputFileName' => 'normalTxtFile.php',
        ];
        yield 'php file with no return' => [
            'inputFileName' => 'phpFileWithNoReturn.php',
        ];
        yield 'php file with wrong return type' => [
            'inputFileName' => 'phpFileWithWrongReturnType.php',
        ];
    }

    #[Test]
    public function withoutASheet(): void
    {
        $inputFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/' . __FUNCTION__ . '/input.php';
        $expectedFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/' . __FUNCTION__ . '/expected.php';

        self::configureFlexFormDataStructureFile($inputFile);

        $expected = include $expectedFile;
        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
            'fieldName' => 'pi_flexform',
            'dataStructureKey' => '*,typo3_php_flexform_test',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);

        self::assertSame($expected, $event->getDataStructure());
    }

    #[Test]
    public function withOneSheet(): void
    {
        $inputFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/' . __FUNCTION__ . '/input.php';
        $expectedFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/' . __FUNCTION__ . '/expected.php';

        self::configureFlexFormDataStructureFile($inputFile);

        $expected = include $expectedFile;
        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
            'fieldName' => 'pi_flexform',
            'dataStructureKey' => '*,typo3_php_flexform_test',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);

        self::assertSame($expected, $event->getDataStructure());
    }

    #[Test]
    public function withMoreThanOneSheet(): void
    {
        $inputFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/' . __FUNCTION__ . '/input.php';
        $expectedFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/' . __FUNCTION__ . '/expected.php';

        self::configureFlexFormDataStructureFile($inputFile);

        $expected = include $expectedFile;
        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
            'fieldName' => 'pi_flexform',
            'dataStructureKey' => '*,typo3_php_flexform_test',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);

        self::assertSame($expected, $event->getDataStructure());
    }

    /**
     * @param array<string, mixed> $tca
     */
    #[DataProvider('possibleRecordTypeConfigurations')]
    #[Test]
    public function resolvesFileForRecordType(array $tca): void
    {
        $GLOBALS['TCA'] = ['tt_content' => $tca];
        $expected = include __DIR__ . '/../../Fixtures/Configuration/FlexForm/withOneSheet/expected.php';
        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
            'fieldName' => 'pi_flexform',
            'dataStructureKey' => 'typo3_php_flexform_test',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);

        self::assertSame($expected, $event->getDataStructure());
    }

    public static function possibleRecordTypeConfigurations(): iterable
    {
        $inputFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/withOneSheet/input.php';

        yield 'without override' => [
            'tca' => [
                'columns' => [
                    'pi_flexform' => [
                        'config' => [
                            'ds' => $inputFile,
                        ],
                    ],
                ],
            ],
        ];
        yield 'with override' => [
            'tca' => [
                'columns' => [
                    'pi_flexform' => [
                        'config' => [
                            'ds' => '<T3DataStructure></T3DataStructure>',
                        ],
                    ],
                ],
                'types' => [
                    'typo3_php_flexform_test' => [
                        'columnsOverrides' => [
                            'pi_flexform' => [
                                'config' => [
                                    'ds' => $inputFile,
                                ],
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }

    #[Test]
    public function resolvesFileForNumericRecordType(): void
    {
        $inputFile = __DIR__ . '/../../Fixtures/Configuration/FlexForm/withOneSheet/input.php';
        $GLOBALS['TCA'] = [
            'tt_content' => [
                'columns' => [
                    'pi_flexform' => [
                        'config' => [
                            'ds' => $inputFile,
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
            'dataStructureKey' => 0,
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);

        self::assertSame($expected, $event->getDataStructure());
    }

    #[Test]
    public function ignoresIdentifierOfOtherType(): void
    {
        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'file',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);

        self::assertNull($event->getDataStructure());
    }

    #[Test]
    public function ignoresXmlDataStructure(): void
    {
        self::configureFlexFormDataStructureFile('<T3DataStructure></T3DataStructure>');

        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
            'fieldName' => 'pi_flexform',
            'dataStructureKey' => '*,typo3_php_flexform_test',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);

        self::assertNull($event->getDataStructure());
    }

    #[Test]
    public function throwsOnIncompleteIdentifier(): void
    {
        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(1478113471);

        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);
    }

    #[Test]
    public function throwsOnUnknownDataStructure(): void
    {
        $this->expectException(InvalidIdentifierException::class);
        $this->expectExceptionCode(1478105491);

        $GLOBALS['TCA'] = [];
        $event = new BeforeFlexFormDataStructureParsedEvent([
            'type' => 'tca',
            'tableName' => 'tt_content',
            'fieldName' => 'pi_flexform',
            'dataStructureKey' => '*,typo3_php_flexform_test',
        ]);

        $subject = new BeforeFlexFormDataStructureParsedEventListener();
        $subject($event);
    }

    private static function configureFlexFormDataStructureFile(string $inputFile): void
    {
        $GLOBALS['TCA'] = [
            'tt_content' => [
                'columns' => [
                    'pi_flexform' => [
                        'config' => [
                            'ds' => [
                                '*,typo3_php_flexform_test' => $inputFile,
                            ],
                        ],
                    ],
                ],
            ],
        ];
    }
}

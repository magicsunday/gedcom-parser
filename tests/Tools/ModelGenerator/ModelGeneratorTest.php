<?php

/**
 * This file is part of the package magicsunday/gedcom-parser.
 *
 * For the full copyright and license information, please read the
 * LICENSE file that was distributed with this source code.
 */

declare(strict_types=1);

namespace MagicSunday\Gedcom\Test\Tools\ModelGenerator;

use MagicSunday\Gedcom\Model\Note;
use MagicSunday\Gedcom\Schema\Cardinality;
use MagicSunday\Gedcom\Schema\GedcomVersion;
use MagicSunday\Gedcom\Schema\RegistrySchemaLoader;
use MagicSunday\Gedcom\Schema\Schema;
use MagicSunday\Gedcom\Schema\StructureDefinition;
use MagicSunday\Gedcom\Schema\Substructure;
use MagicSunday\Gedcom\Tools\ModelGenerator\ClassRenderer;
use MagicSunday\Gedcom\Tools\ModelGenerator\ClassSpec;
use MagicSunday\Gedcom\Tools\ModelGenerator\DomainClassifier;
use MagicSunday\Gedcom\Tools\ModelGenerator\ModelGenerator;
use MagicSunday\Gedcom\Tools\ModelGenerator\PropertySpec;
use MagicSunday\Gedcom\Tools\ModelGenerator\TypeMapper;
use MagicSunday\Gedcom\ValueObject\DateValue;
use MagicSunday\Gedcom\ValueObject\RawSubstructure;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\Attributes\UsesClass;
use PHPUnit\Framework\TestCase;

use function dirname;
use function str_contains;
use function token_get_all;

use const TOKEN_PARSE;

/**
 * Tests the {@see ModelGenerator} end to end against the real vendored registry: generating the
 * GEDCOM 5.5.1 pointer source-citation structure produces a syntactically valid, house-style typed
 * class whose data shape (the cross-reference, `PAGE`, `QUAY`, the reused `Note` model and the
 * `$unknown` catch-all) matches what the hand-written `SourceCitation` models — proving the
 * schema-driven generation approach before the full roll-out.
 *
 * @author  Rico Sonntag <mail@ricosonntag.de>
 * @license https://opensource.org/licenses/MIT
 * @link    https://github.com/magicsunday/gedcom-parser/
 */
#[CoversClass(ModelGenerator::class)]
#[UsesClass(ClassRenderer::class)]
#[UsesClass(ClassSpec::class)]
#[UsesClass(DomainClassifier::class)]
#[UsesClass(PropertySpec::class)]
#[UsesClass(TypeMapper::class)]
#[UsesClass(RegistrySchemaLoader::class)]
#[UsesClass(Schema::class)]
#[UsesClass(GedcomVersion::class)]
#[UsesClass(StructureDefinition::class)]
#[UsesClass(Substructure::class)]
#[UsesClass(Cardinality::class)]
class ModelGeneratorTest extends TestCase
{
    /**
     * Generating the pointer source-citation structure yields a valid class carrying the modelled
     * data shape.
     */
    #[Test]
    public function itGeneratesThePointerSourceCitationDataShape(): void
    {
        $registry   = dirname(__DIR__, 3) . '/docs/spec/gedcom7-registries';
        $schema     = (new RegistrySchemaLoader($registry))->load(GedcomVersion::V551);
        $definition = $schema->byUri('https://gedcom.io/terms/v5.5.1/SOUR-XREF_SOUR');

        self::assertInstanceOf(StructureDefinition::class, $definition);

        $php = (new ModelGenerator())->generate(
            $definition,
            $schema,
            false,
            'GeneratedSourceCitation',
            'A generated source citation.',
        );

        // The classifier places a SOUR substructure under the Source domain.
        self::assertStringContainsString('namespace MagicSunday\\Gedcom\\Model\\Substructure\\Source;', $php);

        // Syntactically valid PHP (TOKEN_PARSE makes token_get_all raise a ParseError on invalid
        // input; a valid file tokenises to a non-empty list).
        self::assertNotEmpty(token_get_all($php, TOKEN_PARSE));

        // The pointer cross-reference, the leaf strings, the reused Note model and the safety net.
        self::assertStringContainsString('final readonly class GeneratedSourceCitation', $php);
        self::assertStringContainsString('public ?string $xref = null,', $php);
        self::assertStringContainsString('public ?string $page = null,', $php);
        self::assertStringContainsString('public ?string $quay = null,', $php);
        self::assertStringContainsString('public array $note = [],', $php);
        self::assertStringContainsString('@param list<Note>', $php);
        self::assertStringContainsString('public array $unknown = [],', $php);
        self::assertStringContainsString('use ' . Note::class . ';', $php);
        self::assertStringContainsString('use ' . RawSubstructure::class . ';', $php);

        // DATA is a pure container (no payload of its own) → deferred to its own class, not emitted.
        self::assertFalse(str_contains($php, '$data'), 'DATA is a pure container substructure, deferred.');
    }

    /**
     * A leaf carrying a grammar value-object payload (`DATE` → `DateValue`) is emitted as that typed
     * property AND its `use` import — even though a date also bears substructures — so the generated
     * class references a defined type.
     */
    #[Test]
    public function itImportsAValueObjectLeaf(): void
    {
        // A date carries a value payload and its own TIME/PHRASE substructures; it must map to the
        // value object (by payload), not be deferred as a container.
        $date = new StructureDefinition(
            'urn:date',
            'DATE',
            'https://gedcom.io/terms/v7/type-Date',
            null,
            ['PHRASE' => [new Substructure('urn:phrase', Cardinality::fromToken('{0:1}'))]],
        );

        // An address carries a string payload AND substructures; the mapper shapes it as an array,
        // so it must be deferred to its own class rather than mis-mapped to a scalar string.
        $addr = new StructureDefinition(
            'urn:addr',
            'ADDR',
            'http://www.w3.org/2001/XMLSchema#string',
            null,
            ['CITY' => [new Substructure('urn:city', Cardinality::fromToken('{0:1}'))]],
        );

        $parent = new StructureDefinition(
            'urn:parent',
            'FOO',
            null,
            null,
            [
                'DATE' => [new Substructure('urn:date', Cardinality::fromToken('{0:1}'))],
                'ADDR' => [new Substructure('urn:addr', Cardinality::fromToken('{0:1}'))],
            ],
        );

        $schema = new Schema(['urn:date' => $date, 'urn:addr' => $addr, 'urn:parent' => $parent]);

        $php = (new ModelGenerator())->generate(
            $parent,
            $schema,
            false,
            'GeneratedFoo',
            'A generated container.',
        );

        self::assertNotEmpty(token_get_all($php, TOKEN_PARSE));
        self::assertStringContainsString('use ' . DateValue::class . ';', $php);
        self::assertStringContainsString('public ?DateValue $date = null,', $php);
        self::assertFalse(
            str_contains($php, '$addr'),
            'A string payload that also bears substructures is deferred to its own class, not a scalar.',
        );
    }

    /**
     * A substructure that is itself a container (it bears substructures) is normally deferred, but
     * once it is listed in the generator's reference map — its own generated class exists — it is
     * referenced as a typed property with its import, keyed and pluralised by cardinality. This is
     * how the roll-out closes the structure graph rather than dropping every nested container.
     */
    #[Test]
    public function itReferencesAGeneratedContainerSubstructure(): void
    {
        // BAR bears a substructure of its own, so without the reference map it would be deferred.
        $bar = new StructureDefinition(
            'urn:bar',
            'BAR',
            'http://www.w3.org/2001/XMLSchema#string',
            null,
            ['MEDI' => [new Substructure('urn:medi', Cardinality::fromToken('{0:1}'))]],
        );

        $medi   = new StructureDefinition('urn:medi', 'MEDI', 'https://gedcom.io/terms/v7/type-Enum', null, []);
        $parent = new StructureDefinition(
            'urn:parent',
            'FOO',
            null,
            null,
            ['BAR' => [new Substructure('urn:bar', Cardinality::fromToken('{0:M}'))]],
        );

        $schema = new Schema(['urn:bar' => $bar, 'urn:medi' => $medi, 'urn:parent' => $parent]);

        // The reference map states BAR already has a generated class (Bar, in the Source domain).
        $generatedByUri = [
            'urn:bar' => ['Bar', 'MagicSunday\\Gedcom\\Model\\Substructure\\Source\\Bar'],
        ];

        $php = (new ModelGenerator($generatedByUri))->generate(
            $parent,
            $schema,
            false,
            'GeneratedFoo',
            'A generated container referencing another generated container.',
        );

        self::assertNotEmpty(token_get_all($php, TOKEN_PARSE));
        self::assertStringContainsString('use MagicSunday\\Gedcom\\Model\\Substructure\\Source\\Bar;', $php);
        self::assertStringContainsString('@param list<Bar>', $php);
        self::assertStringContainsString('public array $bar = [],', $php);
    }

    /**
     * A single-cardinality reference maps to a nullable typed property rather than a list.
     */
    #[Test]
    public function itReferencesASingleGeneratedContainerAsNullable(): void
    {
        $bar = new StructureDefinition(
            'urn:bar',
            'BAR',
            'http://www.w3.org/2001/XMLSchema#string',
            null,
            ['MEDI' => [new Substructure('urn:medi', Cardinality::fromToken('{0:1}'))]],
        );

        $medi   = new StructureDefinition('urn:medi', 'MEDI', 'https://gedcom.io/terms/v7/type-Enum', null, []);
        $parent = new StructureDefinition(
            'urn:parent',
            'FOO',
            null,
            null,
            ['BAR' => [new Substructure('urn:bar', Cardinality::fromToken('{0:1}'))]],
        );

        $schema         = new Schema(['urn:bar' => $bar, 'urn:medi' => $medi, 'urn:parent' => $parent]);
        $generatedByUri = ['urn:bar' => ['Bar', 'MagicSunday\\Gedcom\\Model\\Substructure\\Source\\Bar']];

        $php = (new ModelGenerator($generatedByUri))->generate(
            $parent,
            $schema,
            false,
            'GeneratedFoo',
            'A generated container referencing a single generated container.',
        );

        self::assertNotEmpty(token_get_all($php, TOKEN_PARSE));
        self::assertStringContainsString('public ?Bar $bar = null,', $php);
    }

    /**
     * A structure carrying its own non-pointer payload (an event citation's enum value plus a ROLE
     * substructure) emits a typed `value` property for that line value alongside the substructure.
     */
    #[Test]
    public function itEmitsAValuePropertyForANonPointerPayload(): void
    {
        $even = new StructureDefinition(
            'urn:even',
            'EVEN',
            'https://gedcom.io/terms/v7/type-Enum',
            null,
            ['ROLE' => [new Substructure('urn:role', Cardinality::fromToken('{0:1}'))]],
        );

        $role   = new StructureDefinition('urn:role', 'ROLE', 'https://gedcom.io/terms/v7/type-Enum', null, []);
        $schema = new Schema(['urn:even' => $even, 'urn:role' => $role]);

        $php = (new ModelGenerator())->generate(
            $even,
            $schema,
            false,
            'GeneratedCitedEvent',
            'A generated cited event.',
        );

        self::assertNotEmpty(token_get_all($php, TOKEN_PARSE));
        self::assertStringContainsString('public ?string $value = null,', $php);
        self::assertStringContainsString('public ?string $role = null,', $php);
    }
}

<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\CurriculumBlock;
use OmekaTheme\Helper\ResultCardCurriculum;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Api;
use ReaAteTest\Helper\Fake\Item;
use ReaAteTest\Helper\Fake\Renderer;
use ReaAteTest\Helper\Fake\Value;

/** The curriculum of a resource as the result card and the item page show it. */
class CurriculumViewsTest extends TestCase
{
    private const PROPERTIES = ['schema:about', 'lrmi:educationalLevel', 'lrmi:teaches', 'dcterms:type'];

    /** @var Api */
    private $api;
    /** @var Item */
    private $resource;

    protected function setUp(): void
    {
        $eso = new Item(1, 'ESO', ['skos:notation' => ['ESO']]);
        $course3 = new Item(11, '3º ESO', ['cur:etapa' => [$eso], 'skos:notation' => ['S03']]);
        $course4 = new Item(12, '4º ESO', ['cur:etapa' => [$eso], 'skos:notation' => ['S04']]);
        $biology = new Item(20, 'Biología (ESO)', []);
        $biology3 = new Item(21, 'Biología · 3º ESO', ['cur:curso' => [$course3], 'cur:materia' => [$biology]]);
        $biology4 = new Item(22, 'Biología · 4º ESO', ['cur:curso' => [$course4], 'cur:materia' => [$biology]]);
        $cell = new Item(31, 'La célula', ['skos:notation' => ['SB1'], 'cur:materiaCurso' => [$biology3]]);

        $this->api = new Api([
            1 => $eso, 11 => $course3, 12 => $course4, 20 => $biology, 21 => $biology3, 22 => $biology4, 31 => $cell,
        ]);
        $this->resource = new Item(99, 'Partes de la célula', [
            'schema:about' => [$biology4, $biology3],
            'lrmi:educationalLevel' => [$course4, $course3],
            'lrmi:teaches' => [$cell],
            'lrmi:timeRequired' => ['45'],
            'dcterms:relation' => ['Ciencias'],
        ]);
    }

    private function renderer(array $settings = [], bool $filterLocale = false): Renderer
    {
        $status = new class {
            public function isSiteRequest(): bool
            {
                return true;
            }
        };
        return new Renderer([
            'api' => fn () => $this->api,
            'status' => static fn () => $status,
            'siteSetting' => static fn (string $id) => $id === 'filter_locale_values' && $filterLocale,
        ], $settings);
    }

    private function card(array $settings, array $properties = self::PROPERTIES): array
    {
        return (new ResultCardCurriculum())->setView($this->renderer($settings))
            ->prepare([$this->resource], $properties)->card($this->resource);
    }

    private function block(array $settings = [], bool $filterLocale = false, ?Item $resource = null): array
    {
        return (new CurriculumBlock())->setView($this->renderer($settings, $filterLocale))(
            $resource ?? $this->resource
        );
    }

    public function testTheCardShowsCoursesAndSubjectsWithTheirSaberes(): void
    {
        $card = $this->card([]);

        $this->assertSame(['3º ESO', '4º ESO'], array_column($card['courses'], 'label'));
        $this->assertSame(['Biología (ESO)'], array_column($card['rows'], 'label'));
        $this->assertSame(['SB1'], array_column($card['rows'][0]['aligned']['lrmi:teaches'], 'label'));
        $this->assertSame(['schema:about', 'lrmi:educationalLevel'], $card['terms']);
    }

    public function testWithTheAnchoringHiddenTheCardKeepsItsCoursesAndSkipsAQuery(): void
    {
        $this->card([]);
        $shown = $this->api->calls;
        $card = $this->card(['search_curriculum_anchor' => '0']);

        $this->assertSame(['3º ESO', '4º ESO'], array_column($card['courses'], 'label'));
        $this->assertSame($shown - 1, $this->api->calls - $shown);
    }

    public function testWithoutTheSubjectInTheSearchConfigurationTheModuleRendersAsUsual(): void
    {
        $empty = ['rows' => [], 'courses' => [], 'terms' => []];
        $this->assertSame($empty, $this->card([], ['lrmi:educationalLevel', 'lrmi:teaches']));
        $this->assertSame(0, $this->api->calls);
    }

    public function testTheBlockGroupsTheCurriculumAndListsTheRest(): void
    {
        $block = $this->block([
            'anclaje_properties' => "lrmi:educationalLevel\nschema:about\nlrmi:teaches\nlrmi:timeRequired\nex:none",
        ]);

        $this->assertSame(['Biología (ESO)'], array_column($block['rows'], 'label'));
        $this->assertSame(['lrmi:teaches' => 'Saberes básicos'], $block['alignedLabels']);
        $this->assertSame(['lrmi:timeRequired'], array_keys($block['properties']));
        $this->assertCount(1, $block['themes'], '«Temática» does not depend on the setting');
    }

    public function testWithoutTheLevelTheBlockIsAFlatListInTheOrderOfTheSetting(): void
    {
        $block = $this->block(['anclaje_properties' => "lrmi:timeRequired\nschema:about\ndcterms:relation"]);

        $this->assertSame([], $block['rows']);
        $this->assertSame(
            ['Tiempo estimado', 'Materia', 'Label of dcterms:relation'],
            array_column($block['properties'], 'label')
        );
    }

    public function testANeverSavedSettingUsesTheDefaultsAndAnEmptyOneTurnsTheBlockOff(): void
    {
        $this->assertNotSame([], $this->block()['rows']);

        $off = $this->block(['anclaje_properties' => '']);
        $this->assertSame([[], []], [$off['rows'], $off['properties']]);
    }

    /** Regression: Omeka gives null for a value without language, and all of them vanished. */
    public function testTheLocaleFilterKeepsValuesWithoutALanguage(): void
    {
        $this->assertNotSame([], $this->block([], true)['rows']);
        $this->assertCount(1, $this->block([], true)['themes']);

        $resource = new Item(98, 'Bilingüe', [
            'lrmi:educationalUse' => [
                new Value('Group work', null, 'en'),
                new Value('Trabajo en grupo', null, 'ES'),
                new Value('Debate'),
            ],
        ]);
        $block = $this->block(['anclaje_properties' => 'lrmi:educationalUse'], true, $resource);
        $this->assertSame(
            ['Trabajo en grupo', 'Debate'],
            array_map('strval', $block['properties']['lrmi:educationalUse']['values'])
        );
        $this->assertSame('es', $block['lang']);
        $this->assertNull($this->block()['lang']);
    }

    /** @return array<string, array{string, ?string, bool}> Rights, licence URI, whether the rights stay. */
    public static function rights(): array
    {
        $bySa = 'https://creativecommons.org/licenses/by-sa/4.0/';
        return [
            'same licence in English' => ['creative commons: attribution - share alike 4.0', $bySa, false],
            'same licence in Spanish' => ['Creative Commons Reconocimiento-CompartirIgual 4.0', $bySa, false],
            'same licence, short name' => ['CC BY-SA 4.0', $bySa, false],
            'another licence' => ['creative commons: attribution - non commercial 4.0', $bySa, true],
            'something else' => ['© Gobierno de Canarias', $bySa, true],
            'a sentence that adds something' => ['CC BY-SA 4.0 salvo las fotos; © de su autora', $bySa, true],
            'no licence' => ['creative commons: attribution - share alike 4.0', null, true],
            'a licence without badge' => ['CC BY-SA 4.0', 'https://example.org/licence', true],
        ];
    }

    #[DataProvider('rights')]
    public function testRightsThatRepeatTheLicenceAreLeftOut(string $rights, ?string $license, bool $stay): void
    {
        $values = ['dcterms:rights' => [new Value($rights)]];
        if ($license) {
            $values['dcterms:license'] = [new Value('', $license)];
        }
        $block = $this->block(['anclaje_properties' => 'dcterms:rights'], false, new Item(96, 'Recurso', $values));

        $this->assertSame($stay ? ['dcterms:rights'] : [], array_keys($block['properties']));
    }

    public function testTheLocaleFilterAlsoAppliesInsideTheSubjectCards(): void
    {
        $resource = new Item(97, 'Bilingüe', [
            'schema:about' => [new Item(21, 'Biología · 3º ESO', []), new Value('Biology', null, 'en')],
            'lrmi:educationalLevel' => [new Item(11, '3º ESO', [])],
            'lrmi:teaches' => [new Item(31, 'La célula', []), new Value('Cell theory', null, 'en')],
        ]);

        $rows = $this->block([], true, $resource)['rows'];
        $this->assertSame(['Biología (ESO)'], array_column($rows, 'label'));
        $this->assertSame(['SB1'], array_column($rows[0]['aligned']['lrmi:teaches'], 'label'));

        $all = $this->block([], false, $resource)['rows'];
        $this->assertSame(['Biología (ESO)', 'Biology', 'Otros'], array_column($all, 'label'));
    }
}

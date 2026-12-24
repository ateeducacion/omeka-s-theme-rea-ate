<?php

declare(strict_types=1);

namespace ReaAteTest\Helper;

use OmekaTheme\Helper\ThematicAxes;
use PHPUnit\Framework\TestCase;
use ReaAteTest\Helper\Fake\Api;
use ReaAteTest\Helper\Fake\Item;
use ReaAteTest\Helper\Fake\Value;
use ReaAteTest\Helper\Fake\View;

class ThematicAxesTest extends TestCase
{
    private ThematicAxes $helper;

    protected function setUp(): void
    {
        $this->helper = new ThematicAxes();
        $this->helper->setView(new View(new Api([]), []));
    }

    public function testLinkedAxesGetLinksAndLiteralsOnlyALabel(): void
    {
        $axis = new Item(9, 'Igualdad', [
            'skos:definition' => ['<p>Definición</p>'],
            'dcterms:description' => ['Descripción'],
        ]);

        $axes = ($this->helper)([new Value($axis), new Value('  Suelto '), new Value(' ')]);

        $this->assertCount(2, $axes);
        $this->assertSame('Igualdad', $axes[0]['label']);
        $this->assertSame('Definición', $axes[0]['description']);
        $this->assertSame('/item/9', $axes[0]['itemUrl']);
        $this->assertStringContainsString(
            'property[0][property]=dcterms:relation&property[0][type]=res&property[0][text]=9',
            urldecode($axes[0]['url'])
        );
        $this->assertSame(
            ['label' => 'Suelto', 'url' => null, 'itemUrl' => null, 'description' => ''],
            $axes[1]
        );
    }

    public function testUriShowsItsLabelOrItsAddress(): void
    {
        $uri = 'https://example.org/eje/1';
        $axes = ($this->helper)([new Value('Igualdad', $uri), new Value('', $uri)]);

        $this->assertSame(['Igualdad', $uri], array_column($axes, 'label'));
    }

    public function testDescriptionFallsBackToDctermsDescription(): void
    {
        $axis = new Item(9, 'Igualdad', ['dcterms:description' => ['Descripción']]);

        $this->assertSame('Descripción', ($this->helper)([new Value($axis)])[0]['description']);
    }
}

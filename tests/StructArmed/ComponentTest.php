<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed;

use Algoritma\CodingStandards\StructArmed\Component;
use Boundwize\StructArmed\Preset\PresetInterface;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class ComponentTest extends TestCase
{
    #[DataProvider('slugProvider')]
    public function testSlugIsLowerSnakeCase(string $name, string $expected): void
    {
        self::assertSame($expected, Component::byName($name, '/X$/', '/\\\X\\\/')->slug());
    }

    /**
     * @return \Generator<string, array{string, string}>
     */
    public static function slugProvider(): \Generator
    {
        yield 'single word' => ['Controller', 'controller'];
        yield 'two words' => ['EventSubscriber', 'event_subscriber'];
        yield 'spaces' => ['Form type', 'form_type'];
        yield 'acronym' => ['ApiController', 'api_controller'];
    }

    public function testNamedConstructorsExposeNameAndNamespacePattern(): void
    {
        $component = Component::byAncestor('Controller', ['Vendor\Base'], '/\\\Controller\\\/');

        self::assertSame('Controller', $component->name);
        self::assertSame('/\\\Controller\\\/', $component->namespacePattern);
    }
}

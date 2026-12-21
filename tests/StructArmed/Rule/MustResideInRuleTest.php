<?php

declare(strict_types=1);

namespace Algoritma\CodingStandardsTest\StructArmed\Rule;

use Algoritma\CodingStandards\StructArmed\Component;
use Algoritma\CodingStandards\StructArmed\Rule\MustResideInRule;
use Boundwize\StructArmed\Analyser\ClassNode;
use Boundwize\StructArmed\Preset\PresetInterface;
use PHPUnit\Framework\Attributes\RequiresMethod;
use PHPUnit\Framework\Attributes\RequiresPhp;
use PHPUnit\Framework\TestCase;

#[RequiresMethod(PresetInterface::class, 'apply')]
#[RequiresPhp('>=8.2')]
final class MustResideInRuleTest extends TestCase
{
    private const NAMESPACE_PATTERN = '/\\\Controller\\\/';

    public function testViolationWhenAncestorMatchesButNamespaceIsWrong(): void
    {
        $rule = new MustResideInRule(Component::byAncestor('Controller', ['Vendor\Base'], self::NAMESPACE_PATTERN));
        $node = $this->node('App\Misplaced\Thing', extends: 'Vendor\Base');

        self::assertTrue($rule->appliesTo($node));
        $violation = $rule->evaluate($node);
        self::assertNotNull($violation);
        self::assertSame('App\Misplaced\Thing', $violation->className);
        self::assertStringContainsString('Controller', $violation->message);
        self::assertStringContainsString(self::NAMESPACE_PATTERN, $violation->message);
    }

    public function testNoViolationInExpectedNamespace(): void
    {
        $rule = new MustResideInRule(Component::byAncestor('Controller', ['Vendor\Base'], self::NAMESPACE_PATTERN));
        $node = $this->node('App\Controller\Thing', extends: 'Vendor\Base');

        self::assertTrue($rule->appliesTo($node));
        self::assertNull($rule->evaluate($node));
    }

    public function testDoesNotApplyToUnmatchedClass(): void
    {
        $rule = new MustResideInRule(Component::byAncestor('Controller', ['Vendor\Base'], self::NAMESPACE_PATTERN));

        self::assertFalse($rule->appliesTo($this->node('App\Misplaced\Thing')));
    }

    public function testByNameUsesRegexOnFullyQualifiedName(): void
    {
        $rule = new MustResideInRule(Component::byName('Controller', '/Controller$/', self::NAMESPACE_PATTERN));

        self::assertTrue($rule->appliesTo($this->node('App\Misplaced\FooController')));
        self::assertFalse($rule->appliesTo($this->node('App\Misplaced\Foo')));
        self::assertNotNull($rule->evaluate($this->node('App\Misplaced\FooController')));
        self::assertNull($rule->evaluate($this->node('App\Controller\FooController')));
    }

    public function testByAttributeMatchesDeclarationAttribute(): void
    {
        $rule = new MustResideInRule(Component::byAttribute('Entity', ['Doctrine\ORM\Mapping\Entity'], '/\\\Entity\\\/'));

        $marked = $this->node('App\Misplaced\User', attributes: ['Doctrine\ORM\Mapping\Entity']);
        self::assertTrue($rule->appliesTo($marked));
        self::assertNotNull($rule->evaluate($marked));
        self::assertFalse($rule->appliesTo($this->node('App\Misplaced\Plain')));
    }

    public function testAncestorItselfIsNotFlagged(): void
    {
        $rule = new MustResideInRule(Component::byAncestor('Repository', ['Vendor\RepositoryInterface'], '/\\\Repository\\\/'));
        $interface = $this->node('Vendor\RepositoryInterface', isInterface: true);

        self::assertFalse($rule->appliesTo($interface));
    }

    public function testInterfaceTraitEnumAndAbstractClassAreNotComponents(): void
    {
        $byAncestor = new MustResideInRule(Component::byAncestor('Subscriber', ['Vendor\Base'], '/\\\Subscriber\\\/'));
        $byName = new MustResideInRule(Component::byName('Listener', '/Listener$/', '/\\\Listeners\\\/'));

        self::assertFalse($byAncestor->appliesTo($this->node('App\Contract\MySubscriber', extends: 'Vendor\Base', isInterface: true)));
        self::assertFalse($byAncestor->appliesTo($this->node('App\Common\BaseSubscriber', extends: 'Vendor\Base', isAbstract: true)));
        self::assertFalse($byName->appliesTo($this->node('App\Support\InteractsWithListener', isTrait: true)));
        self::assertFalse($byName->appliesTo($this->node('App\Enums\EventListener', isEnum: true)));
        self::assertTrue($byName->appliesTo($this->node('App\Misplaced\EventListener')));
    }

    public function testClassInGlobalNamespaceIsFlagged(): void
    {
        $rule = new MustResideInRule(Component::byAncestor('Controller', ['Vendor\Base'], self::NAMESPACE_PATTERN));
        $node = $this->node('Thing', extends: 'Vendor\Base');

        self::assertNotNull($rule->evaluate($node));
    }

    /**
     * @param list<string> $attributes
     */
    private function node(string $className, ?string $extends = null, array $attributes = [], bool $isInterface = false, bool $isAbstract = false, bool $isTrait = false, bool $isEnum = false): ClassNode
    {
        return new ClassNode(
            className: $className,
            file: '/tmp/' . str_replace('\\', '/', $className) . '.php',
            line: 1,
            layer: null,
            extends: $extends,
            isAbstract: $isAbstract,
            isFinal: false,
            isInterface: $isInterface,
            isReadonly: false,
            isTrait: $isTrait,
            isEnum: $isEnum,
            attributes: $attributes,
        );
    }
}

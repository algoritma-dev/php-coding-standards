<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed;

use Boundwize\StructArmed\Analyser\ClassNode;
use Boundwize\StructArmed\LayerMatcher\Matchers\AncestorMatcher;
use Boundwize\StructArmed\LayerMatcher\Matchers\AttributeMatcher;

/**
 * A kind of class a platform defines (controller, entity, ...): how to recognise it and in which
 * namespace it must live.
 */
final class Component
{
    private const BY_NAME = 'name';

    private const BY_ANCESTOR = 'ancestor';

    private const BY_ATTRIBUTE = 'attribute';

    /**
     * @param list<string> $criteria regex for BY_NAME (one item), class names for the others
     */
    private function __construct(
        public readonly string $name,
        public readonly string $namespacePattern,
        private readonly string $kind,
        private readonly array $criteria,
    ) {}

    /**
     * @param string $namePattern regex matched against the fully qualified class name
     */
    public static function byName(string $name, string $namePattern, string $namespacePattern): self
    {
        return new self($name, $namespacePattern, self::BY_NAME, [$namePattern]);
    }

    /**
     * @param list<string> $ancestors parent classes or interfaces, directly or through other parents
     */
    public static function byAncestor(string $name, array $ancestors, string $namespacePattern): self
    {
        return new self($name, $namespacePattern, self::BY_ANCESTOR, $ancestors);
    }

    /**
     * @param list<string> $attributes attributes on the declaration itself (PHP does not inherit them)
     */
    public static function byAttribute(string $name, array $attributes, string $namespacePattern): self
    {
        return new self($name, $namespacePattern, self::BY_ATTRIBUTE, $attributes);
    }

    /**
     * Lower snake case name, used in rule keys: "Form type" => "form_type".
     */
    public function slug(): string
    {
        $words = (string) preg_replace('/(?<=[a-z0-9])(?=[A-Z])|[\s\-]+/', '_', $this->name);

        return strtolower($words);
    }

    /**
     * Only concrete classes are components: interfaces, traits, enums and abstract bases (shared contracts and
     * base classes) may live anywhere.
     */
    public function matches(ClassNode $classNode): bool
    {
        if (! $classNode->isClass() || $classNode->isAbstract) {
            return false;
        }

        return match ($this->kind) {
            self::BY_NAME => $classNode->nameMatches($this->criteria[0], isFullName: true),
            self::BY_ANCESTOR => (new AncestorMatcher(...$this->criteria))->matches($classNode),
            default => (new AttributeMatcher(...$this->criteria))->matches($classNode),
        };
    }
}

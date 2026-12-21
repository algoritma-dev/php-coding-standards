<?php

declare(strict_types=1);

namespace Algoritma\CodingStandards\StructArmed\Rule;

use Algoritma\CodingStandards\StructArmed\Component;
use Boundwize\StructArmed\Analyser\ClassNode;
use Boundwize\StructArmed\Rule\RuleInterface;
use Boundwize\StructArmed\Rule\RuleViolation;

final class MustResideInRule implements RuleInterface
{
    public function __construct(private readonly Component $component) {}

    public function appliesTo(ClassNode $classNode): bool
    {
        return $this->component->matches($classNode);
    }

    public function evaluate(ClassNode $classNode): ?RuleViolation
    {
        if (preg_match($this->component->namespacePattern, $classNode->className) === 1) {
            return null;
        }

        return new RuleViolation(
            message: \sprintf(
                '%s [%s] is a %s: its namespace must match [%s]',
                $classNode->getType(),
                $classNode->className,
                $this->component->name,
                $this->component->namespacePattern,
            ),
            file: $classNode->file,
            line: $classNode->line,
            className: $classNode->className,
            layer: $classNode->layer,
        );
    }
}

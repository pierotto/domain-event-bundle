<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Http\Request;

use Symfony\Component\HttpFoundation\RequestStack;

class LocaleContext
{
    public function __construct(
        private readonly RequestStack $requestStack,
        private readonly string $fallbackLocale,
    ) {
    }

    public function get(): string
    {
        $request = $this->requestStack->getCurrentRequest();

        return $request?->getLocale() ?? $this->fallbackLocale;
    }
}

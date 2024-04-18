<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Domain\Service;

use Symfony\Component\HttpFoundation\RequestStack;

class Localization
{
    public function __construct(
        private readonly string $fallbackLocale,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function getLocale(): string
    {
        $request = $this->requestStack->getMainRequest();
        if (null === $request) {
            return $this->fallbackLocale;
        }

        return $request->getLocale();
    }
}

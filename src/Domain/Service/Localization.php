<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Domain\Service;

class Localization
{

	public function __construct(
		private readonly string $fallbackLocale,
		private readonly \Symfony\Component\HttpFoundation\RequestStack $requestStack,
	)
	{
	}


	public function getLocale(): string
	{
		$request = $this->requestStack->getMainRequest();
		if ($request === NULL) {
			return $this->fallbackLocale;
		}

		return $request->getLocale();
	}

}

<?php declare(strict_types = 1);

namespace Pierotto\DomainEventBundle\Infrastructure\Normalizer;

class EntityInterfaceNormalizer
	implements \Symfony\Component\Serializer\Normalizer\NormalizerInterface,
	\Symfony\Component\Serializer\Normalizer\DenormalizerInterface,
	\Symfony\Component\Serializer\SerializerAwareInterface
{

	use \Symfony\Component\Serializer\SerializerAwareTrait;


	/**
	 * @param \Pierotto\DomainEventBundle\Domain\Event\EventInterface $object
	 */
	public function normalize(mixed $object, ?string $format = NULL, array $context = []): array|string|int|float|bool|\ArrayObject|null
	{
		$context['without_entity_interface_normalization'] = TRUE;

		return [
			'__class' => \get_class($object),
			'data' => $this->serializer->normalize($object, $format, $context),
		];
	}


	public function supportsNormalization(mixed $data, ?string $format = NULL, array $context = []): bool
	{
		if (isset($context['without_entity_interface_normalization'])) {
			return FALSE;
		}

		return $data instanceof \Pierotto\DomainEventBundle\Domain\Event\EventInterface;
	}


	public function denormalize(mixed $data, string $type, ?string $format = NULL, array $context = []): array|string|int|float|bool|\ArrayObject|null
	{
		if (isset($data['__class']) === FALSE) {
			return $this->serializer->denormalize($data, $type, $format, $context);
		}

		$className = $data['__class'];
		$normalizedData = $data['data'] ?? [];

		return $this->serializer->denormalize($normalizedData, $className, $format, $context);
	}


	public function supportsDenormalization(mixed $data, string $type, ?string $format = NULL, array $context = []): bool
	{
		return $type === \Pierotto\DomainEventBundle\Domain\Event\EventInterface::class;
	}


	public function getSupportedTypes(?string $format): array
	{
		return [
			'*' => FALSE,
		];
	}

}

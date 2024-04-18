<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Normalizer;

use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;
use Symfony\Component\Serializer\SerializerAwareInterface;
use Symfony\Component\Serializer\SerializerAwareTrait;

class EntityInterfaceNormalizer implements
    NormalizerInterface,
    DenormalizerInterface,
    SerializerAwareInterface
{
    use SerializerAwareTrait;

    /**
     * @param \Pierotto\DomainEventBundle\Domain\Event\EventInterface $object
     */
    public function normalize(mixed $object, ?string $format = null, array $context = []): array
    {
        $context['without_entity_interface_normalization'] = true;

        return [
            '__class' => $object::class,
            'data' => $this->serializer->normalize($object, $format, $context),
        ];
    }

    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        if (isset($context['without_entity_interface_normalization'])) {
            return false;
        }

        return $data instanceof \Pierotto\DomainEventBundle\Domain\Event\EventInterface;
    }

    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        if (false === isset($data['__class'])) {
            return $this->serializer->denormalize($data, $type, $format, $context);
        }

        $className = $data['__class'];
        $normalizedData = $data['data'] ?? [];

        return $this->serializer->denormalize($normalizedData, $className, $format, $context);
    }

    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return \Pierotto\DomainEventBundle\Domain\Event\EventInterface::class === $type;
    }

    public function getSupportedTypes(?string $format): array
    {
        return [
            '*' => false,
        ];
    }
}

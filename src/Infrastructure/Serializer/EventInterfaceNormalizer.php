<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Infrastructure\Serializer;

use Pierotto\DomainEventBundle\Domain\Event\EventInterface;
use Symfony\Component\Serializer\Exception\UnexpectedValueException;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\DenormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\DenormalizerInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareInterface;
use Symfony\Component\Serializer\Normalizer\NormalizerAwareTrait;
use Symfony\Component\Serializer\Normalizer\NormalizerInterface;

class EventInterfaceNormalizer implements
    NormalizerInterface,
    DenormalizerInterface,
    NormalizerAwareInterface,
    DenormalizerAwareInterface
{
    use DenormalizerAwareTrait;
    use NormalizerAwareTrait;

    /**
     * @param EventInterface $data
     * @param array<string, mixed> $context
     *
     * @return array<string, mixed>
     */
    public function normalize(mixed $data, ?string $format = null, array $context = []): array
    {
        $context['without_entity_interface_normalization'] = true;

        return [
            '__class' => $data::class,
            'data' => $this->normalizer->normalize($data, $format, $context),
        ];
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsNormalization(mixed $data, ?string $format = null, array $context = []): bool
    {
        if (isset($context['without_entity_interface_normalization'])) {
            return false;
        }

        return $data instanceof EventInterface;
    }

    /**
     * @param array<string, mixed> $context
     */
    public function denormalize(mixed $data, string $type, ?string $format = null, array $context = []): mixed
    {
        $className = \is_array($data) ? ($data['__class'] ?? null) : null;

        if (!\is_string($className) || !\is_subclass_of($className, EventInterface::class)) {
            throw new UnexpectedValueException(\sprintf('The "__class" key must contain a class implementing "%s".', EventInterface::class));
        }

        $normalizedData = $data['data'] ?? [];

        return $this->denormalizer->denormalize($normalizedData, $className, $format, $context);
    }

    /**
     * @param array<string, mixed> $context
     */
    public function supportsDenormalization(mixed $data, string $type, ?string $format = null, array $context = []): bool
    {
        return EventInterface::class === $type;
    }

    /**
     * @return array<string, bool>
     */
    public function getSupportedTypes(?string $format): array
    {
        return [
            EventInterface::class => false,
        ];
    }
}

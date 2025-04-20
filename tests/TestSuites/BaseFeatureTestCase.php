<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Pierotto\DomainEventBundle\Tests\Fixtures\Model\EntityWithIdInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Symfony\Component\DependencyInjection\Container;

abstract class BaseFeatureTestCase extends KernelTestCase
{
    protected static bool $schemaCreated = false;

    protected static Container $container;

    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        if (!isset(self::$container)) {
            self::bootKernel();
            self::$container = self::getContainer();
        }

        /** @var EntityManagerInterface $em */
        $em = self::$container->get(EntityManagerInterface::class);
        $this->em = $em;

        if (!self::$schemaCreated) {
            $metadata = $em->getMetadataFactory()->getAllMetadata();

            $tool = new SchemaTool($em);
            $tool->dropSchema($metadata);
            $tool->createSchema($metadata);

            $this->em = $em;

            self::$schemaCreated = true;
        }

        parent::setUp();
    }

    protected function refresh(EntityWithIdInterface $entity): EntityWithIdInterface
    {
        /** @var EntityManagerInterface $em */
        $em = self::$container->get(EntityManagerInterface::class);
        $em->clear();

        $refreshed = $em->getRepository($entity::class)->find($entity->getId());

        if (!$refreshed) {
            throw new \RuntimeException(\sprintf('Entity of class %s with ID %s not found.', $entity::class, $entity->getId()));
        }

        return $refreshed;
    }

    protected function getTestEventCollector(): TestEventCollector
    {
        /** @var TestEventCollector $service */
        $service = self::$container->get(TestEventCollector::class);

        return $service;
    }

    protected function tearDown(): void
    {
        $this->getTestEventCollector()->clearEvents();

        // We intentionally do not call parent::tearDown() here,
        // because it would shut down the Symfony kernel and reset the container.
    }
}

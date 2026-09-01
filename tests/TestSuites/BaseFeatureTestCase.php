<?php

declare(strict_types=1);

namespace Pierotto\DomainEventBundle\Tests\TestSuites;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use Pierotto\DomainEventBundle\Tests\Fixtures\Model\EntityWithIdInterface;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;

abstract class BaseFeatureTestCase extends KernelTestCase
{
    protected static bool $schemaCreated = false;

    protected EntityManagerInterface $em;

    protected function setUp(): void
    {
        parent::setUp();

        /** @var EntityManagerInterface $em */
        $em = self::getContainer()->get(EntityManagerInterface::class);
        $this->em = $em;

        if (!self::$schemaCreated) {
            $metadata = $em->getMetadataFactory()->getAllMetadata();

            $tool = new SchemaTool($em);
            $tool->dropSchema($metadata);
            $tool->createSchema($metadata);

            self::$schemaCreated = true;
        }
    }

    protected function refresh(EntityWithIdInterface $entity): EntityWithIdInterface
    {
        $this->em->clear();

        $refreshed = $this->em->getRepository($entity::class)->find($entity->getId());

        if (!$refreshed) {
            throw new \RuntimeException(\sprintf('Entity of class %s with ID %s not found.', $entity::class, $entity->getId()));
        }

        return $refreshed;
    }

    protected function getTestEventCollector(): TestEventCollector
    {
        /** @var TestEventCollector $service */
        $service = self::getContainer()->get(TestEventCollector::class);

        return $service;
    }

    protected function tearDown(): void
    {
        $this->getTestEventCollector()->clearEvents();

        parent::tearDown();
    }
}

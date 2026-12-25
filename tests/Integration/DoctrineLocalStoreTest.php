<?php

namespace Wexample\SymfonyDataSync\Tests\Integration;

use Doctrine\ORM\EntityManagerInterface;
use Doctrine\ORM\Tools\SchemaTool;
use stdClass;
use Symfony\Bundle\FrameworkBundle\Test\KernelTestCase;
use Wexample\SymfonyDataSync\Class\FieldMapping;
use Wexample\SymfonyDataSync\Class\LocalItem;
use Wexample\SymfonyDataSync\Class\SyncDefinition;
use Wexample\SymfonyDataSync\Entity\SyncLink;
use Wexample\SymfonyDataSync\Service\DoctrineLocalStore;
use Wexample\SymfonyDataSync\Testing\InMemoryLinkStore;
use Wexample\SymfonyDataSync\Testing\InMemoryRemoteAdapter;

/**
 * The default store on a table of the test kernel — the bundle's own, its
 * rows standing for an application's entities: those of one organization
 * covered by the definition, the others not.
 */
class DoctrineLocalStoreTest extends KernelTestCase
{
    public function testAnEntityTheFilterLeavesOutIsNotFoundByItsIdEither(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $covered = new SyncLink('ours', stdClass::class, 'u1', 'r1');
        $leftOut = new SyncLink('theirs', stdClass::class, 'u2', 'r2');
        $entityManager->persist($covered);
        $entityManager->persist($leftOut);
        $entityManager->flush();

        $store = new DoctrineLocalStore($entityManager);
        $definition = new SyncDefinition(
            'members',
            SyncLink::class,
            new InMemoryRemoteAdapter(),
            $store,
            new InMemoryLinkStore(),
            fields: [new FieldMapping('remoteId', 'id')],
            localFilter: ['definitionKey' => 'ours'],
        );

        $this->assertSame(
            [(string) $covered->getId()],
            array_map(static fn (LocalItem $item): string => $item->id, [...$store->list($definition)])
        );
        $this->assertSame('r1', $store->find($definition, (string) $covered->getId())?->get('remoteId'));

        // Named by its id, as a hand-made link or `--local-id` does: it is
        // no more the definition's than when everything is listed.
        $this->assertNull($store->find($definition, (string) $leftOut->getId()));
    }

    public function testWithoutAFilterEveryEntityOfTheClassIsFound(): void
    {
        $entityManager = self::getContainer()->get(EntityManagerInterface::class);
        (new SchemaTool($entityManager))->createSchema($entityManager->getMetadataFactory()->getAllMetadata());

        $link = new SyncLink('theirs', stdClass::class, 'u2', 'r2');
        $entityManager->persist($link);
        $entityManager->flush();

        $store = new DoctrineLocalStore($entityManager);
        $definition = new SyncDefinition('members', SyncLink::class, new InMemoryRemoteAdapter(), $store, new InMemoryLinkStore(), fields: [new FieldMapping('remoteId', 'id')]);

        $this->assertSame('r2', $store->find($definition, (string) $link->getId())?->get('remoteId'));
        $this->assertNull($store->find($definition, '0199a0a0-0000-7000-8000-000000000000'));
    }
}

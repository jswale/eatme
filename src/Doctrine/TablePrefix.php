<?php

namespace App\Doctrine;

use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\LoadClassMetadataEventArgs;
use Doctrine\ORM\Events;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

#[AsDoctrineListener(event: Events::loadClassMetadata)]
class TablePrefix
{
    public function __construct(#[Autowire('%env(DATABASE_TABLE_PREFIX)%')] private string $prefix)
    {
    }

    public function loadClassMetadata(LoadClassMetadataEventArgs $args): void
    {
        $metadata = $args->getClassMetadata();
        $metadata->setPrimaryTable(['name' => $this->prefix.$metadata->getTableName()]);

        foreach ($metadata->associationMappings as $mapping) {
            if ($mapping->isManyToManyOwningSide()) {
                $mapping->joinTable->name = $this->prefix.$mapping->joinTable->name;
            }
        }
    }
}

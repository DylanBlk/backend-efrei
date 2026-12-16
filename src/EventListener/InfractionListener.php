<?php

namespace App\EventListener;

use App\Entity\Infraction;
use App\Service\SuspensionService;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsEntityListener;
use Doctrine\ORM\Events;

#[AsEntityListener(event: Events::prePersist, method: 'prePersist', entity: Infraction::class)]
class InfractionListener
{
    public function __construct(private SuspensionService $suspensionService)
    {
    }

    public function prePersist(Infraction $infraction): void
    {
        $this->suspensionService->appliquer($infraction);
    }
}

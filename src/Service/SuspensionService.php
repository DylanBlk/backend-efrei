<?php

namespace App\Service;

use App\Entity\Infraction;
use Psr\Log\LoggerInterface;

class SuspensionService
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function appliquer(Infraction $infraction): void
    {
        $pilote = $infraction->getPilote();
        if ($pilote == null) {
            return;
        }

        if ($infraction->getPoints() != null) {
            $points = $pilote->getPointsLicence() - $infraction->getPoints();
            if ($points < 0) {
                $points = 0;
            }
            $pilote->setPointsLicence($points);
        }

        if ($pilote->getPointsLicence() < 1) {
            $pilote->setStatut('suspendu');
            $this->logger->info('Pilote suspendu', ['pilote' => $pilote->getId()]);
        }
    }
}

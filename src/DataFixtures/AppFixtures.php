<?php

namespace App\DataFixtures;

use App\Entity\Ecurie;
use App\Entity\Moteur;
use App\Entity\Pilote;
use Doctrine\Bundle\FixturesBundle\Fixture;
use Doctrine\Persistence\ObjectManager;

class AppFixtures extends Fixture
{
    public function load(ObjectManager $manager): void
    {
        $donnees = [
            ['Scuderia Ferrari', 'Ferrari', [
                ['Charles', 'Leclerc', '2018-03-25', 'titulaire'],
                ['Lewis', 'Hamilton', '2007-03-18', 'titulaire'],
                ['Antonio', 'Giovinazzi', '2017-03-26', 'reserviste'],
            ]],
            ['McLaren', 'Mercedes', [
                ['Lando', 'Norris', '2019-03-17', 'titulaire'],
                ['Oscar', 'Piastri', '2023-03-05', 'titulaire'],
                ['Pato', "O'Ward", '2024-11-01', 'reserviste'],
            ]],
            ['Red Bull Racing', 'Honda RBPT', [
                ['Max', 'Verstappen', '2015-03-15', 'titulaire'],
                ['Yuki', 'Tsunoda', '2021-03-28', 'titulaire'],
                ['Ayumu', 'Iwasa', '2024-05-01', 'reserviste'],
            ]],
            ['Alpine', 'Renault', [
                ['Pierre', 'Gasly', '2017-10-01', 'titulaire'],
                ['Franco', 'Colapinto', '2024-09-01', 'titulaire'],
                ['Paul', 'Aron', '2025-01-01', 'reserviste'],
            ]],
            ['Williams Racing', 'Mercedes AMG', [
                ['Alexander', 'Albon', '2019-03-17', 'titulaire'],
                ['Carlos', 'Sainz', '2015-03-15', 'titulaire'],
                ['Luke', 'Browning', '2025-01-01', 'reserviste'],
            ]],
        ];

        foreach ($donnees as $ligne) {
            $moteur = new Moteur();
            $moteur->setMarque($ligne[1]);
            $manager->persist($moteur);

            $ecurie = new Ecurie();
            $ecurie->setNom($ligne[0]);
            $ecurie->setMoteur($moteur);
            $manager->persist($ecurie);

            foreach ($ligne[2] as $infos) {
                $pilote = new Pilote();
                $pilote->setPrenom($infos[0]);
                $pilote->setNom($infos[1]);
                $pilote->setDateDebut(new \DateTime($infos[2]));
                $pilote->setStatut($infos[3]);
                $pilote->setPointsLicence(12);
                $ecurie->addPilote($pilote);
                $manager->persist($pilote);
            }
        }

        $manager->flush();
    }
}

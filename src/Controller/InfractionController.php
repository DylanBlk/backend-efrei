<?php

namespace App\Controller;

use App\Entity\Infraction;
use App\Repository\EcurieRepository;
use App\Repository\InfractionRepository;
use App\Repository\PiloteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class InfractionController extends AbstractController
{
    #[Route('/api/infractions', name: 'infractions_liste', methods: ['GET'])]
    public function liste(Request $request, InfractionRepository $infractionRepository): JsonResponse
    {
        $ecurie = $request->query->get('ecurie');
        $pilote = $request->query->get('pilote');
        $date = $request->query->get('date');

        $ecurieId = null;
        if ($ecurie !== null) {
            if (!ctype_digit($ecurie)) {
                return $this->json(['erreur' => 'Le filtre ecurie doit être un entier'], 400);
            }
            $ecurieId = (int) $ecurie;
        }

        $piloteId = null;
        if ($pilote !== null) {
            if (!ctype_digit($pilote)) {
                return $this->json(['erreur' => 'Le filtre pilote doit être un entier'], 400);
            }
            $piloteId = (int) $pilote;
        }

        $dateFiltre = null;
        if ($date !== null) {
            $dateFiltre = \DateTime::createFromFormat('Y-m-d', $date);
            if ($dateFiltre == false || $dateFiltre->format('Y-m-d') != $date) {
                return $this->json(['erreur' => 'Le filtre date doit être au format AAAA-MM-JJ'], 400);
            }
        }

        $infractions = $infractionRepository->rechercher($ecurieId, $piloteId, $dateFiltre);

        $resultat = [];
        foreach ($infractions as $infraction) {
            $resultat[] = $this->infractionEnTableau($infraction);
        }

        return $this->json($resultat, 200);
    }

    #[Route('/api/infractions', name: 'infractions_ajout', methods: ['POST'])]
    #[IsGranted('ROLE_ADMIN')]
    public function ajouter(Request $request, PiloteRepository $piloteRepository, EcurieRepository $ecurieRepository, EntityManagerInterface $em, ValidatorInterface $validator, LoggerInterface $logger): JsonResponse
    {
        $donnees = json_decode($request->getContent(), true);
        if (!is_array($donnees)) {
            return $this->json(['erreur' => 'JSON invalide'], 400);
        }

        if (isset($donnees['piloteId']) && isset($donnees['ecurieId'])) {
            return $this->json(['erreur' => 'Choisir un pilote OU une écurie, pas les deux'], 400);
        }

        if (!isset($donnees['piloteId']) && !isset($donnees['ecurieId'])) {
            return $this->json(['erreur' => 'Il faut un piloteId ou un ecurieId'], 400);
        }

        if (!isset($donnees['points']) && !isset($donnees['amende'])) {
            return $this->json(['erreur' => 'Il faut des points de pénalité et/ou une amende'], 400);
        }

        $infraction = new Infraction();

        if (!isset($donnees['nomCourse']) || !is_string($donnees['nomCourse'])) {
            return $this->json(['erreur' => 'Le nom de la course est obligatoire'], 400);
        }
        $infraction->setNomCourse($donnees['nomCourse']);

        if (!isset($donnees['description']) || !is_string($donnees['description'])) {
            return $this->json(['erreur' => 'La description est obligatoire'], 400);
        }
        $infraction->setDescription($donnees['description']);

        if (isset($donnees['date'])) {
            $date = \DateTime::createFromFormat('Y-m-d', (string) $donnees['date']);
            if ($date == false) {
                return $this->json(['erreur' => 'La date doit être au format AAAA-MM-JJ'], 400);
            }
            $date->setTime(0, 0, 0);
        } else {
            $date = new \DateTime();
        }
        $infraction->setDate($date);

        if (isset($donnees['points'])) {
            if (!is_int($donnees['points'])) {
                return $this->json(['erreur' => 'Les points doivent être un entier'], 400);
            }
            if ($donnees['points'] > 12) {
                return $this->json(['erreur' => 'Impossible de dépasser 12 points de pénalité'], 400);
            }
            $infraction->setPoints($donnees['points']);
        }

        if (isset($donnees['amende'])) {
            if (!is_int($donnees['amende']) && !is_float($donnees['amende'])) {
                return $this->json(['erreur' => "L'amende doit être un nombre"], 400);
            }
            $infraction->setAmende((float) $donnees['amende']);
        }

        if (isset($donnees['piloteId'])) {
            if (!is_int($donnees['piloteId'])) {
                return $this->json(['erreur' => "L'id du pilote doit être un entier"], 400);
            }
            $pilote = $piloteRepository->find($donnees['piloteId']);
            if ($pilote == null) {
                return $this->json(['erreur' => 'Pilote introuvable'], 404);
            }
            if ($infraction->getPoints() != null && $infraction->getPoints() > $pilote->getPointsLicence()) {
                return $this->json(['erreur' => 'Impossible de dépasser 12 points de pénalité pour ce pilote'], 400);
            }
            $infraction->setPilote($pilote);
        }

        if (isset($donnees['ecurieId'])) {
            if (!is_int($donnees['ecurieId'])) {
                return $this->json(['erreur' => "L'id de l'écurie doit être un entier"], 400);
            }
            $ecurie = $ecurieRepository->find($donnees['ecurieId']);
            if ($ecurie == null) {
                return $this->json(['erreur' => 'Écurie introuvable'], 404);
            }
            $infraction->setEcurie($ecurie);
        }

        $erreurs = $validator->validate($infraction);
        if (count($erreurs) > 0) {
            $messages = [];
            foreach ($erreurs as $erreur) {
                $messages[$erreur->getPropertyPath()] = $erreur->getMessage();
            }

            return $this->json(['erreurs' => $messages], 400);
        }

        $em->persist($infraction);
        $em->flush();

        $logger->info('Infraction ajoutée', ['infraction' => $infraction->getId()]);

        return $this->json($this->infractionEnTableau($infraction), 201);
    }

    private function infractionEnTableau(Infraction $infraction): array
    {
        $pilote = null;
        if ($infraction->getPilote() != null) {
            $pilote = [
                'id' => $infraction->getPilote()->getId(),
                'prenom' => $infraction->getPilote()->getPrenom(),
                'nom' => $infraction->getPilote()->getNom(),
                'pointsLicence' => $infraction->getPilote()->getPointsLicence(),
                'statut' => $infraction->getPilote()->getStatut(),
            ];
        }

        $ecurie = null;
        if ($infraction->getEcurie() != null) {
            $ecurie = [
                'id' => $infraction->getEcurie()->getId(),
                'nom' => $infraction->getEcurie()->getNom(),
            ];
        }

        return [
            'id' => $infraction->getId(),
            'nomCourse' => $infraction->getNomCourse(),
            'description' => $infraction->getDescription(),
            'date' => $infraction->getDate()->format('Y-m-d H:i:s'),
            'points' => $infraction->getPoints(),
            'amende' => $infraction->getAmende(),
            'pilote' => $pilote,
            'ecurie' => $ecurie,
        ];
    }
}

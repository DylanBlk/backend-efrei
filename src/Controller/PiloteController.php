<?php

namespace App\Controller;

use App\Entity\Pilote;
use App\Repository\EcurieRepository;
use App\Repository\PiloteRepository;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Validator\Validator\ValidatorInterface;

class PiloteController extends AbstractController
{
    #[Route('/api/pilotes/titulaires', name: 'pilotes_titulaires', methods: ['GET'])]
    public function titulaires(PiloteRepository $piloteRepository): JsonResponse
    {
        $pilotes = $piloteRepository->findBy(['statut' => 'titulaire']);

        $resultat = [];
        foreach ($pilotes as $pilote) {
            $resultat[] = $this->piloteEnTableau($pilote);
        }

        return $this->json($resultat, 200);
    }

    #[Route('/api/ecuries/{id}/pilotes/{piloteId}', name: 'ecurie_modifier_pilote', methods: ['PATCH'], requirements: ['id' => '\d+', 'piloteId' => '\d+'])]
    public function modifier(int $id, int $piloteId, Request $request, EcurieRepository $ecurieRepository, PiloteRepository $piloteRepository, EntityManagerInterface $em, ValidatorInterface $validator, LoggerInterface $logger): JsonResponse
    {
        $ecurie = $ecurieRepository->find($id);
        if ($ecurie == null) {
            return $this->json(['erreur' => 'Écurie introuvable'], 404);
        }

        $pilote = $piloteRepository->find($piloteId);
        if ($pilote == null || $pilote->getEcurie()->getId() != $ecurie->getId()) {
            return $this->json(['erreur' => 'Pilote introuvable dans cette écurie'], 404);
        }

        $donnees = json_decode($request->getContent(), true);
        if (!is_array($donnees)) {
            return $this->json(['erreur' => 'JSON invalide'], 400);
        }

        if (isset($donnees['prenom'])) {
            if (!is_string($donnees['prenom'])) {
                return $this->json(['erreur' => 'Le prénom doit être une chaîne'], 400);
            }
            $pilote->setPrenom($donnees['prenom']);
        }

        if (isset($donnees['nom'])) {
            if (!is_string($donnees['nom'])) {
                return $this->json(['erreur' => 'Le nom doit être une chaîne'], 400);
            }
            $pilote->setNom($donnees['nom']);
        }

        if (isset($donnees['pointsLicence'])) {
            if (!is_int($donnees['pointsLicence'])) {
                return $this->json(['erreur' => 'Les points doivent être un entier'], 400);
            }
            $pilote->setPointsLicence($donnees['pointsLicence']);
        }

        if (isset($donnees['dateDebut'])) {
            $date = \DateTime::createFromFormat('Y-m-d', (string) $donnees['dateDebut']);
            if ($date == false) {
                return $this->json(['erreur' => 'La date doit être au format AAAA-MM-JJ'], 400);
            }
            $pilote->setDateDebut($date);
        }

        $nouvelleEcurie = $ecurie;
        if (isset($donnees['ecurieId'])) {
            if (!is_int($donnees['ecurieId'])) {
                return $this->json(['erreur' => "L'id de l'écurie doit être un entier"], 400);
            }
            $nouvelleEcurie = $ecurieRepository->find($donnees['ecurieId']);
            if ($nouvelleEcurie == null) {
                return $this->json(['erreur' => 'Nouvelle écurie introuvable'], 404);
            }
        }

        if (isset($donnees['statut'])) {
            if (!in_array($donnees['statut'], ['titulaire', 'reserviste'], true)) {
                return $this->json(['erreur' => 'Le statut doit être titulaire ou reserviste'], 400);
            }
            $pilote->setStatut($donnees['statut']);
        }

        $nbPilotes = 0;
        $nbTitulaires = 0;
        foreach ($nouvelleEcurie->getPilotes() as $autre) {
            if ($autre->getId() != $pilote->getId()) {
                $nbPilotes++;
                if ($autre->getStatut() == 'titulaire') {
                    $nbTitulaires++;
                }
            }
        }

        if ($nbPilotes >= 3) {
            return $this->json(['erreur' => 'Une écurie ne peut pas avoir plus de 3 pilotes'], 400);
        }

        if ($pilote->getStatut() == 'titulaire' && $nbTitulaires >= 2) {
            return $this->json(['erreur' => 'Une écurie ne peut pas avoir plus de 2 titulaires'], 400);
        }

        if ($nouvelleEcurie->getId() != $ecurie->getId()) {
            $ecurie->removePilote($pilote);
            $nouvelleEcurie->addPilote($pilote);
        }

        $erreurs = $validator->validate($pilote);
        if (count($erreurs) > 0) {
            $messages = [];
            foreach ($erreurs as $erreur) {
                $messages[$erreur->getPropertyPath()] = $erreur->getMessage();
            }

            return $this->json(['erreurs' => $messages], 400);
        }

        $em->flush();

        $logger->info('Pilote modifié', ['pilote' => $pilote->getId()]);

        return $this->json($this->piloteEnTableau($pilote), 200);
    }

    private function piloteEnTableau(Pilote $pilote): array
    {
        return [
            'id' => $pilote->getId(),
            'prenom' => $pilote->getPrenom(),
            'nom' => $pilote->getNom(),
            'pointsLicence' => $pilote->getPointsLicence(),
            'dateDebut' => $pilote->getDateDebut()->format('Y-m-d'),
            'statut' => $pilote->getStatut(),
            'ecurie' => [
                'id' => $pilote->getEcurie()->getId(),
                'nom' => $pilote->getEcurie()->getNom(),
                'moteur' => $pilote->getEcurie()->getMoteur()->getMarque(),
            ],
        ];
    }
}

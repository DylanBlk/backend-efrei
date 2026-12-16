<?php

namespace App\EventListener;

use Psr\Log\LoggerInterface;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\HttpKernel\Exception\MethodNotAllowedHttpException;
use Symfony\Component\HttpKernel\Exception\NotFoundHttpException;

#[AsEventListener(event: 'kernel.exception')]
class ExceptionListener
{
    public function __construct(private LoggerInterface $logger)
    {
    }

    public function __invoke(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();

        $this->logger->error($exception->getMessage(), [
            'fichier' => $exception->getFile(),
            'ligne' => $exception->getLine(),
            'url' => $event->getRequest()->getPathInfo(),
        ]);

        if ($exception instanceof NotFoundHttpException) {
            $code = 404;
            $message = 'Ressource introuvable';
        } elseif ($exception instanceof MethodNotAllowedHttpException) {
            $code = 405;
            $message = 'Méthode non autorisée';
        } elseif ($exception instanceof HttpExceptionInterface) {
            $code = $exception->getStatusCode();
            if ($code == 403) {
                $message = 'Accès refusé';
            } elseif ($code == 401) {
                $message = 'Authentification requise';
            } else {
                $message = 'Requête invalide';
            }
        } else {
            $code = 500;
            $message = 'Erreur interne du serveur';
        }

        $event->setResponse(new JsonResponse(['erreur' => $message], $code));
    }
}

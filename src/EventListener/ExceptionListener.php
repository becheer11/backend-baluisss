<?php

namespace App\EventListener;

use Symfony\Component\HttpFoundation\JsonResponse;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\ExceptionEvent;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Symfony\Component\Security\Core\Exception\AccessDeniedException;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\KernelEvents;

#[AsEventListener(event: KernelEvents::EXCEPTION)]
class ExceptionListener
{
    public function onKernelException(ExceptionEvent $event): void
    {
        $exception = $event->getThrowable();
        $response = new JsonResponse();

        if ($exception instanceof HttpExceptionInterface) {
            $response->setStatusCode($exception->getStatusCode());
            $response->setData(['message' => $exception->getMessage()]);
        } elseif ($exception instanceof AccessDeniedException) {
            $response->setStatusCode(Response::HTTP_FORBIDDEN);
            $response->setData(['message' => 'Access Denied']);
        } elseif ($exception instanceof AuthenticationException) {
            $response->setStatusCode(Response::HTTP_UNAUTHORIZED);
            $response->setData(['message' => 'Unauthorized']);
        } elseif ($exception instanceof \InvalidArgumentException) {
            $response->setStatusCode(Response::HTTP_BAD_REQUEST);
            $response->setData(['message' => $exception->getMessage()]);
        } else {
            $response->setStatusCode(Response::HTTP_INTERNAL_SERVER_ERROR);
            $response->setData(['message' => 'Internal Server Error']);
        }

        $event->setResponse($response);
    }
}

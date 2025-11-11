<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpKernel\Event\RequestEvent;
use Symfony\Component\HttpKernel\KernelEvents;
use Twig\Environment;

final class MaintenanceListener
{
    const IS_MAINTENANCE = false;
    public function __construct(
        private readonly Environment $twig,
    ) {}

    #[AsEventListener(KernelEvents::REQUEST, priority: 2000)]
    public function onRequestEvent(RequestEvent $event): void
    {
        if (self::IS_MAINTENANCE) {
            $response = new Response($this->twig->render('maintenance.html.twig'));
            $event->setResponse($response);
        }
    }
}

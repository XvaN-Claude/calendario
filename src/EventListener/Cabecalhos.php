<?php

namespace App\EventListener;

use Symfony\Component\EventDispatcher\Attribute\AsEventListener;
use Symfony\Component\HttpKernel\Event\ResponseEvent;

/** Protege o link secreto: fora dos buscadores e sem vazar para outros sites (R05, R27). */
#[AsEventListener]
final class Cabecalhos
{
    public function __invoke(ResponseEvent $evento): void
    {
        $h = $evento->getResponse()->headers;
        $h->set('Referrer-Policy', 'same-origin');
        $h->set('X-Content-Type-Options', 'nosniff');
        $h->set('Content-Security-Policy', "default-src 'self'; style-src 'self' 'unsafe-inline' https://fonts.googleapis.com; font-src https://fonts.gstatic.com; img-src 'self' blob: data:; frame-ancestors 'none'; base-uri 'none'; form-action 'self'");
        if ('/' !== $evento->getRequest()->getPathInfo()) {
            $h->set('X-Robots-Tag', 'noindex, nofollow');
        }
    }
}

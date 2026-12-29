<?php

namespace App\Security;

use App\Servico\Entrada;
use App\Servico\Google;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Exception\AuthenticationException;
use Symfony\Component\Security\Core\Exception\CustomUserMessageAuthenticationException;
use Symfony\Component\Security\Http\Authenticator\AbstractAuthenticator;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\RememberMeBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Badge\UserBadge;
use Symfony\Component\Security\Http\Authenticator\Passport\Passport;
use Symfony\Component\Security\Http\Authenticator\Passport\SelfValidatingPassport;
use Symfony\Component\Security\Http\Util\TargetPathTrait;

/** A volta do Google (R30). */
final class GoogleAuthenticator extends AbstractAuthenticator
{
    use TargetPathTrait;

    public function __construct(private readonly Google $google, private readonly Entrada $entrada, private readonly UrlGeneratorInterface $rotas)
    {
    }

    public function supports(Request $request): bool
    {
        return 'google_volta' === $request->attributes->get('_route');
    }

    public function authenticate(Request $request): Passport
    {
        // O pedido vale uma vez, e só no navegador que saiu daqui
        $pedido = $request->getSession()->remove('google');
        $codigo = $request->query->getString('code');
        if (!$this->google->ligado() || !$pedido || !$codigo || !hash_equals($pedido['state'], $request->query->getString('state'))) {
            throw new CustomUserMessageAuthenticationException('A entrada com o Google não foi concluída. Tente de novo.');
        }
        $email = $this->google->email($codigo, $this->rotas->generate('google_volta', [], UrlGeneratorInterface::ABSOLUTE_URL), $pedido);
        if (!$email) {
            throw new CustomUserMessageAuthenticationException('O Google não confirmou o seu e-mail. Tente de novo ou entre com o código.');
        }
        $conta = $this->entrada->conta($email);

        return new SelfValidatingPassport(new UserBadge($conta->email, fn () => $conta), [(new RememberMeBadge())->enable()]);
    }

    public function onAuthenticationSuccess(Request $request, TokenInterface $token, string $firewallName): Response
    {
        return new RedirectResponse($this->getTargetPath($request->getSession(), $firewallName) ?? $this->rotas->generate('meus'));
    }

    public function onAuthenticationFailure(Request $request, AuthenticationException $exception): Response
    {
        $request->getSession()->getFlashBag()->add('erro', strtr($exception->getMessageKey(), $exception->getMessageData()));

        return new RedirectResponse($this->rotas->generate('entrar'));
    }
}

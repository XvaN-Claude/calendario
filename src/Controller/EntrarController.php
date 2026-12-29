<?php

namespace App\Controller;

use App\Servico\Entrada;
use App\Servico\Google;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
use Symfony\Component\RateLimiter\RateLimiterFactoryInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Http\Attribute\IsCsrfTokenValid;

final class EntrarController extends AbstractController
{
    #[Route('/entrar', name: 'entrar', methods: ['GET'])]
    public function entrar(Entrada $entrada, Google $google): Response
    {
        return $this->getUser() ? $this->redirectToRoute('meus') : $this->render('entrar.html.twig', ['envia' => $entrada->enviaEmail(), 'google' => $google->ligado()]);
    }

    #[Route('/entrar/google', name: 'google', methods: ['GET'])]
    public function google(Request $request, Google $google): Response
    {
        if (!$google->ligado()) {
            throw $this->createNotFoundException();
        }
        $request->getSession()->set('google', $pedido = Google::novoPedido());

        return $this->redirect($google->endereco($this->generateUrl('google_volta', [], UrlGeneratorInterface::ABSOLUTE_URL), $pedido));
    }

    /** Quem responde aqui é o GoogleAuthenticator. */
    #[Route('/entrar/google/volta', name: 'google_volta', methods: ['GET'])]
    public function voltaDoGoogle(): Response
    {
        return $this->redirectToRoute('entrar');
    }

    #[Route('/entrar', methods: ['POST'])]
    #[IsCsrfTokenValid('app')]
    public function pedir(Request $request, Entrada $entrada, RateLimiterFactoryInterface $porEmailLimiter, RateLimiterFactoryInterface $porAparelhoLimiter, bool $debug): Response
    {
        $email = trim($request->request->getString('email'));
        if (!filter_var($email, \FILTER_VALIDATE_EMAIL) || mb_strlen($email) > 254) {
            $this->addFlash('erro', 'Confira o e-mail: parece que falta alguma coisa.');

            return $this->redirectToRoute('entrar');
        }
        if (!$porAparelhoLimiter->create($request->getClientIp())->consume()->isAccepted() || !$porEmailLimiter->create(mb_strtolower($email))->consume()->isAccepted()) {
            $this->addFlash('erro', 'Foram muitos pedidos de código. Espere uma hora e tente de novo.');

            return $this->redirectToRoute('entrar');
        }
        $request->getSession()->set('email', $email);

        // Sem envio configurado, o código que vale é o tirado no servidor; não troca o que já existe
        if ($entrada->enviaEmail() || $debug) {
            $codigo = $entrada->novoCodigo($email);
            if ($entrada->enviaEmail()) {
                try {
                    $entrada->enviar($email, $codigo);
                } catch (TransportExceptionInterface) {
                    $this->addFlash('erro', 'Não deu para enviar o e-mail agora. Tente de novo em alguns minutos.');

                    return $this->redirectToRoute('entrar');
                }
            } else {
                $this->addFlash('aviso', "Modo de desenvolvimento: o código é $codigo");
            }
        }

        return $this->redirectToRoute('codigo');
    }

    /** O POST desta rota é do CodigoAuthenticator. */
    #[Route('/entrar/codigo', name: 'codigo', methods: ['GET', 'POST'])]
    public function codigo(Request $request, Entrada $entrada): Response
    {
        if ($this->getUser()) {
            return $this->redirectToRoute('meus');
        }
        $email = $request->getSession()->get('email');

        return $email ? $this->render('codigo.html.twig', ['email' => $email, 'envia' => $entrada->enviaEmail()]) : $this->redirectToRoute('entrar');
    }
}

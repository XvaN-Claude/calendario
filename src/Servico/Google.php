<?php

namespace App\Servico;

use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/** Conversa com o Google para saber só o e-mail de quem está entrando (R30). */
final class Google
{
    private const ENTRADA = 'https://accounts.google.com/o/oauth2/v2/auth';

    public function __construct(
        private readonly HttpClientInterface $http,
        private readonly string $googleId,
        #[\SensitiveParameter] private readonly string $googleSegredo,
        private readonly string $googleTokenUrl,
    ) {
    }

    /** Sem a chave configurada, o botão nem aparece. */
    public function ligado(): bool
    {
        return '' !== $this->googleId && '' !== $this->googleSegredo;
    }

    /** @param array{state: string, nonce: string, prova: string} $pedido guardado na sessão até a volta */
    public function endereco(string $volta, array $pedido): string
    {
        return self::ENTRADA.'?'.http_build_query([
            'client_id' => $this->googleId,
            'redirect_uri' => $volta,
            'response_type' => 'code',
            'scope' => 'openid email',
            'state' => $pedido['state'],
            'nonce' => $pedido['nonce'],
            'code_challenge' => self::base64url(hash('sha256', $pedido['prova'], true)),
            'code_challenge_method' => 'S256',
            'prompt' => 'select_account',
        ]);
    }

    /** @return array{state: string, nonce: string, prova: string} */
    public static function novoPedido(): array
    {
        return array_map(fn () => self::base64url(random_bytes(32)), ['state' => 0, 'nonce' => 0, 'prova' => 0]);
    }

    /** Troca o código pelo e-mail confirmado, ou null se algo não bater. */
    public function email(string $codigo, string $volta, array $pedido): ?string
    {
        try {
            $resposta = $this->http->request('POST', $this->googleTokenUrl, ['timeout' => 10, 'max_redirects' => 0, 'body' => [
                'code' => $codigo,
                'client_id' => $this->googleId,
                'client_secret' => $this->googleSegredo,
                'redirect_uri' => $volta,
                'grant_type' => 'authorization_code',
                'code_verifier' => $pedido['prova'],
            ]])->toArray();
        } catch (ExceptionInterface) {
            return null;
        }
        // A resposta vem direto do Google, por HTTPS e com a nossa chave: a origem já está garantida
        $dados = json_decode((string) base64_decode(strtr(explode('.', $resposta['id_token'] ?? '')[1] ?? '', '-_', '+/')), true);
        $certo = \is_array($dados)
            && \in_array($dados['iss'] ?? '', ['https://accounts.google.com', 'accounts.google.com'], true)
            && ($dados['aud'] ?? null) === $this->googleId
            && ($dados['exp'] ?? 0) > time()
            && hash_equals($pedido['nonce'], (string) ($dados['nonce'] ?? ''))
            && true === ($dados['email_verified'] ?? false)
            && filter_var($dados['email'] ?? '', \FILTER_VALIDATE_EMAIL);

        return $certo ? $dados['email'] : null;
    }

    private static function base64url(string $b): string
    {
        return rtrim(strtr(base64_encode($b), '+/', '-_'), '=');
    }
}

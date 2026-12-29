<?php

namespace App\Servico;

use Symfony\Component\HttpClient\HttpClient;
use Symfony\Component\HttpClient\NoPrivateNetworkHttpClient;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;

/**
 * Lê nome, foto e preço de uma página de produto (R46).
 * Só abre endereços públicos, com pouco tempo e tamanho, e não insiste quando a loja recusa.
 */
final class LinkDaLoja
{
    private const RECUSA = 'Essa loja não deixou ler a página. Preencha o nome e o preço à mão, que o link fica guardado.';
    private readonly HttpClientInterface $http;

    public function __construct(private readonly Fotos $fotos)
    {
        $this->http = new NoPrivateNetworkHttpClient(HttpClient::create([
            'timeout' => 6, 'max_duration' => 12, 'max_redirects' => 4,
            'headers' => ['User-Agent' => 'CalendarioDeAniversarios/1.0 (leitura unica, pedida por uma pessoa)', 'Accept-Language' => 'pt-BR,pt;q=0.9'],
        ]));
    }

    /** @return array{nome: ?string, preco: ?int, foto: ?string} a foto vem embutida, para a pessoa conferir */
    public function abrir(string $link): array
    {
        $link = trim($link);
        if (!preg_match('#^https?://#i', $link) || !filter_var($link, \FILTER_VALIDATE_URL) || !\in_array(parse_url($link, \PHP_URL_PORT), [null, 80, 443], true)) {
            throw new \DomainException('Esse link não parece certo. Copie o endereço inteiro da página do produto.');
        }
        [$html, $final] = $this->baixar($link, 3_000_000, 'html');
        $dados = $this->ler($html, $final);
        if (!$dados['nome']) {
            throw new \DomainException(self::RECUSA);
        }
        $foto = null;
        if ($dados['foto']) {
            try {
                $foto = 'data:image/jpeg;base64,'.base64_encode($this->fotos->reduzir($this->baixar($dados['foto'], 8_000_000, 'image/')[0]));
            } catch (\DomainException) {
                // Sem a foto, o resto ainda serve
            }
        }

        return ['foto' => $foto] + $dados;
    }

    /** @return array{nome: ?string, preco: ?int, foto: ?string} */
    public function ler(string $html, string $endereco): array
    {
        $doc = new \DOMDocument();
        @$doc->loadHTML('<?xml encoding="UTF-8">'.$html, \LIBXML_NONET | \LIBXML_NOERROR | \LIBXML_NOWARNING);
        $x = new \DOMXPath($doc);
        $meta = function (string ...$nomes) use ($x): ?string {
            foreach ($nomes as $n) {
                $v = trim((string) $x->evaluate("string(//meta[@property='$n' or @name='$n' or @itemprop='$n']/@content)"));
                if ('' !== $v) {
                    return $v;
                }
            }

            return null;
        };
        $produto = $this->produto($x) ?? [];
        $oferta = $produto['offers'] ?? [];
        $oferta = array_is_list($oferta) ? ($oferta[0] ?? []) : $oferta;
        $moeda = $oferta['priceCurrency'] ?? $meta('product:price:currency', 'og:price:currency', 'priceCurrency') ?? 'BRL';
        $preco = $oferta['price'] ?? $oferta['lowPrice'] ?? $meta('product:price:amount', 'og:price:amount', 'price');
        $foto = $produto['image'] ?? $meta('og:image:secure_url', 'og:image', 'twitter:image');
        while (\is_array($foto)) {
            $foto = $foto['url'] ?? $foto[0] ?? null;
        }
        $nome = $produto['name'] ?? $meta('og:title', 'twitter:title') ?? trim($x->evaluate('string(//title)'));

        return [
            'nome' => \is_string($nome) && '' !== trim($nome) ? mb_substr(trim(preg_replace('/\s+/u', ' ', html_entity_decode($nome, \ENT_QUOTES | \ENT_HTML5))), 0, 160) : null,
            // Preço sempre com ponto decimal nesses campos; outra moeda fica para a pessoa preencher
            'preco' => is_numeric($preco) && 'BRL' === $moeda && $preco > 0 && $preco < 10_000_000 ? (int) round($preco * 100) : null,
            'foto' => \is_string($foto) ? $this->completo($foto, $endereco) : null,
        ];
    }

    private function produto(\DOMXPath $x): ?array
    {
        foreach ($x->query("//script[@type='application/ld+json']") as $no) {
            $fila = [json_decode(trim($no->textContent), true)];
            for ($i = 0; $fila && $i < 200; ++$i) {
                $item = array_shift($fila);
                if (!\is_array($item)) {
                    continue;
                }
                if (array_intersect((array) ($item['@type'] ?? []), ['Product', 'ProductGroup', 'Book'])) {
                    return $item;
                }
                array_push($fila, ...(array_is_list($item) ? $item : (array) ($item['@graph'] ?? [])));
            }
        }

        return null;
    }

    private function completo(string $foto, string $endereco): ?string
    {
        if (preg_match('#^https?://#i', $foto)) {
            return $foto;
        }
        $u = parse_url($endereco);

        return match (true) {
            str_starts_with($foto, '//') => $u['scheme'].':'.$foto,
            str_starts_with($foto, '/') => $u['scheme'].'://'.$u['host'].$foto,
            default => null,
        };
    }

    /** @return array{string, string} conteúdo e endereço final */
    private function baixar(string $link, int $limite, string $tipo): array
    {
        try {
            $r = $this->http->request('GET', $link);
            if (200 !== $r->getStatusCode() || !str_contains($r->getHeaders()['content-type'][0] ?? '', $tipo)) {
                $r->cancel();
                throw new \DomainException(self::RECUSA);
            }
            $tudo = '';
            foreach ($this->http->stream($r) as $parte) {
                $tudo .= $parte->getContent();
                if (\strlen($tudo) > $limite) {
                    $r->cancel();
                    if ('html' !== $tipo) {
                        throw new \DomainException(self::RECUSA);
                    }
                    break; // o começo da página basta
                }
            }

            return [$tudo, $r->getInfo('url') ?? $link];
        } catch (ExceptionInterface) {
            throw new \DomainException(self::RECUSA);
        }
    }
}

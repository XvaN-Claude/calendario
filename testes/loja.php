<?php

// R46: lê nome, foto e preço de páginas inventadas, e recusa endereços internos.

use App\Kernel;
use App\Servico\Fotos;
use App\Servico\LinkDaLoja;

require dirname(__DIR__).'/vendor/autoload.php';

$kernel = new Kernel('test', true);
$kernel->boot();
$loja = new LinkDaLoja(new Fotos($kernel->getContainer()->get('doctrine')->getManager()));

function confere(mixed $veio, mixed $esperado, string $o_que): void
{
    if ($veio !== $esperado) {
        throw new RuntimeException("Falhou: $o_que. Veio ".json_encode($veio));
    }
    echo "ok: $o_que\n";
}

$casos = [
    'dados de produto da loja' => [
        '<title>Loja</title><script type="application/ld+json">{"@context":"x","@graph":[{"@type":"BreadcrumbList"},{"@type":"Product","name":"Caneca  azul &amp; branca","image":["https://loja.invalid/a.jpg"],"offers":{"@type":"Offer","price":"59.90","priceCurrency":"BRL"}}]}</script>',
        ['nome' => 'Caneca azul & branca', 'preco' => 5990, 'foto' => 'https://loja.invalid/a.jpg'],
    ],
    'prévia comum, como a do WhatsApp' => [
        '<meta property="og:title" content="Violão infantil"><meta property="og:image" content="/fotos/v.jpg"><meta property="product:price:amount" content="320"><meta property="product:price:currency" content="BRL">',
        ['nome' => 'Violão infantil', 'preco' => 32000, 'foto' => 'https://loja.invalid/fotos/v.jpg'],
    ],
    'outra moeda não vira real' => [
        '<meta property="og:title" content="Book"><meta property="product:price:amount" content="10"><meta property="product:price:currency" content="USD">',
        ['nome' => 'Book', 'preco' => null, 'foto' => null],
    ],
    'página sem nada' => ['<p>oi</p>', ['nome' => null, 'preco' => null, 'foto' => null]],
];
foreach ($casos as $nome => [$html, $esperado]) {
    confere($loja->ler($html, 'https://loja.invalid/p/1'), $esperado, $nome);
}

$interno = implode('.', [169, 254, 169, 254]);
foreach (['http://127.0.0.1/', 'http://localhost/', "http://$interno/", 'http://[::1]/', 'http://127.0.0.1:5432/', 'file:///etc/passwd', 'ftp://loja.invalid/', 'oi'] as $ruim) {
    try {
        $loja->abrir($ruim);
        confere(false, true, "deveria recusar $ruim");
    } catch (DomainException) {
        echo "ok: recusa $ruim\n";
    }
}

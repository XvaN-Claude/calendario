// O caminho inteiro, com pessoas inventadas: entrar, criar, cadastrar, ver e não vazar (R04, R05, R22, R27, R31).
// Roda só quando há um PostgreSQL em DATABASE_URL.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import http from 'node:http';
import { spawn, spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const raiz = fileURLToPath(new URL('../', import.meta.url));
const base = 'http://127.0.0.1:8124';
const pular = { skip: !process.env.DATABASE_URL && 'sem DATABASE_URL' };
const email = (nome) => `${nome}-${Date.now()}` + '@' + 'exemplo.invalid';
const php = (...args) => spawnSync('php', args, { cwd: raiz, encoding: 'utf8' });
let servidor;

before(async () => {
  if (pular.skip) return;
  php('bin/console', 'doctrine:migrations:migrate', '-n', '--allow-no-migration');
  php('bin/console', 'cache:pool:clear', 'cache.rate_limiter');
  servidor = spawn('php', ['-d', 'variables_order=EGPCS', '-S', '127.0.0.1:8124', '-t', 'public'], { cwd: raiz, stdio: 'ignore', env: { ...process.env, GOOGLE_ID: 'teste.apps', GOOGLE_SEGREDO: 'segredo-de-teste', GOOGLE_TOKEN_URL: 'http://127.0.0.1:8125/token' } });
  for (let i = 0; i < 50; i++) {
    try { await fetch(base); return; } catch { await new Promise((ok) => setTimeout(ok, 100)); }
  }
});
after(() => servidor?.kill());

// Um navegador bem simples, com os seus cookies
class Pessoa {
  cookies = new Map();
  async ir(caminho, dados, extra = {}) {
    const corpo = dados && !(dados instanceof FormData) ? new URLSearchParams([['_token', 'csrf-token'], ...Object.entries(dados)]) : dados;
    const r = await fetch(new URL(caminho, base), { redirect: 'manual', method: dados ? 'POST' : 'GET', body: corpo, ...extra, headers: { Origin: base, Cookie: [...this.cookies].map((c) => c.join('=')).join('; '), ...extra.headers } });
    for (const c of r.headers.getSetCookie()) { const [, k, v] = c.match(/^([^=]+)=([^;]*)/); this.cookies.set(k, v); }
    return r;
  }
  async texto(caminho) { return (await this.ir(caminho)).text(); }
  async entrar(quem) {
    await this.ir('/entrar', { email: quem });
    const codigo = (await this.texto('/entrar/codigo')).match(/código é (\d{6})/)[1];
    return this.ir('/entrar/codigo', { codigo });
  }
  // Como o navegador faz dentro da página do calendário
  async agir(caminho, dados = {}, origem = base) {
    const f = new FormData();
    Object.entries(dados).forEach(([k, v]) => f.set(k, v));
    return this.ir(caminho, f, { headers: { Origin: origem } });
  }
  async marcar(link, dados, origem = base) {
    return this.ir(`${link}/marcas`, null, { method: 'POST', body: JSON.stringify(dados), headers: { 'Content-Type': 'application/json', Origin: origem } });
  }
}

test('Do convite ao calendário no ar, sem vazar nada', pular, async () => {
  const lia = new Pessoa(), rui = new Pessoa(), visita = new Pessoa(), emailLia = email('lia'), emailRui = email('rui');

  assert.equal((await visita.ir('/meus')).headers.get('location'), '/entrar', 'sem entrar, não há "Meus calendários"');
  assert.equal((await lia.entrar(emailLia)).headers.get('location'), '/meus');
  assert.equal((await lia.ir('/meus', { nome: 'X', tipo: 'amigos' })).status, 404, 'R31: quem não foi liberado não cria');
  for (const e of [emailLia, emailRui]) php('bin/console', 'app:liberar', e);

  const cuidar = new URL((await lia.ir('/meus', { nome: 'Turma Inventada', tipo: 'amigos' })).headers.get('location'), base).pathname;
  assert.match(cuidar, /^\/cuidar\//);
  assert.equal((await lia.ir(`${cuidar}/pessoa`, { nome: 'Ana <b>Inventada</b>', dia: '29', mes: '2', ano: '1988' })).status, 302);
  await lia.ir(`${cuidar}/pessoa`, { nome: 'Beto Inventado', dia: '31', mes: '4' });
  let tela = await lia.texto(cuidar);
  assert.match(tela, /Essa data não existe/);
  assert.ok(!tela.includes('Beto'), 'com a data errada, nada é gravado pela metade');
  assert.ok(!tela.includes('<b>Inventada</b>'), 'o nome não vira código na página');

  const foto = new FormData();
  foto.set('_token', 'csrf-token'); foto.set('nome', 'Caio Inventado');
  const png = Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==', 'base64');
  foto.set('foto', new Blob([png], { type: 'image/png' }), 'x.png');
  await lia.ir(`${cuidar}/pessoa`, foto);
  const falsa = new FormData();
  falsa.set('_token', 'csrf-token'); falsa.set('nome', 'Duda Inventada'); falsa.set('foto', new Blob(['<?php'], { type: 'image/png' }), 'x.png');
  await lia.ir(`${cuidar}/pessoa`, falsa);
  tela = await lia.texto(cuidar);
  assert.match(tela, /Não deu para ler essa foto/);

  const link = tela.match(/\/c\/[\w-]{43}/)[0];
  const r = await visita.ir(link);
  assert.equal(r.status, 200, 'R05: o link abre sem conta');
  assert.match(r.headers.get('x-robots-tag'), /noindex/);
  assert.equal(r.headers.get('referrer-policy'), 'same-origin');
  const dados = await (await visita.ir(`${link}/dados`)).json();
  assert.deepEqual(dados.pessoas.map((p) => p.nome), ['Ana <b>Inventada</b>', 'Caio Inventado']);
  assert.equal(dados.marcas, null);
  const imagem = dados.pessoas[1].foto;
  assert.equal((await visita.ir(imagem)).headers.get('content-type'), 'image/jpeg');

  // Rui tem conta e o seu próprio calendário, mas não é dono do da Lia
  await rui.entrar(emailRui);
  const doRui = new URL((await rui.ir('/meus', { nome: 'Outra Turma', tipo: 'trabalho' })).headers.get('location'), base).pathname;
  const linkRui = (await rui.texto(doRui)).match(/\/c\/[\w-]{43}/)[0];
  const ana = dados.pessoas[0].id, festa = dados.festas[0].id;
  assert.equal((await rui.ir(cuidar)).status, 404, 'R04: não abre a tela do outro');
  for (const [acao, corpo] of [['pessoa', { nome: 'X' }], [`pessoa/${ana}/apagar`, {}], ['link', {}], ['apagar', { certeza: '1' }], ['ajustes', { nome: 'X' }]]) {
    assert.equal((await rui.ir(`${cuidar}/${acao}`, corpo)).status, 404, `R04: ${acao}`);
  }
  assert.equal((await rui.ir(`${doRui}/pessoa/${ana}/apagar`, {})).status, 404, 'R04: nem usando o próprio calendário para mexer em quem é do outro');
  assert.equal((await rui.ir(imagem.replace(link, linkRui))).status, 404, 'R27: a foto não abre por outro calendário');
  assert.equal((await visita.ir(link.slice(0, -1) + (link.endsWith('A') ? 'B' : 'A'))).status, 404);

  // Marcas: só de quem marcou
  assert.equal((await visita.marcar(link, { favoritos: {} })).status, 403);
  assert.equal((await lia.marcar(link, {}, 'https://outro.invalid')).status, 403, 'outro site não grava em nome dela');
  assert.equal((await lia.marcar(link, { presentes: { [ana]: { texto: 'livro', comprado: true } }, favoritos: { [festa]: { desde: '2026-12-01' } } })).status, 204);
  assert.equal((await (await lia.ir(`${link}/dados`)).json()).marcas.presentes[ana].texto, 'livro');
  await rui.ir(link);
  assert.deepEqual((await (await rui.ir(`${link}/dados`)).json()).marcas, { presentes: {}, favoritos: {} }, 'R22: ninguém vê a marca do outro');
  assert.match(await rui.texto('/meus'), /Turma Inventada/, 'quem abre o link logado passa a ver em Meus calendários');

  // Sem a origem certa, nenhum formulário passa
  const forjado = await lia.ir(`${cuidar}/link`, {}, { headers: { Origin: 'https://outro.invalid' } });
  assert.equal(new URL(forjado.headers.get('location'), base).pathname, '/entrar');
  assert.equal((await visita.ir(link)).status, 200, 'o pedido forjado não trocou o link');

  await lia.ir(`${cuidar}/link`, {});
  assert.equal((await visita.ir(link)).status, 404, 'R05: o link antigo não abre');
  assert.equal((await visita.ir(imagem)).status, 404, 'nem as fotos por ele');
  assert.ok(!(await rui.texto('/meus')).includes('Turma Inventada'));

  const novo = (await lia.texto(cuidar)).match(/\/c\/[\w-]{43}/)[0];
  await lia.ir(`${cuidar}/pessoa/${ana}/apagar`, {});
  const resto = await (await visita.ir(`${novo}/dados`)).json();
  assert.deepEqual([resto.pessoas.length, resto.festas.length], [1, 0], 'a pessoa sai com o aniversário');
  await lia.ir(`${cuidar}/apagar`, { certeza: '1' });
  assert.equal((await visita.ir(novo)).status, 404, 'R06: apagado de verdade');
  await rui.ir(`${doRui}/apagar`, { certeza: '1' });
});

test('Convite pessoal, dono junto, lista de desejos e surpresa', pular, async () => {
  const [lia, ana, beto, caio, visita] = Array.from({ length: 5 }, () => new Pessoa());
  const emails = Object.fromEntries(['lia', 'ana', 'beto', 'caio'].map((n) => [n, email(n)]));
  await lia.entrar(emails.lia);
  php('bin/console', 'app:liberar', emails.lia);
  const cuidar = new URL((await lia.ir('/meus', { nome: 'Turma da Surpresa', tipo: 'amigos' })).headers.get('location'), base).pathname;
  for (const [nome, dia] of [['Lia Inventada', 1], ['Ana Inventada', 2], ['Beto Inventado', 3], ['Caio Inventado', 4]]) await lia.ir(`${cuidar}/pessoa`, { nome, dia, mes: 7 });
  const link = (await lia.texto(cuidar)).match(/\/c\/[\w-]{43}/)[0];
  const dados = async (quem) => (await quem.ir(`${link}/dados`)).json();
  const inicio = await dados(visita), id = Object.fromEntries(inicio.pessoas.map((p) => [p.nome.split(' ')[0], p.id]));
  const festaDe = (d, p) => d.festas.find((f) => f.pessoas.includes(p));
  const festa = festaDe(inicio, id.Ana).id;
  const convidar = async (quem, acao) => {
    assert.equal((await lia.ir(`${cuidar}/pessoa/${id[quem]}/convite/${acao}`, {})).status, 302);
    const tela = await lia.texto(cuidar);
    return tela.match(/\/convite\/[\w-]{43}/)[0];
  };

  await lia.ir(`${cuidar}/pessoa/${id.Lia}/convite/eu`, {});
  assert.equal((await dados(lia)).eu, id.Lia, 'R39: o dono toca em "Sou eu"');

  const conviteAna = await convidar('Ana', 'convidar');
  assert.match(await visita.texto(conviteAna), /Olá, Ana Inventada/, 'a prévia do link abre sem gastar o convite');
  assert.match(await lia.texto(conviteAna), /Este convite é de Ana Inventada/, 'o dono testar o link não liga a conta dele');
  await ana.ir(`${conviteAna}/entrar`);
  assert.equal(new URL((await ana.entrar(emails.ana)).headers.get('location'), base).pathname, `${conviteAna}/entrar`, 'depois de entrar, volta ao convite');
  assert.equal((await ana.ir(conviteAna)).headers.get('location'), link, 'R39: abriu, entrou, está ligada');
  assert.equal((await dados(ana)).eu, id.Ana);
  await beto.entrar(emails.beto);
  assert.equal((await beto.ir(conviteAna)).status, 404, 'R39: o convite só vale uma vez');
  assert.equal((await ana.ir(cuidar)).status, 404, 'convite comum não dá permissão de dono');

  await beto.ir(await convidar('Beto', 'convidar'));
  await caio.entrar(emails.caio);
  await caio.ir(await convidar('Caio', 'dono'));
  assert.equal((await caio.ir(cuidar)).status, 200, 'R34: convidado para cuidar junto, cuida');
  assert.equal((await caio.ir(`${cuidar}/apagar`, { certeza: '1' })).status, 404, 'R34: só quem criou apaga');
  assert.equal((await caio.ir(`${cuidar}/pessoa/${id.Lia}/convite/tirar-dono`, {})).status, 404, 'R34: só quem criou tira donos');
  await caio.ir(`${cuidar}/pessoa/${id.Lia}/convite/desligar`, {});
  assert.equal((await dados(lia)).eu, id.Lia, 'nem por outro caminho');

  // Lista de desejos
  const desejar = (quem, o = {}, origem) => quem.agir(`${link}/festa/${festa}/desejo`, { nome: 'Caneca azul', preco: '1.059,90', link: 'https://loja.invalid/caneca', ...o }, origem);
  assert.equal((await desejar(ana)).status, 204);
  assert.equal((await desejar(ana, { nome: '' })).status, 422);
  assert.equal((await desejar(ana, { link: 'javascript:alert(1)' })).status, 422, 'link que não é de página é recusado');
  for (const [quem, status] of [[beto, 404], [lia, 404], [visita, 403]]) assert.equal((await desejar(quem)).status, status, 'R40: só envolvido escreve');
  assert.equal((await desejar(ana, {}, 'https://outro.invalid')).status, 403);
  const desejo = festaDe(await dados(visita), id.Ana).desejos[0];
  assert.deepEqual([desejo.nome, desejo.preco, 'comprado' in desejo], ['Caneca azul', 105990, false]);
  assert.match(desejo.precoEm, /^\d{4}-\d\d-\d\d$/, 'R46: o preço traz o dia');

  // Surpresa (R45)
  const comprar = (quem, sim) => quem.agir(`${link}/desejo/${desejo.id}/comprado`, { sim });
  const antes = JSON.stringify(await dados(ana));
  assert.equal((await comprar(beto, '1')).status, 204);
  assert.equal(JSON.stringify(await dados(ana)), antes, 'a envolvida recebe exatamente os mesmos dados: não percebe nada');
  const doGrupo = async (quem) => { const d = festaDe(await dados(quem), id.Ana).desejos[0]; return [d.comprado, d.fuiEu]; };
  assert.deepEqual(await doGrupo(beto), [true, true]);
  assert.deepEqual(await doGrupo(caio), [true, false]);
  assert.deepEqual(await doGrupo(visita), [undefined, undefined], 'sem login, nada');
  assert.ok(!JSON.stringify(await dados(caio)).includes(emails.beto), 'não diz quem comprou');
  assert.equal((await comprar(caio, '1')).status, 409, 'dois não compram o mesmo');
  assert.equal((await comprar(caio, '')).status, 409, 'só quem marcou desmarca');
  assert.equal((await comprar(ana, '1')).status, 404);
  const outraConta = new Pessoa();
  await outraConta.entrar(email('ana-disfarcada'));
  await outraConta.ir(link);
  assert.deepEqual(await doGrupo(outraConta), [undefined, undefined], 'nem com uma segunda conta a aniversariante descobre');

  // Esconder (R43)
  const esconder = (quem, sim) => quem.agir(`${link}/festa/${festa}/esconder`, { sim });
  assert.equal((await esconder(beto, '1')).status, 404);
  assert.equal((await esconder(ana, '1')).status, 204);
  for (const [quem, ve] of [[ana, true], [lia, true], [caio, true], [beto, false], [visita, false]]) {
    const d = await dados(quem);
    assert.equal(!!festaDe(d, id.Ana), ve);
    assert.ok(!d.semdata.includes(id.Ana), 'nem aparece como "falta a data"');
  }
  await esconder(ana, '');
  assert.equal(festaDe(await dados(beto), id.Ana).desejos.length, 1, 'volta como estava');

  // Trocar o link não derruba quem entrou pelo convite pessoal
  await lia.ir(`${cuidar}/link`, {});
  assert.match(await ana.texto('/meus'), /Turma da Surpresa/);
  assert.ok(!(await outraConta.texto('/meus')).includes('Turma da Surpresa'));

  await lia.ir(`${cuidar}/pessoa/${id.Caio}/convite/tirar-dono`, {});
  assert.equal((await caio.ir(cuidar)).status, 404, 'R34: quem criou tira a permissão');
  await lia.ir(`${cuidar}/apagar`, { certeza: '1' });
});

test('R30: entrar com o Google leva à mesma conta e recusa resposta forjada', pular, async () => {
  // Um Google de mentira, que responde o que o teste pedir
  let recebido, muda = {}, pedido;
  const google = http.createServer(async (req, res) => {
    let t = ''; for await (const p of req) t += p;
    recebido = Object.fromEntries(new URLSearchParams(t));
    const dados = { iss: 'https://accounts.google.com', aud: 'teste.apps', exp: Date.now() / 1000 + 600, nonce: pedido.get('nonce'), email: quem.toUpperCase(), email_verified: true, ...muda };
    res.setHeader('Content-Type', 'application/json');
    res.end(JSON.stringify({ id_token: `x.${Buffer.from(JSON.stringify(dados)).toString('base64url')}.x` }));
  }).listen(8125, '127.0.0.1');
  const quem = email('gil');
  const tentar = async (p, estado) => {
    const vai = new URL((await p.ir('/entrar/google')).headers.get('location'));
    assert.equal(vai.host, 'accounts.google.com');
    pedido = vai.searchParams;
    return (await p.ir(`/entrar/google/volta?code=abc&state=${estado ?? pedido.get('state')}`)).headers.get('location');
  };
  try {
    const gil = new Pessoa();
    assert.match(await gil.texto('/entrar'), /Entrar com o Google/);
    assert.equal((await gil.ir('/meus')).headers.get('location'), '/entrar');
    assert.equal(new URL(await tentar(gil), base).pathname, '/meus');
    assert.equal(pedido.get('scope'), 'openid email', 'pede só o e-mail');
    assert.equal(recebido.redirect_uri, `${base}/entrar/google/volta`);
    assert.ok(recebido.code_verifier.length >= 43);
    php('bin/console', 'app:liberar', quem);
    const cuidar = (await gil.ir('/meus', { nome: 'Turma do Gil', tipo: 'amigos' })).headers.get('location');
    const comCodigo = new Pessoa();
    await comCodigo.entrar(quem);
    assert.match(await comCodigo.texto('/meus'), /Turma do Gil/, 'código e Google são a mesma conta');
    await gil.ir(`${new URL(cuidar, base).pathname}/apagar`, { certeza: '1' });

    assert.equal(await tentar(new Pessoa(), 'outro'), '/entrar', 'estado trocado');
    for (const ruim of [{ aud: 'outro.apps' }, { iss: 'https://mal.invalid' }, { exp: 1 }, { nonce: 'x' }, { email_verified: false }, { email: null }]) {
      muda = ruim;
      const p = new Pessoa();
      assert.equal(await tentar(p), '/entrar', JSON.stringify(ruim));
      assert.equal((await p.ir('/meus')).status, 302);
    }
    muda = {};
    assert.equal((await new Pessoa().ir('/entrar/google/volta?code=abc&state=')).headers.get('location'), '/entrar', 'volta sem pedido');
    assert.match(await new Pessoa().texto('/privacidade'), /só o e-mail/);
  } finally { google.close(); }
});

test('R50: o calendário vai e volta em um arquivo, tudo ou nada', pular, async () => {
  const lia = new Pessoa(), rui = new Pessoa(), quem = email('copia');
  await lia.entrar(quem);
  await rui.entrar(email('curioso'));
  php('bin/console', 'app:liberar', quem);
  const criar = async (nome) => new URL((await lia.ir('/meus', { nome, tipo: 'amigos' })).headers.get('location'), base).pathname;
  const trazer = async (cuidar, dados, p = lia) => {
    const f = new FormData();
    f.set('_token', 'csrf-token'); f.set('arquivo', new Blob([typeof dados === 'string' ? dados : JSON.stringify(dados)]), 'copia.json');
    return (await p.ir(`${cuidar}/copia`, f)).status;
  };
  const [de, para] = [await criar('De'), await criar('Para')];
  const png = 'iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNk+M9QDwADhgGAWjR9awAAAABJRU5ErkJggg==';
  const dados = { formato: 'calendario-de-aniversarios-1', tipo: 'familia', comemorativas: ['maes'], pessoas: [{ nome: 'Ana Inventada', destaque: true, foto: png }, { nome: 'Beto Inventado' }], festas: [{ tipo: 'aniversario', dia: 29, mes: 2, festejados: [0], ajudantes: [1] }, { tipo: 'casamento', dia: 10, mes: 5, ano: 2015, fim: '2030-01-01', festejados: [0, 1] }] };
  for (const [ruim, recado] of [['oi', /não é uma cópia/], [{ ...dados, festas: [{ tipo: 'aniversario', dia: 31, mes: 2, festejados: [0] }] }, /data não existe/], [{ ...dados, festas: [{ tipo: 'aniversario', dia: 1, mes: 2, festejados: [9] }] }, /não está na lista/], [{ ...dados, pessoas: [{ nome: 'X', foto: 'eA==' }] }, /ler a foto de X/]]) {
    await trazer(de, ruim);
    const tela = await lia.texto(de);
    assert.match(tela, recado);
    assert.match(tela, /Já tem a lista em um arquivo/, 'nada entrou pela metade');
  }
  await trazer(de, dados);
  const copia = await (await lia.ir(`${de}/copia`)).json();
  assert.deepEqual(copia.pessoas.map((p) => [p.nome, p.destaque, !!p.foto]), [['Ana Inventada', true, true], ['Beto Inventado', false, false]]);
  await trazer(para, copia);
  const volta = await (await lia.ir(`${para}/copia`)).json();
  assert.deepEqual(volta.festas, copia.festas, 'fica igual');
  await trazer(para, copia);
  assert.match(await lia.texto(para), /calendário vazio/);
  assert.equal((await rui.ir(`${de}/copia`)).status, 404, 'R04: ninguém baixa o calendário do outro');
  assert.equal(await trazer(de, dados, rui), 404);
  for (const c of [de, para]) await lia.ir(`${c}/apagar`, { certeza: '1' });
});

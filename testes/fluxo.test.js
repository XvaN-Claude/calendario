// O caminho inteiro, com pessoas inventadas: entrar, criar, cadastrar, ver e não vazar (R04, R05, R22, R27, R31).
// Roda só quando há um PostgreSQL em DATABASE_URL.
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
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
  servidor = spawn('php', ['-d', 'variables_order=EGPCS', '-S', '127.0.0.1:8124', '-t', 'public'], { cwd: raiz, stdio: 'ignore' });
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

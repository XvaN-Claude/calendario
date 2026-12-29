// Confere um servidor em modo de produção, atrás de um HTTPS como o do Dokku.
// Uso: node testes/imagem.mjs PORTA comando que mostra o código de entrada
import http from 'node:http';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';

const [porta, ...comando] = process.argv.slice(2);
const site = 'calendario.test', quem = 'ana' + '@' + 'exemplo.invalid', cookies = {};

const pedir = (caminho, dados) => new Promise((ok, erro) => {
  const corpo = dados && new URLSearchParams({ _token: 'csrf-token', ...dados }).toString();
  const r = http.request({ host: '127.0.0.1', port: porta, path: caminho, method: dados ? 'POST' : 'GET', headers: {
    Host: site, Origin: `https://${site}`, 'X-Forwarded-Proto': 'https', 'X-Forwarded-Port': '443', 'X-Forwarded-For': '203.0.113.' + '7',
    Cookie: Object.entries(cookies).map((c) => c.join('=')).join('; '),
    ...(corpo && { 'Content-Type': 'application/x-www-form-urlencoded', 'Content-Length': corpo.length }),
  } }, async (res) => {
    for (const c of res.headers['set-cookie'] ?? []) {
      assert.match(c, /secure/i, 'cookie só por HTTPS');
      assert.match(c, /httponly/i);
      const [, k, v] = c.match(/^([^=]+)=([^;]*)/); cookies[k] = v;
    }
    let texto = '';
    for await (const p of res) texto += p;
    ok({ status: res.statusCode, vai: res.headers.location, texto });
  });
  r.on('error', erro);
  r.end(corpo);
});

assert.equal((await pedir('/entrar', { email: quem })).vai, '/entrar/codigo');
const tela = (await pedir('/entrar/codigo')).texto;
assert.match(tela, /ainda não está ligado/);
assert.doesNotMatch(tela, /Modo de desenvolvimento/, 'o código nunca aparece na tela em produção');
const codigo = execFileSync(comando[0], [...comando.slice(1), quem], { encoding: 'utf8' }).match(/\d{6}/)[0];
assert.equal((await pedir('/entrar/codigo', { codigo })).vai, '/meus');
assert.match((await pedir('/meus')).texto, /só convidados criam calendário/);
delete cookies.PHPSESSID;
assert.equal((await pedir('/meus')).status, 200, 'continua dentro mesmo quando o servidor perde a sessão, como a cada publicação');
console.log('Entrada em produção: tudo certo');

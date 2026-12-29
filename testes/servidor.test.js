// R32: o servidor entrega a propaganda e tudo o que ela usa
import { test, before, after } from 'node:test';
import assert from 'node:assert/strict';
import { spawn } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const raiz = fileURLToPath(new URL('../', import.meta.url));
const base = 'http://127.0.0.1:8123';
let servidor;

before(async () => {
  servidor = spawn('php', ['-d', 'variables_order=EGPCS', '-S', '127.0.0.1:8123', '-t', 'public'], { cwd: raiz, stdio: 'ignore' });
  for (let i = 0; i < 50; i++) {
    try { await fetch(base); return; } catch { await new Promise((ok) => setTimeout(ok, 100)); }
  }
  throw new Error('o servidor não subiu');
});
after(() => servidor.kill());

test('A página inicial abre com a propaganda', async () => {
  const r = await fetch(base);
  assert.equal(r.status, 200);
  assert.match(await r.text(), /amigo secreto de todos os dias/);
});

test('Os arquivos da página e os três exemplos são entregues', async () => {
  for (const a of ['estilo.css', 'pagina.js', 'datas.js', 'desenhos.js', 'exemplos/familia.json', 'exemplos/trabalho.json', 'exemplos/amigos.json']) {
    assert.equal((await fetch(`${base}/${a}`)).status, 200, a);
  }
});

test('Endereço que não existe responde 404', async () => {
  assert.equal((await fetch(`${base}/nao-existe`)).status, 404);
});

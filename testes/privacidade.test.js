// R28: o projeto não guarda dados reais
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { execFileSync } from 'node:child_process';
import { readFileSync } from 'node:fs';

const raiz = new URL('../', import.meta.url);
const arquivos = execFileSync('git', ['ls-files', '-co', '--exclude-standard'], { cwd: raiz, encoding: 'utf8' }).split('\n').filter(Boolean);

test('Nenhuma foto, planilha ou banco no repositório', () => {
  assert.deepEqual(arquivos.filter((a) => /\.(jpe?g|png|webp|heic|gif|avif|pdf|csv|xlsx?|sqlite|db)$/i.test(a)), []);
});

test('Nenhum e-mail, telefone ou CPF escrito nos arquivos', () => {
  const padroes = [/[\w.+-]+@[\w-]+\.[a-z]{2,}/i, /\(\d{2}\)\s?9?\d{4}-?\d{4}/, /\b\d{3}\.\d{3}\.\d{3}-\d{2}\b/];
  const achados = arquivos.filter((a) => { const t = readFileSync(new URL(a, raiz), 'utf8'); return padroes.some((p) => p.test(t)); });
  assert.deepEqual(achados, []);
});

test('Nenhum endereço de servidor escrito nos arquivos', () => {
  const locais = /^(127\.|0\.0\.0\.0$)/;
  // O composer.lock só tem versões de pacotes, que parecem endereços
  const achados = arquivos.filter((a) => a !== 'composer.lock').flatMap((a) => (readFileSync(new URL(a, raiz), 'utf8').match(/(?<![\w.])(\d{1,3}\.){3}\d{1,3}(?![\w.])/g) ?? [])
    .filter((ip) => !locais.test(ip)).map((ip) => `${a}: ${ip}`));
  assert.deepEqual(achados, []);
});

test('Todo exemplo se declara como exemplo e não traz foto', () => {
  for (const a of arquivos.filter((x) => x.startsWith('public/exemplos/'))) {
    const c = JSON.parse(readFileSync(new URL(a, raiz), 'utf8'));
    assert.match(c.id, /^exemplo-/);
    assert.ok(c.pessoas.every((p) => !p.foto), a);
  }
});

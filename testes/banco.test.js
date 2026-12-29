// T02: o formato do banco atende às regras. Roda só quando há um PostgreSQL em DATABASE_URL.
import { test } from 'node:test';
import assert from 'node:assert/strict';
import { spawnSync } from 'node:child_process';
import { fileURLToPath } from 'node:url';

const raiz = fileURLToPath(new URL('../', import.meta.url));
const php = (...args) => spawnSync('php', args, { cwd: raiz, encoding: 'utf8' });

test('As tabelas são criadas e atendem às regras', { skip: !process.env.DATABASE_URL && 'sem DATABASE_URL' }, () => {
  for (const args of [
    ['bin/console', 'doctrine:migrations:migrate', '-n', '--allow-no-migration'],
    ['bin/console', 'doctrine:schema:validate'],
    ['testes/banco.php'],
    ['testes/loja.php'],
  ]) {
    const r = php(...args);
    assert.equal(r.status, 0, r.stdout + r.stderr);
  }
});

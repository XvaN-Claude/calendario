import { test } from 'node:test';
import assert from 'node:assert/strict';
import { readdirSync, readFileSync } from 'node:fs';
import { diasAte, emDias, noAno, porExtenso, proximas, ultimoDia, COMEMORATIVAS } from '../public/datas.js';

const dia = (a, m, d, h = 0) => new Date(a, m - 1, d, h);

test('R14: conta os dias que faltam, a qualquer hora do dia', () => {
  assert.equal(diasAte({ dia: 4, mes: 1 }, dia(2026, 12, 28, 23)), 7);
  assert.equal(diasAte({ dia: 28, mes: 12 }, dia(2026, 12, 28, 23)), 0);
  assert.equal(diasAte({ dia: 27, mes: 12 }, dia(2026, 12, 28)), 364);
  assert.deepEqual([0, 1, 7].map(emDias), ['é hoje!', 'é amanhã', 'em 7 dias']);
});

test('R15: lista as seis próximas, em ordem, virando o ano', () => {
  const festas = Array.from({ length: 12 }, (_, i) => ({ dia: 10, mes: i + 1 }));
  assert.deepEqual(proximas(festas, dia(2026, 11, 20)).map((f) => f.mes), [12, 1, 2, 3, 4, 5]);
});

test('R17: 29 de fevereiro cai no dia 28 quando o ano não é bissexto', () => {
  assert.equal(noAno({ dia: 29, mes: 2 }, 2027).getDate(), 28);
  assert.equal(noAno({ dia: 29, mes: 2 }, 2028).getDate(), 29);
  assert.equal(ultimoDia(2028, 2), 29);
});

test('R12: Dia das Mães e Dia dos Pais mudam a cada ano', () => {
  assert.deepEqual(COMEMORATIVAS.maes.em(2027), { dia: 9, mes: 5 });
  assert.deepEqual(COMEMORATIVAS.pais.em(2027), { dia: 8, mes: 8 });
  assert.deepEqual(COMEMORATIVAS.maes.em(2026), { dia: 10, mes: 5 });
});

test('R21: escreve o dia da semana certo', () => {
  assert.equal(porExtenso({ dia: 4, mes: 1 }, dia(2026, 12, 28)), 'segunda, 4 de janeiro');
});

test('Exemplos: toda festa aponta para pessoas que existem e datas válidas', () => {
  const pasta = new URL('../public/exemplos/', import.meta.url);
  for (const arquivo of readdirSync(pasta)) {
    const c = JSON.parse(readFileSync(new URL(arquivo, pasta)));
    const ids = new Set(c.pessoas.map((p) => p.id));
    assert.equal(ids.size, c.pessoas.length, arquivo);
    for (const f of c.festas) {
      assert.ok(f.pessoas.length && f.pessoas.every((id) => ids.has(id)), arquivo);
      assert.ok(f.mes >= 1 && f.mes <= 12 && f.dia >= 1 && f.dia <= ultimoDia(2028, f.mes), arquivo);
    }
  }
});

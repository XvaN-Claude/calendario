// Monta a página de um calendário. Os dados chegam prontos; nada de pessoal fica aqui.
import { MESES, SEMANA, semHora, ultimoDia, noAno, diasAte, emDias, porExtenso, proximas, COMEMORATIVAS } from './datas.js';
import { retrato, capa, esc } from './desenhos.js';

const $ = (id) => document.getElementById(id);
const EXEMPLOS = { familia: 'Família', trabalho: 'Trabalho', amigos: 'Amigos' };
const CORES = ['#D92B62', '#0E7564', '#7A3FC0', '#C2410C'];
const PAPEL = ['#D92B62', '#2350CC', '#fff', '#0E7564', '#F47B20'];
const hoje = semHora(new Date());

let cal, gente, atual = '', aberta = null;
let ano = hoje.getFullYear() + (hoje.getMonth() === 11 ? 1 : 0); // em dezembro já abre o ano que vem

const nomes = (f) => f.pessoas.map((id) => gente.get(id).nome).join(' e ');
const redonda = (f) => f.tipo === 'aniversario';
const tipo = (f) => ({ aniversario: 'Aniversário', casamento: 'Casamento' })[f.tipo] || f.nome;
const foto = (f, titulo) => {
  const p = f.pessoas.map((id) => gente.get(id));
  return `<span class="r ${redonda(f) ? '' : 'q'} ${p.length > 1 ? 'dupla' : ''}">${p.map((x) => retrato(x, titulo ? x.nome : '')).join('')}</span>`;
};
const chave = (f) => `${f.mes}-${f.dia}`;

function bandeiras() {
  const s = $('bandeiras'), l = s.clientWidth, a = s.clientHeight, n = Math.max(9, Math.round(l / 62)), p = l / n;
  if (!l) return;
  const y = (x) => a * 0.1 + Math.sin(Math.PI * (((x / l) * 3) % 1)) * a * 0.3;
  s.setAttribute('viewBox', `0 0 ${l} ${a}`);
  s.innerHTML = `<path fill="none" stroke="currentColor" stroke-width="2" d="M${Array.from({ length: 61 }, (_, k) => { const x = Math.min((k / 60) * l, l - 0.01); return `${x.toFixed(1)} ${y(x).toFixed(1)}`; }).join('L')}"/>${Array.from({ length: n }, (_, k) => { const x = k * p + p * 0.16, b = p * 0.68, h = a * 0.5; return `<path fill="${PAPEL[k % 5]}" d="M${x} ${y(x + b / 2)}h${b}v${h}l${-b / 2} ${-h * 0.28}l${-b / 2} ${h * 0.28}z"/>`; }).join('')}`;
}

function confetes() {
  let r = 7;
  const s = () => (r = (r * 16807) % 2147483647) / 2147483647;
  $('confetes').innerHTML = Array.from({ length: 44 }, (_, k) => {
    const l = 7 + s() * 7;
    return `<i class="confete" style="left:${k % 2 ? 93 + s() * 6 : s() * 6}%;top:${26 + s() * 60}%;width:${l}px;height:${s() > 0.5 ? l : l * 0.45}px;background:${PAPEL[k % 5]};transform:rotate(${s() * 180}deg)"></i>`;
  }).join('');
}

function montarCapa() {
  $('nome').textContent = cal.nome;
  const f = proximas(cal.festas, hoje, 1)[0];
  $('proximo').hidden = !f;
  if (f) {
    $('proximo').dataset.dia = chave(f);
    $('proximo').innerHTML = `${foto(f)}<span>${esc(nomes(f))} ${redonda(f) ? '' : `(${esc(tipo(f).toLowerCase())}) `}${emDias(diasAte(f, hoje))}</span>`;
  }
  const d = cal.destaque;
  $('cenario').innerHTML = capa(cal.tipo, cal.pessoas.filter((p) => !d?.pessoas.includes(p.id)));
  $('faixa').innerHTML = d ? `<div class="par">${d.pessoas.map((id) => `<button data-pessoa="${esc(id)}" aria-label="${esc(gente.get(id).nome)}"><span class="r">${retrato(gente.get(id))}</span></button>`).join('')}</div><strong>${esc(d.pessoas.map((id) => gente.get(id).nome).join(' e '))}</strong>${esc(d.texto || '')}` : '';
}

function montarProximas() {
  $('lista').innerHTML = proximas(cal.festas, hoje).map((f) => {
    const n = diasAte(f, hoje), perto = n <= 7;
    return `<li><button class="${perto ? 'ja' : ''}" data-dia="${chave(f)}">${foto(f)}<span class="txt"><b>${esc(nomes(f))}</b>${redonda(f) ? '' : `${esc(tipo(f))}, `}${porExtenso(f, hoje)}${perto ? `<em>${n ? 'Hora do presente' : 'Mande os parabéns'}</em>` : ''}</span><span class="falta">${n || 'Hoje'}${n ? `<small>${n === 1 ? 'dia' : 'dias'}</small>` : ''}</span></button></li>`;
  }).join('');
}

function montarAno() {
  const este = hoje.getFullYear();
  $('titulo-ano').textContent = `O ano de ${ano}`;
  $('anos').innerHTML = [este, este + 1].map((a) => `<button data-ano="${a}" aria-pressed="${a === ano}">${a}</button>`).join('');
  $('nav').innerHTML = MESES.map((m, k) => `<a href="#mes-${k + 1}" data-mes="${k + 1}" ${ano === este && k === hoje.getMonth() ? 'aria-current="date"' : ''} aria-label="${m}">${m.slice(0, 3)}</a>`).join('');
  const especiais = cal.comemorativas.map((c) => ({ ...COMEMORATIVAS[c], ...COMEMORATIVAS[c].em(ano) }));
  $('meses').innerHTML = MESES.map((m, k) => {
    const mes = k + 1, doMes = cal.festas.filter((f) => f.mes === mes).map((f) => ({ f, dia: noAno(f, ano).getDate() }));
    let grade = 'DSTQQSS'.split('').map((s, i) => `<span aria-label="${SEMANA[i]}">${s}</span>`).join('') + '<i></i>'.repeat(new Date(ano, k, 1).getDay());
    for (let dia = 1; dia <= ultimoDia(ano, mes); dia++) {
      const fs = doMes.filter((x) => x.dia === dia).map((x) => x.f), e = especiais.find((x) => x.mes === mes && x.dia === dia);
      const eHoje = ano === este && k === hoje.getMonth() && dia === hoje.getDate() ? 'hoje' : '';
      if (fs.length) grade += `<button class="dia ${eHoje}" data-dia="${chave(fs[0])}" aria-label="${dia}: ${esc(fs.map(nomes).join(', '))}">${foto(fs[0])}<span class="n">${dia}</span>${fs.length > 1 ? `<span class="mais">+${fs.length - 1}</span>` : ''}</button>`;
      else if (e) grade += `<div class="dia esp ${eHoje}" title="${e.nome}">${e.curto}<span class="n">${dia}</span></div>`;
      else grade += `<div class="dia ${eHoje}" ${eHoje ? 'aria-current="date"' : ''}>${dia}</div>`;
    }
    const linhas = [...doMes.map(({ f, dia }) => [dia, nomes(f), redonda(f) ? '' : tipo(f).toLowerCase()]), ...especiais.filter((e) => e.mes === mes).map((e) => [e.dia, e.nome, ''])].sort((a, b) => a[0] - b[0]);
    const recado = cal.mensagens[mes];
    return `<article class="mes" id="mes-${mes}" style="--cor:${CORES[k % 4]}"><header><h3>${m}</h3></header><div class="grade">${grade}</div><ul class="nomes">${linhas.map(([d, n, t]) => `<li><b>${d}</b><span>${esc(n)}${t ? ` <small>(${esc(t)})</small>` : ''}</span></li>`).join('')}</ul>${recado ? `<blockquote>${esc(recado)}</blockquote>` : ''}</article>`;
  }).join('');
  const comData = new Set(cal.festas.filter(redonda).flatMap((f) => f.pessoas));
  const sem = cal.pessoas.filter((p) => !comData.has(p.id));
  $('semdata').innerHTML = sem.length ? `Falta a data de aniversário:<div>${sem.map((p) => `<button data-pessoa="${esc(p.id)}"><span class="r">${retrato(p)}</span>${esc(p.nome)}</button>`).join('')}</div>` : '';
}

// Ideias de presente: por pessoa e só neste aparelho (R22)
const guarda = () => `presentes:${cal.id}`;
const ler = () => { try { return JSON.parse(localStorage.getItem(guarda()) || '{}'); } catch { return {}; } };
function anotar(id, muda) {
  try { const x = ler(); x[id] = { ...x[id], ...muda }; localStorage.setItem(guarda(), JSON.stringify(x)); } catch { /* sem espaço para guardar */ }
}

function ficha(id, festas) {
  const p = gente.get(id), g = ler()[id] || {};
  const linhas = festas.map((f) => {
    const anos = f.ano ? diaAnos(f) : 0;
    return `<p>${esc(tipo(f))}${f.pessoas.length > 1 ? ` de ${esc(nomes(f))}` : ''}: ${porExtenso(f, hoje)}, ${emDias(diasAte(f, hoje))}${anos > 0 ? `. Completa ${anos} ${anos === 1 ? 'ano' : 'anos'}` : ''}</p>`;
  }).join('') || '<p>Falta a data do aniversário</p>';
  return `<div class="pessoa"><span class="r">${retrato(p, p.nome)}</span><h3>${esc(p.nome)}</h3>${linhas}<div class="presente"><label for="ideia-${esc(id)}">Ideias de presente</label><textarea id="ideia-${esc(id)}" data-ideia="${esc(id)}" placeholder="Tamanho, cor preferida, o que já ganhou…">${esc(g.texto || '')}</textarea><label class="ok"><input type="checkbox" data-comprado="${esc(id)}" ${g.comprado ? 'checked' : ''}>Presente comprado</label><small>Só você vê: fica guardado neste aparelho.</small></div></div>`;
}
const diaAnos = (f) => { const h = hoje.getFullYear(); return (noAno(f, h) < hoje ? h + 1 : h) - f.ano; };

function abrir(alvo) {
  aberta = alvo;
  let html;
  if (alvo.pessoa) html = ficha(alvo.pessoa, cal.festas.filter((f) => f.pessoas.includes(alvo.pessoa)));
  else {
    const fs = cal.festas.filter((f) => chave(f) === alvo.dia);
    html = [...new Set(fs.flatMap((f) => f.pessoas))].map((id) => ficha(id, fs.filter((f) => f.pessoas.includes(id)))).join('');
  }
  $('gente').innerHTML = html;
  if (!$('ficha').open) $('ficha').showModal();
  $('ficha').scrollTop = 0;
}

async function carregar(qual) {
  atual = qual;
  const resposta = await fetch(`exemplos/${qual}.json`);
  cal = await resposta.json();
  gente = new Map(cal.pessoas.map((p) => [p.id, p]));
  montarCapa(); montarProximas(); montarAno();
  $('exemplos').innerHTML = Object.entries(EXEMPLOS).map(([k, n]) => `<a href="#${k}" ${k === qual ? 'aria-current="page"' : ''}>${n}</a>`).join('');
}

document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-mes],[data-ano],[data-dia],[data-pessoa]');
  if (b?.dataset.mes) { e.preventDefault(); $(`mes-${b.dataset.mes}`).scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); }
  else if (b?.dataset.ano) { ano = +b.dataset.ano; montarAno(); }
  else if (b?.dataset.dia) abrir({ dia: b.dataset.dia });
  else if (b?.dataset.pessoa) abrir({ pessoa: b.dataset.pessoa });
  else if (e.target === $('ficha')) $('ficha').close();
});
$('fechar').addEventListener('click', () => $('ficha').close());
$('ficha').addEventListener('close', () => { aberta = null; });
$('gente').addEventListener('input', (e) => { if (e.target.dataset.ideia) anotar(e.target.dataset.ideia, { texto: e.target.value }); });
$('gente').addEventListener('change', (e) => { if (e.target.dataset.comprado) anotar(e.target.dataset.comprado, { comprado: e.target.checked }); });
new ResizeObserver(bandeiras).observe($('bandeiras'));
confetes();

// A propaganda é a entrada; cada exemplo tem o seu endereço (#familia, #trabalho, #amigos)
async function rota() {
  const qual = location.hash.slice(1), exemplo = Object.hasOwn(EXEMPLOS, qual);
  if ($('ficha').open) $('ficha').close();
  if (exemplo && qual !== atual) await carregar(qual);
  $('inicio').hidden = exemplo;
  $('calendario').hidden = !exemplo;
  document.title = exemplo ? cal.nome : 'Calendário de aniversários';
  scrollTo(0, 0);
}
addEventListener('hashchange', rota);

async function montarInicio() {
  const grupos = await Promise.all(Object.keys(EXEMPLOS).map(async (k) => (await fetch(`exemplos/${k}.json`)).json()));
  $('vitrine').innerHTML = capa('amigos', grupos.flatMap((g) => g.pessoas.filter((p) => p.desenho && !g.destaque?.pessoas.includes(p.id)).slice(0, 5))).replace(/data-pessoa="[^"]*"/g, 'tabindex="-1" disabled');
  $('grupos').innerHTML = grupos.map((g) => `<a class="grupo" href="#${g.tipo}"><span class="mini">${capa(g.tipo, g.pessoas.filter((p) => !g.destaque?.pessoas.includes(p.id))).replace(/<button/g, '<span').replace(/<\/button>/g, '</span>')}</span><b>${EXEMPLOS[g.tipo]}</b><span>${esc(g.nome)}, ${g.pessoas.length} pessoas</span><u>Abrir este exemplo</u></a>`).join('');
}

// Ao atualizar a página publicada, volta para onde a pessoa estava
const quente = window.claude?.hot;
quente?.snapshot?.(() => ({ aberta, ano }));
const iniciar = async (d) => { if (d?.ano) ano = d.ano; await rota(); if (d?.aberta && atual) abrir(d.aberta); montarInicio(); };
if (quente?.ready) quente.ready(iniciar); else iniciar();

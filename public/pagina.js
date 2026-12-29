// Monta a página de um calendário. Os dados chegam prontos; nada de pessoal fica aqui.
import { MESES, SEMANA, semHora, ultimoDia, noAno, vale, iso, proxima, diasAte, emDias, porExtenso, proximas, anos, lembretes, COMEMORATIVAS } from './datas.js';
import { retrato, capa, esc } from './desenhos.js';

const $ = (id) => document.getElementById(id);
const EXEMPLOS = { familia: 'Família', trabalho: 'Trabalho', amigos: 'Amigos' };
const CORES = ['#D92B62', '#0E7564', '#7A3FC0', '#C2410C'];
const PAPEL = ['#D92B62', '#2350CC', '#fff', '#0E7564', '#F47B20'];
const hoje = semHora(new Date());

const DADOS = document.body.dataset.dados; // endereço dos dados de um calendário de verdade
let cal, gente, atual = '', aberta = null;
let ano = hoje.getFullYear() + (hoje.getMonth() === 11 ? 1 : 0); // em dezembro já abre o ano que vem

const nomes = (f) => f.pessoas.map((id) => gente.get(id).nome).join(', ').replace(/, ([^,]*)$/, ' e $1');
const redonda = (f) => f.tipo === 'aniversario';
const tipo = (f) => ({ aniversario: 'Aniversário', casamento: 'Casamento' })[f.tipo] || f.titulo;
const foto = (f, titulo) => {
  const p = f.pessoas.slice(0, 2).map((id) => gente.get(id));
  return `<span class="r ${redonda(f) ? '' : 'q'} ${p.length > 1 ? 'dupla' : ''}">${p.map((x) => retrato(x, titulo ? x.nome : '')).join('')}</span>`;
};
const chave = (f) => `${f.mes}-${f.dia}`;
const coracao = (f) => {
  const sim = !!marcas.favoritos[f.id];
  return `<button class="coracao" data-fav="${esc(f.id)}" aria-pressed="${sim}" aria-label="${sim ? 'Tirar dos favoritos' : 'Marcar como favorito'}: ${esc(nomes(f))}"><svg viewBox="0 0 24 24" aria-hidden="true"><path d="M12 20.5C5 15.500 2.500 12 2.500 8.300 2.500 5.400 4.700 3.300 7.300 3.300c1.900 0 3.600 1 4.700 2.700 1.100-1.700 2.800-2.700 4.700-2.700 2.600 0 4.800 2.100 4.800 5 0 3.700-2.500 7.200-9.500 12.200z"/></svg></button>`;
};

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
  const pendentes = lembretes(cal.festas, marcas.favoritos, hoje);
  $('lembrar').hidden = !pendentes.length;
  $('lembretes').innerHTML = pendentes.map(({ festa: f, data, falta }) => `<li class="cartao tarefa"><button data-dia="${chave(f)}">${foto(f)}<span class="txt"><b>${esc(nomes(f))}</b>${redonda(f) ? '' : `${esc(tipo(f))}, `}${emDias(falta)}${anos(f, data) ? `, ${anos(f, data)}` : ''}</span></button>${coracao(f)}<button class="concluir" data-concluir="${esc(f.id)}" data-data="${iso(data)}">Concluído</button></li>`).join('');
  $('dica').hidden = !cal.festas.length || Object.keys(marcas.favoritos).length > 0;
  $('lista').innerHTML = proximas(cal.festas, hoje).map((f) => {
    const n = diasAte(f, hoje), perto = n <= 7, conta = anos(f, proxima(f, hoje));
    return `<li class="cartao ${perto ? 'ja' : ''}"><button data-dia="${chave(f)}">${foto(f)}<span class="txt"><b>${esc(nomes(f))}</b>${redonda(f) ? '' : `${esc(tipo(f))}, `}${porExtenso(f, hoje)}${conta ? `, ${conta}` : ''}${perto ? `<em>${n ? 'Hora do presente' : 'Mande os parabéns'}</em>` : ''}</span><span class="falta">${n || 'Hoje'}${n ? `<small>${n === 1 ? 'dia' : 'dias'}</small>` : ''}</span></button>${coracao(f)}</li>`;
  }).join('') || '<li class="vazio">Ainda não há nenhuma festa com data.</li>';
}

function montarAno() {
  const este = hoje.getFullYear();
  $('titulo-ano').textContent = `O ano de ${ano}`;
  $('anos').innerHTML = [...(cal.festas.some((f) => vale(f, este - 1)) ? [este - 1] : []), este, este + 1].map((a) => `<button data-ano="${a}" aria-pressed="${a === ano}">${a}</button>`).join('');
  $('nav').innerHTML = MESES.map((m, k) => `<a href="#mes-${k + 1}" data-mes="${k + 1}" ${ano === este && k === hoje.getMonth() ? 'aria-current="date"' : ''} aria-label="${m}">${m.slice(0, 3)}</a>`).join('');
  const especiais = cal.comemorativas.map((c) => ({ ...COMEMORATIVAS[c], ...COMEMORATIVAS[c].em(ano) }));
  $('meses').innerHTML = MESES.map((m, k) => {
    const mes = k + 1, doMes = cal.festas.filter((f) => f.mes === mes && vale(f, ano)).map((f) => ({ f, dia: noAno(f, ano).getDate() }));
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

// Ideias de presente (R22) e favoritos (R49): na conta de quem entrou, ou só neste aparelho
let marcas = { presentes: {}, favoritos: {} };
const gaveta = () => `marcas:${cal.id}`;
const doAparelho = () => { try { return { presentes: {}, favoritos: {}, ...JSON.parse(localStorage.getItem(gaveta()) || '{}') }; } catch { return { presentes: {}, favoritos: {} }; } };
const enviar = async (dados) => {
  const r = await fetch(DADOS.replace(/dados$/, 'marcas'), { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(dados), keepalive: true });
  if (!r.ok) throw new Error(r.status);
};
const espera = {};
function marcar(grupo, id, valor, calma = 0) {
  if (valor) marcas[grupo][id] = valor; else delete marcas[grupo][id];
  if (!cal.marcas) {
    try { localStorage.setItem(gaveta(), JSON.stringify(marcas)); } catch { /* sem espaço para guardar */ }
    return;
  }
  const k = grupo + id;
  clearTimeout(espera[k]);
  espera[k] = setTimeout(() => enviar({ [grupo]: { [id]: valor } }).then(() => avisar(''), () => avisar('Não deu para guardar agora. Confira a internet e tente de novo.')), calma);
}
const avisar = (t) => { $('recado').textContent = t; $('recado').hidden = !t; };

async function abrirMarcas() {
  const local = doAparelho();
  if (!cal.marcas) { marcas = local; return; }
  marcas = cal.marcas;
  // Ao entrar na conta, o que estava no aparelho vai junto, sem apagar o que já havia nela
  const novas = (grupo, existe) => Object.fromEntries(Object.entries(local[grupo]).filter(([id]) => existe(id) && !marcas[grupo][id]));
  const levar = { presentes: novas('presentes', (id) => gente.has(id)), favoritos: novas('favoritos', (id) => cal.festas.some((f) => f.id === id)) };
  if (Object.keys(levar.presentes).length + Object.keys(levar.favoritos).length) {
    try { await enviar(levar); } catch { return; }
    Object.assign(marcas.presentes, levar.presentes); Object.assign(marcas.favoritos, levar.favoritos);
  }
  try { localStorage.removeItem(gaveta()); } catch { /* nada a fazer */ }
}

function ficha(id, festas) {
  const p = gente.get(id), g = marcas.presentes[id] || {};
  const linhas = festas.map((f) => {
    const d = proxima(f, hoje), conta = anos(f, d);
    return `<p class="festa">${coracao(f)}<span>${esc(tipo(f))}${f.pessoas.length > 1 ? ` de ${esc(nomes(f))}` : ''}: ${porExtenso(f, hoje)}${d ? `, ${emDias(diasAte(f, hoje))}` : ''}${conta ? `, ${conta}` : ''}</span></p>`;
  }).join('') || '<p>Falta a data do aniversário</p>';
  return `<div class="pessoa"><span class="r">${retrato(p, p.nome)}</span><h3>${esc(p.nome)}</h3>${linhas}<div class="presente"><label for="ideia-${esc(id)}">Ideias de presente</label><textarea id="ideia-${esc(id)}" data-ideia="${esc(id)}" maxlength="5000" placeholder="Tamanho, cor preferida, o que já ganhou…">${esc(g.texto || '')}</textarea><label class="ok"><input type="checkbox" data-comprado="${esc(id)}" ${g.comprado ? 'checked' : ''}>Presente comprado</label><small>Só você vê: fica guardado ${cal.marcas ? 'na sua conta' : 'neste aparelho'}.</small></div></div>`;
}

function abrir(alvo) {
  aberta = alvo;
  let html;
  if (alvo.pessoa) html = ficha(alvo.pessoa, cal.festas.filter((f) => f.pessoas.includes(alvo.pessoa)));
  else {
    const fs = cal.festas.filter((f) => chave(f) === alvo.dia && (vale(f, ano) || vale(f, hoje.getFullYear()) || proxima(f, hoje)));
    html = [...new Set(fs.flatMap((f) => f.pessoas))].map((id) => ficha(id, fs.filter((f) => f.pessoas.includes(id)))).join('');
  }
  $('gente').innerHTML = html;
  if (!$('ficha').open) $('ficha').showModal();
  $('ficha').scrollTop = 0;
}

async function carregar(qual) {
  atual = qual;
  const resposta = await fetch(DADOS || `exemplos/${qual}.json`);
  cal = await resposta.json();
  cal.festas.forEach((f) => { f.id ??= [f.tipo, f.mes, f.dia, ...f.pessoas].join('-'); });
  gente = new Map(cal.pessoas.map((p) => [p.id, p]));
  await abrirMarcas();
  montarCapa(); montarProximas(); montarAno();
  if (!DADOS) $('exemplos').innerHTML = Object.entries(EXEMPLOS).map(([k, n]) => `<a href="#${k}" ${k === qual ? 'aria-current="page"' : ''}>${n}</a>`).join('');
}

document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-mes],[data-ano],[data-fav],[data-concluir],[data-dia],[data-pessoa]');
  if (b?.dataset.mes) { e.preventDefault(); $(`mes-${b.dataset.mes}`).scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' }); }
  else if (b?.dataset.ano) { ano = +b.dataset.ano; montarAno(); }
  else if (b?.dataset.fav) {
    const id = b.dataset.fav, naFicha = $('gente').contains(b);
    marcar('favoritos', id, marcas.favoritos[id] ? null : { desde: iso(hoje), concluido: null });
    montarProximas();
    if (naFicha) b.outerHTML = coracao(cal.festas.find((f) => f.id === id));
    (naFicha ? $('gente') : $('lista')).querySelector(`[data-fav="${CSS.escape(id)}"]`)?.focus();
  } else if (b?.dataset.concluir) {
    const id = b.dataset.concluir;
    marcar('favoritos', id, { ...marcas.favoritos[id], concluido: b.dataset.data });
    montarProximas();
    $('titulo-prox').focus();
  }
  else if (b?.dataset.dia) abrir({ dia: b.dataset.dia });
  else if (b?.dataset.pessoa) abrir({ pessoa: b.dataset.pessoa });
  else if (e.target === $('ficha')) $('ficha').close();
});
$('fechar').addEventListener('click', () => $('ficha').close());
$('ficha').addEventListener('close', () => { aberta = null; });
const anotar = (id, muda, calma) => marcar('presentes', id, { texto: '', comprado: false, ...marcas.presentes[id], ...muda }, calma);
$('gente').addEventListener('input', (e) => { if (e.target.dataset.ideia) anotar(e.target.dataset.ideia, { texto: e.target.value }, 600); });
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
if (!DADOS) addEventListener('hashchange', rota);

async function montarInicio() {
  const grupos = await Promise.all(Object.keys(EXEMPLOS).map(async (k) => (await fetch(`exemplos/${k}.json`)).json()));
  $('vitrine').innerHTML = capa('amigos', grupos.flatMap((g) => g.pessoas.filter((p) => p.desenho && !g.destaque?.pessoas.includes(p.id)).slice(0, 5))).replace(/data-pessoa="[^"]*"/g, 'tabindex="-1" disabled');
  $('grupos').innerHTML = grupos.map((g) => `<a class="grupo" href="#${g.tipo}"><span class="mini">${capa(g.tipo, g.pessoas.filter((p) => !g.destaque?.pessoas.includes(p.id))).replace(/<button/g, '<span').replace(/<\/button>/g, '</span>')}</span><b>${EXEMPLOS[g.tipo]}</b><span>${esc(g.nome)}, ${g.pessoas.length} pessoas</span><u>Abrir este exemplo</u></a>`).join('');
}

// Ao atualizar a página publicada, volta para onde a pessoa estava
const quente = window.claude?.hot;
quente?.snapshot?.(() => ({ aberta, ano }));
const iniciar = async (d) => {
  if (DADOS) { await carregar('calendario'); return; }
  if (d?.ano) ano = d.ano; await rota(); if (d?.aberta && atual) abrir(d.aberta); montarInicio(); };
if (quente?.ready) quente.ready(iniciar); else iniciar();

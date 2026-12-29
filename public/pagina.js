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
let visto = { ano: hoje.getFullYear(), mes: hoje.getMonth() + 1 }, inteiro = false; // abre no mês atual (R17)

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
  const { ano } = visto, este = hoje.getFullYear(), oMes = hoje.getMonth() + 1;
  const passo = inteiro ? 'ano' : 'mês';
  $('titulo-ano').textContent = inteiro ? 'O ano inteiro' : 'Mês a mês';
  $('anos').innerHTML = `<button data-passo="-1" aria-label="${passo[0].toUpperCase() + passo.slice(1)} anterior">‹</button><strong aria-live="polite">${inteiro ? ano : `${MESES[visto.mes - 1]} de ${ano}`}</strong><button data-passo="1" aria-label="Próximo ${passo}">›</button>${ano === este && (inteiro || visto.mes === oMes) ? '' : '<button data-hoje>Hoje</button>'}<button data-inteiro>${inteiro ? 'Ver só um mês' : 'Ver o ano inteiro'}</button>`;
  $('nav').innerHTML = MESES.map((m, k) => `<a href="#mes-${k + 1}" data-mes="${k + 1}" ${(inteiro ? ano === este && k + 1 === oMes : k + 1 === visto.mes) ? 'aria-current="true"' : ''} aria-label="${m}">${m.slice(0, 3)}</a>`).join('');
  const atualNoMenu = $('nav').querySelector('[aria-current]');
  if (atualNoMenu) $('nav').scrollLeft = atualNoMenu.offsetLeft - $('nav').offsetLeft - ($('nav').clientWidth - atualNoMenu.offsetWidth) / 2;
  const especiais = cal.comemorativas.map((c) => ({ ...COMEMORATIVAS[c], ...COMEMORATIVAS[c].em(ano) }));
  $('meses').className = `meses ${inteiro ? '' : 'um'}`;
  $('meses').innerHTML = (inteiro ? MESES.map((_, k) => k + 1) : [visto.mes]).map((mes) => {
    const k = mes - 1, doMes = cal.festas.filter((f) => f.mes === mes && vale(f, ano)).map((f) => ({ f, dia: noAno(f, ano).getDate() }));
    let grade = 'DSTQQSS'.split('').map((s, i) => `<span aria-label="${SEMANA[i]}">${s}</span>`).join('') + '<i></i>'.repeat(new Date(ano, k, 1).getDay());
    for (let dia = 1; dia <= ultimoDia(ano, mes); dia++) {
      const fs = doMes.filter((x) => x.dia === dia).map((x) => x.f), e = especiais.find((x) => x.mes === mes && x.dia === dia);
      const eHoje = ano === este && mes === oMes && dia === hoje.getDate() ? 'hoje' : '';
      if (fs.length) grade += `<button class="dia ${eHoje}" data-dia="${chave(fs[0])}" aria-label="${dia}: ${esc(fs.map(nomes).join(', '))}">${foto(fs[0])}<span class="n">${dia}</span>${fs.length > 1 ? `<span class="mais">+${fs.length - 1}</span>` : ''}</button>`;
      else if (e) grade += `<div class="dia esp ${eHoje}" title="${e.nome}">${e.curto}<span class="n">${dia}</span></div>`;
      else grade += `<div class="dia ${eHoje}" ${eHoje ? 'aria-current="date"' : ''}>${dia}</div>`;
    }
    const linhas = [...doMes.map(({ f, dia }) => [dia, nomes(f), [redonda(f) ? '' : tipo(f).toLowerCase(), f.escondida ? 'escondida' : ''].filter(Boolean).join(', ')]), ...especiais.filter((e) => e.mes === mes).map((e) => [e.dia, e.nome, ''])].sort((a, b) => a[0] - b[0]);
    const recado = cal.mensagens[mes];
    return `<article class="mes" id="mes-${mes}" style="--cor:${CORES[k % 4]}"><header><h3>${MESES[k]} <small>${ano}</small></h3></header><div class="grade">${grade}</div><ul class="nomes">${linhas.map(([d, n, t]) => `<li><b>${d}</b><span>${esc(n)}${t ? ` <small>(${esc(t)})</small>` : ''}</span></li>`).join('') || '<li class="nada">Nenhuma festa neste mês</li>'}</ul>${recado ? `<blockquote>${esc(recado)}</blockquote>` : ''}</article>`;
  }).join('');
  const comData = new Set(cal.festas.filter(redonda).flatMap((f) => f.pessoas));
  const sem = cal.semdata ? cal.semdata.map((id) => gente.get(id)) : cal.pessoas.filter((p) => !comData.has(p.id));
  $('semdata').innerHTML = sem.length ? `Falta a data de aniversário:<div>${sem.map((p) => `<button data-pessoa="${esc(p.id)}"><span class="r">${retrato(p)}</span>${esc(p.nome)}</button>`).join('')}</div>` : '';
}
function andar(n) {
  if (inteiro) visto.ano += n;
  else { const d = new Date(visto.ano, visto.mes - 1 + n, 1); visto = { ano: d.getFullYear(), mes: d.getMonth() + 1 }; }
  visto.ano = Math.min(2200, Math.max(1800, visto.ano));
  montarAno();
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

// Lista de desejos (R40, R45, R46): quem é envolvido escreve; quem não é marca o que já comprou
const reais = (c) => (c / 100).toLocaleString('pt-BR', { style: 'currency', currency: 'BRL' });
const barras = (d) => d.split('-').reverse().join('/');
const formulario = (f, d = {}) => `<form class="desejo-form" data-festa="${esc(f.id)}" ${d.id ? `data-id="${esc(d.id)}"` : ''}>
  <label>Link da loja <small>(opcional)</small><input name="link" type="url" inputmode="url" value="${esc(d.link || '')}" placeholder="Cole o link, e a página busca o resto"></label>
  <p class="busca" role="status" hidden></p>
  <label>O que é<input name="nome" required maxlength="160" value="${esc(d.nome || '')}"></label>
  <label>Preço <small>(opcional)</small><input name="preco" inputmode="decimal" value="${d.preco == null ? '' : (d.preco / 100).toFixed(2).replace('.', ',')}" placeholder="120,00"></label>
  <label>Foto <small>(opcional)</small><input name="foto" type="file" accept="image/*"></label><img class="amostra" alt="Foto do presente" ${d.foto ? `src="${esc(d.foto)}"` : 'hidden'}>
  <button class="botao">${d.id ? 'Guardar' : 'Colocar na lista'}</button></form>`;

function desejos(f) {
  const lista = f.desejos || [], marca = lista.some((d) => 'comprado' in d);
  if (!lista.length && !f.envolvido) return '';
  return `<section class="desejos"><h4>Lista de desejos</h4>${lista.length ? `<ul>${lista.map((d) => `<li>${d.foto ? `<img src="${esc(d.foto)}" alt="" loading="lazy">` : ''}<div><b>${esc(d.nome)}</b>${d.preco == null ? '' : `<span>${reais(d.preco)} em ${barras(d.precoEm)}</span>`}${d.link ? `<a href="${esc(d.link)}" target="_blank" rel="noopener noreferrer nofollow">Abrir na loja</a>` : ''}${
    f.envolvido ? `<details><summary>Mudar</summary>${formulario(f, d)}<button class="perigo" data-apagar-desejo="${esc(d.id)}">Tirar da lista</button></details>`
      : !('comprado' in d) ? '' : d.comprado && !d.fuiEu ? '<strong class="comprado">✓ Já comprado</strong>' : `<button class="comprar" data-comprar="${esc(d.id)}" data-sim="${d.comprado ? '' : 1}">${d.comprado ? '✓ Você comprou. Desfazer?' : 'Eu compro este'}</button>`}</div></li>`).join('')}</ul>` : '<p>A lista está vazia. Conte ao grupo o que faria feliz.</p>'}${
    f.envolvido ? `<details class="novo" ${lista.length ? '' : 'open'}><summary>Colocar um desejo</summary>${formulario(f)}</details><button class="leve" data-esconder="${esc(f.id)}" data-sim="${f.escondida ? '' : 1}">${f.escondida ? 'Mostrar esta festa de novo' : 'Esconder esta festa de todos'}</button>`
      : DADOS && lista.length && !marca ? '<small>Para combinar quem compra o quê, entre pelo seu convite pessoal. Peça a quem cuida do calendário.</small>' : ''}</section>`;
}

const desenharFoto = async (arquivo) => {
  const b = await createImageBitmap(arquivo, { imageOrientation: 'from-image' }), n = Math.min(b.width, b.height), t = Object.assign(document.createElement('canvas'), { width: Math.min(640, n), height: Math.min(640, n) });
  t.getContext('2d').drawImage(b, (b.width - n) / 2, (b.height - n) / 2, n, n, 0, 0, t.width, t.height);
  return new Promise((ok) => t.toBlob(ok, 'image/jpeg', 0.86));
};
const deBase64 = (url) => new Blob([Uint8Array.from(atob(url.split(',')[1]), (c) => c.charCodeAt(0))], { type: 'image/jpeg' });

// Faz a ação no servidor, busca os dados de novo e mantém a ficha aberta
async function agir(caminho, dados) {
  try {
    const r = await fetch(DADOS.replace(/dados$/, caminho), { method: 'POST', body: dados });
    const erro = r.ok ? '' : (await r.json().catch(() => ({}))).erro || 'Não deu para fazer isso agora. Tente de novo.';
    if (r.ok || r.status === 409) { await buscar(); montarProximas(); montarAno(); if (aberta) abrir(aberta, true); }
    dizer(erro);
    return r.ok;
  } catch { dizer('Não deu para falar com o servidor. Confira a internet e tente de novo.'); return false; }
}
const dizer = (t) => { $('recado-ficha').textContent = t; $('recado-ficha').hidden = !t; if (t) $('recado-ficha').scrollIntoView({ block: 'nearest' }); };
const corpo = (o) => { const f = new FormData(); Object.entries(o).forEach(([k, v]) => f.set(k, v)); return f; };

function ficha(id, festas, jaFoi = new Set()) {
  const p = gente.get(id), g = marcas.presentes[id] || {};
  const linhas = festas.map((f) => {
    const d = proxima(f, hoje), conta = anos(f, d);
    return `<p class="festa">${coracao(f)}<span>${esc(tipo(f))}${f.pessoas.length > 1 ? ` de ${esc(nomes(f))}` : ''}: ${porExtenso(f, hoje)}${d ? `, ${emDias(diasAte(f, hoje))}` : ''}${conta ? `, ${conta}` : ''}${f.escondida ? '. <b>Escondida:</b> só donos e envolvidos veem' : ''}</span></p>`;
  }).join('') || '<p>Falta a data do aniversário</p>';
  return `<div class="pessoa"><span class="r">${retrato(p, p.nome)}</span><h3>${esc(p.nome)}</h3>${linhas}${festas.filter((f) => !jaFoi.has(f.id) && jaFoi.add(f.id)).map(desejos).join('')}<div class="presente"><label for="ideia-${esc(id)}">Ideias de presente</label><textarea id="ideia-${esc(id)}" data-ideia="${esc(id)}" maxlength="5000" placeholder="Tamanho, cor preferida, o que já ganhou…">${esc(g.texto || '')}</textarea><label class="ok"><input type="checkbox" data-comprado="${esc(id)}" ${g.comprado ? 'checked' : ''}>Presente comprado</label><small>Só você vê: fica guardado ${cal.marcas ? 'na sua conta' : 'neste aparelho'}.</small></div></div>`;
}

function abrir(alvo, mesma = false) {
  aberta = alvo;
  const rolagem = $('ficha').scrollTop, { ano } = visto;
  let html;
  if (alvo.pessoa) html = ficha(alvo.pessoa, cal.festas.filter((f) => f.pessoas.includes(alvo.pessoa)));
  else {
    const fs = cal.festas.filter((f) => chave(f) === alvo.dia && (vale(f, ano) || vale(f, hoje.getFullYear()) || proxima(f, hoje)));
    const vistas = new Set();
    html = [...new Set(fs.flatMap((f) => f.pessoas))].map((id) => ficha(id, fs.filter((f) => f.pessoas.includes(id)), vistas)).join('');
  }
  $('gente').innerHTML = html;
  if (!$('ficha').open) $('ficha').showModal();
  if (!mesma) dizer('');
  $('ficha').scrollTop = mesma ? rolagem : 0;
}

async function buscar(qual = atual) {
  const resposta = await fetch(DADOS || `exemplos/${qual}.json`);
  cal = await resposta.json();
  cal.festas.forEach((f) => { f.id ??= [f.tipo, f.mes, f.dia, ...f.pessoas].join('-'); });
  gente = new Map(cal.pessoas.map((p) => [p.id, p]));
  await abrirMarcas();
}
async function carregar(qual) {
  atual = qual;
  await buscar(qual);
  montarCapa(); montarProximas(); montarAno();
  if (!DADOS) $('exemplos').innerHTML = Object.entries(EXEMPLOS).map(([k, n]) => `<a href="#${k}" ${k === qual ? 'aria-current="page"' : ''}>${n}</a>`).join('');
}

document.addEventListener('click', (e) => {
  const b = e.target.closest('[data-mes],[data-passo],[data-hoje],[data-inteiro],[data-comprar],[data-apagar-desejo],[data-esconder],[data-fav],[data-concluir],[data-dia],[data-pessoa]');
  if (b?.dataset.mes) {
    e.preventDefault();
    if (inteiro) $(`mes-${b.dataset.mes}`).scrollIntoView({ behavior: matchMedia('(prefers-reduced-motion: reduce)').matches ? 'auto' : 'smooth' });
    else { visto.mes = +b.dataset.mes; montarAno(); }
  } else if (b?.dataset.passo) { andar(+b.dataset.passo); $('anos').querySelector(`[data-passo="${b.dataset.passo}"]`).focus(); }
  else if (b && 'hoje' in b.dataset) { visto = { ano: hoje.getFullYear(), mes: hoje.getMonth() + 1 }; montarAno(); $('anos').querySelector('[data-passo]').focus(); }
  else if (b && 'inteiro' in b.dataset) { inteiro = !inteiro; montarAno(); $('anos').querySelector('[data-inteiro]').focus(); }
  else if (b?.dataset.comprar) {
    const id = b.dataset.comprar, sim = b.dataset.sim;
    if (DADOS) agir(`desejo/${id}/comprado`, corpo({ sim }));
    else { Object.assign(cal.festas.flatMap((f) => f.desejos || []).find((d) => d.id === id), { comprado: !!sim, fuiEu: !!sim }); abrir(aberta, true); }
  } else if (b?.dataset.apagarDesejo) { if (confirm('Tirar este desejo da lista?')) agir(`desejo/${b.dataset.apagarDesejo}/apagar`, corpo({})); }
  else if (b?.dataset.esconder) { if (!b.dataset.sim || confirm('A festa some para o grupo inteiro. Só você, os outros envolvidos e quem cuida do calendário continuam vendo. Esconder?')) agir(`festa/${b.dataset.esconder}/esconder`, corpo({ sim: b.dataset.sim })); }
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
$('gente').addEventListener('change', async (e) => {
  const form = e.target.closest('.desejo-form');
  if (!form) return;
  const amostra = form.querySelector('.amostra'), recado = form.querySelector('.busca');
  const mostrar = (blob) => { form.imagem = blob; amostra.src = URL.createObjectURL(blob); amostra.hidden = false; };
  if (e.target.name === 'foto' && e.target.files[0]) {
    try { mostrar(await desenharFoto(e.target.files[0])); } catch { dizer('Não deu para ler essa foto. Escolha outra.'); }
  } else if (e.target.name === 'link' && e.target.value) {
    recado.hidden = false; recado.textContent = 'Buscando na loja…';
    try {
      const r = await fetch(DADOS.replace(/dados$/, `festa/${form.dataset.festa}/loja`), { method: 'POST', body: corpo({ link: e.target.value }) }), x = await r.json();
      if (!r.ok) throw new Error(x.erro);
      if (x.nome) form.nome.value = x.nome;
      if (x.preco != null) form.preco.value = (x.preco / 100).toFixed(2).replace('.', ',');
      if (x.foto) mostrar(deBase64(x.foto));
      recado.textContent = x.preco == null ? 'Confira e complete o preço, que a loja não informou.' : 'Pronto. Confira antes de colocar na lista.';
    } catch (erro) { recado.textContent = erro.message || 'Não deu para ler essa página. Preencha à mão.'; }
  }
});
$('gente').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = e.target, dados = corpo({ nome: form.nome.value, link: form.link.value, preco: form.preco.value, ...(form.dataset.id && { id: form.dataset.id }), ...(form.imagem && { foto: new File([form.imagem], 'foto.jpg', { type: 'image/jpeg' }) }) });
  form.querySelector('.botao').disabled = true;
  if (!await agir(`festa/${form.dataset.festa}/desejo`, dados)) form.querySelector('.botao').disabled = false;
});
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
quente?.snapshot?.(() => ({ aberta, visto, inteiro }));
const iniciar = async (d) => {
  if (DADOS) { await carregar('calendario'); return; }
  if (d?.visto) ({ visto, inteiro } = d); await rota(); if (d?.aberta && atual) abrir(d.aberta); montarInicio(); };
if (quente?.ready) quente.ready(iniciar); else iniciar();

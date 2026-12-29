// Desenhos da página: rostos inventados, iniciais e a capa de cada tipo de grupo.

const PELE = ['#F3C9A5', '#E0A677', '#C68350', '#9A5B34', '#6E3F24', '#F7D9BF'];
const CABELO = ['#2A1B14', '#4A2C1A', '#8A4B22', '#D9A441', '#B9B4AC', '#1F2333'];
const FUNDO = ['#8FD3FF', '#FFD66B', '#FFB3C7', '#B7E4C7', '#CDBDF5', '#FFC49B'];
const ROUPA = ['#2350CC', '#D92B62', '#0E7564', '#C2410C', '#7A3FC0', '#1E1B52'];

const esc = (t) => String(t).replace(/[&<>"']/g, (c) => `&#${c.charCodeAt(0)};`);

const quadro = (conteudo, fundo, titulo) =>
  `<svg viewBox="0 0 100 100" preserveAspectRatio="xMidYMid slice" ${titulo ? `role="img" aria-label="${esc(titulo)}"` : 'aria-hidden="true"'}><rect width="100" height="100" fill="${fundo}"/>${conteudo}</svg>`;

function rosto(n) {
  const p = PELE[n % 6], c = CABELO[(n * 5 + 1) % 6], r = ROUPA[(n * 7 + 2) % 6], estilo = n % 5;
  const tras = {
    0: `<path d="M22 50c0-46 56-46 56 0v34H22z" fill="${c}"/>`,
    1: '',
    2: `<g fill="${c}"><circle cx="28" cy="40" r="16"/><circle cx="72" cy="40" r="16"/><circle cx="50" cy="26" r="20"/><circle cx="34" cy="28" r="15"/><circle cx="66" cy="28" r="15"/><circle cx="25" cy="54" r="11"/><circle cx="75" cy="54" r="11"/></g>`,
    3: `<circle cx="50" cy="14" r="11" fill="${c}"/>`,
    4: '',
  }[estilo];
  const franja = {
    0: 'M28 47c2-26 42-26 44 0-12-2-20-8-24-14-4 7-11 12-20 14z',
    1: 'M27 46c-2-30 48-30 46 0-4-10-10-13-23-13s-19 3-23 13z',
    2: 'M30 44c4-16 36-16 40 0-12-6-28-6-40 0z',
    3: 'M27 46c0-28 46-28 46 0-6-11-14-14-23-14s-17 3-23 14z',
    4: 'M28 42c0-24 44-24 44 0-10-14-34-14-44 0z',
  }[estilo];
  const oculos = n % 4 === 1 ? '<g fill="none" stroke="#1E1B52" stroke-width="2"><circle cx="40" cy="52" r="7.5"/><circle cx="60" cy="52" r="7.5"/><path d="M47.500 52h5"/></g>' : '';
  const barba = estilo === 4 || n % 7 === 4 ? `<path d="M29 56c1 30 41 30 42 0-6 8-12 5-21 5s-15 3-21-5z" fill="${c}"/>` : '';
  return `${tras}<path d="M14 104c0-24 16-28 36-28s36 4 36 28z" fill="${r}"/><path d="M42 66h16v14a8 8 0 0 1-16 0z" fill="${p}"/><circle cx="28" cy="53" r="5" fill="${p}"/><circle cx="72" cy="53" r="5" fill="${p}"/><ellipse cx="50" cy="51" rx="22" ry="25" fill="${p}"/>${barba}<path d="${franja}" fill="${c}"/><circle cx="40" cy="52" r="2.600" fill="#1E1B52"/><circle cx="60" cy="52" r="2.600" fill="#1E1B52"/>${oculos}<path d="M42 63q8 8 16 0" fill="${barba ? '#fff' : 'none'}" stroke="${barba ? 'none' : '#1E1B52'}" stroke-width="2.400" stroke-linecap="round"/>`;
}

const iniciais = (nome) => nome.trim().split(/\s+/).map((p) => p[0]).slice(0, 2).join('').toUpperCase();

// Foto, desenho de exemplo ou iniciais, nesta ordem (R08)
export function retrato(pessoa, titulo = '') {
  if (pessoa.foto) return `<img src="${esc(pessoa.foto)}" alt="${esc(titulo)}">`;
  if (Number.isInteger(pessoa.desenho)) return quadro(rosto(pessoa.desenho), FUNDO[pessoa.desenho % 6], titulo);
  return quadro(`<text x="50" y="65" text-anchor="middle" font-size="44" fill="#fff">${esc(iniciais(pessoa.nome))}</text>`, '#2350CC', titulo);
}

// Distribui n rostos em fileiras, com a forma pedida
function fileiras(n, forma) {
  if (n <= 0) return [];
  const linhas = Math.max(1, Math.round(Math.sqrt(n / 1.5)));
  const peso = Array.from({ length: linhas }, (_, i) => (forma === 'copa' ? 0.72 + 0.55 * Math.sin((Math.PI * (i + 0.7)) / (linhas + 0.4)) : 1));
  const total = peso.reduce((a, b) => a + b, 0);
  const q = peso.map((p) => Math.max(1, Math.floor((n * p) / total)));
  for (let i = 0, falta = n - q.reduce((a, b) => a + b, 0); falta !== 0; i++) {
    const k = (Math.floor(linhas / 2) + i) % linhas;
    if (falta > 0) { q[k]++; falta--; } else if (q[k] > 1) { q[k]--; falta++; }
  }
  return q;
}

const ALTURA = 72; // a cena mede 100 por 72

function posicoes(n, area, forma) {
  const q = fileiras(n, forma), maior = Math.max(1, ...q);
  const lado = Math.min((area.l / maior) * 0.88, (area.a / q.length) * 0.86, 19) * (forma === 'janela' ? 0.84 : 1);
  const passo = Math.min(area.l / maior, lado * (forma === 'janela' ? 1.6 : 1.35)), altura = area.a / q.length;
  return q.flatMap((c, i) => Array.from({ length: c }, (_, k) => ({
    x: 50 + (k - (c - 1) / 2) * passo,
    y: area.y + altura * (i + 0.5) + (forma === 'janela' ? 0 : (k % 2 ? 1 : -1) * lado * 0.09),
    lado,
  })));
}

const CENA = {
  familia: {
    area: { y: 6, a: 58, l: 80 }, forma: 'copa',
    fundo: () => `<path d="M42 60h16c0 6 2 9 6 12H36c4-3 6-6 6-12z" fill="#6B3A1E"/><g fill="var(--folha2)"><circle cx="18" cy="42" r="17"/><circle cx="82" cy="42" r="17"/><circle cx="50" cy="51" r="16"/><circle cx="30" cy="18" r="17"/><circle cx="70" cy="18" r="17"/></g><g fill="var(--folha)"><circle cx="17" cy="36" r="16"/><circle cx="83" cy="36" r="16"/><circle cx="35" cy="17" r="16.500"/><circle cx="65" cy="17" r="16.500"/><ellipse cx="50" cy="33" rx="40" ry="28"/><circle cx="31" cy="48" r="15"/><circle cx="69" cy="48" r="15"/></g>`,
  },
  trabalho: {
    area: { y: 14, a: 48, l: 66 }, forma: 'janela',
    fundo: (pos) => `<path d="M10 9h80v63H10z" fill="var(--parede)"/><path d="M6 5h88v7H6z" fill="var(--parede2)"/><path d="M43 63h14v9H43z" fill="var(--parede2)"/><path d="M50 63v9" stroke="var(--parede)" stroke-width=".6"/>${pos.map((p) => `<rect x="${p.x - p.lado * 0.58}" y="${p.y - p.lado * 0.58}" width="${p.lado * 1.16}" height="${p.lado * 1.16}" rx="1.200" fill="var(--janela)"/>`).join('')}`,
  },
  amigos: {
    area: { y: 3, a: 50, l: 90 }, forma: 'balao',
    fundo: (pos) => `<g fill="none" stroke="currentColor" stroke-width=".35" opacity=".7">${pos.map((p) => `<path d="M${p.x} ${p.y + p.lado * 0.6}Q${p.x} 60 50 66"/>`).join('')}</g>${pos.map((p, i) => `<g fill="${ROUPA[i % 5]}"><ellipse cx="${p.x}" cy="${p.y}" rx="${p.lado * 0.6}" ry="${p.lado * 0.64}"/><path d="M${p.x - 1.300} ${p.y + p.lado * 0.76}l1.300-2.600 1.300 2.600z"/></g>`).join('')}<path d="M41 64h18v8H41z" fill="#D92B62"/><path d="M39 62h22v4H39z" fill="#A81C4A"/><path d="M48.500 62h3v10h-3z" fill="#FFC93C"/>`,
  },
};

// Capa conforme o tipo do grupo (R02, R13). "outro" usa os balões.
export function capa(tipo, pessoas, maximo = 40) {
  const cena = CENA[tipo] || CENA.amigos;
  const vistos = pessoas.slice(0, maximo);
  const pos = posicoes(vistos.length, cena.area, cena.forma);
  return `<svg class="cena" viewBox="0 0 100 ${ALTURA}" aria-hidden="true">${cena.fundo(pos)}</svg>${vistos.map((p, i) => `<button class="fruto" data-pessoa="${esc(p.id)}" style="left:${pos[i].x}%;top:${(pos[i].y / ALTURA) * 100}%;width:${pos[i].lado}%" aria-label="${esc(p.nome)}" title="${esc(p.nome)}">${retrato(p)}</button>`).join('')}`;
}

export { esc };

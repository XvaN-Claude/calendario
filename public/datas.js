// Contas de datas. Sem tela e sem dados, para poder testar cada regra.

export const MESES = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
export const SEMANA = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];

export const semHora = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate());
export const ultimoDia = (ano, mes) => new Date(ano, mes, 0).getDate();

// 29 de fevereiro é comemorado no dia 28 quando o ano não é bissexto
export const noAno = ({ dia, mes }, ano) => new Date(ano, mes - 1, Math.min(dia, ultimoDia(ano, mes)));

// Data no formato 2027-01-31, sem depender do fuso
export const iso = (d) => `${d.getFullYear()}-${String(d.getMonth() + 1).padStart(2, '0')}-${String(d.getDate()).padStart(2, '0')}`;

// A festa vale de um ano em diante e, se tiver fim, só até ele (R48)
const desde = (festa) => festa.desde ?? festa.ano ?? 0;
export const vale = (festa, ano) => ano >= desde(festa) && (!festa.fim || iso(noAno(festa, ano)) <= festa.fim);

// Próxima data da festa, ou null se ela já terminou
export function proxima(festa, hoje) {
  const h = semHora(hoje), a = h.getFullYear();
  for (let ano = Math.max(a, desde(festa)); ano <= Math.max(a, desde(festa)) + 1; ano++) {
    if (noAno(festa, ano) >= h && vale(festa, ano)) return noAno(festa, ano);
  }
  return null;
}

// Última data que já passou, ou null
export function anterior(festa, hoje) {
  const h = semHora(hoje);
  for (const ano of [h.getFullYear(), h.getFullYear() - 1]) {
    if (noAno(festa, ano) < h && vale(festa, ano)) return noAno(festa, ano);
  }
  return null;
}

const dias = (data, hoje) => Math.round((data - semHora(hoje)) / 864e5);
export const diasAte = (festa, hoje) => { const d = proxima(festa, hoje); return d ? dias(d, hoje) : Infinity; };

export const emDias = (n) => (n === 0 ? 'é hoje!' : n === 1 ? 'é amanhã' : n === -1 ? 'foi ontem' : n < 0 ? `foi há ${-n} dias` : `em ${n} dias`);

export function porExtenso(festa, hoje) {
  const d = proxima(festa, hoje);
  return `${d ? `${SEMANA[d.getDay()]}, ` : ''}${festa.dia} de ${MESES[festa.mes - 1].toLowerCase()}`;
}

export const proximas = (festas, hoje, quantas = 6) =>
  festas.filter((f) => proxima(f, hoje)).sort((a, b) => diasAte(a, hoje) - diasAte(b, hoje)).slice(0, quantas);

// Com o ano, conta os anos; sem ele, não diz nada (R11)
export function anos(festa, data) {
  const n = festa.ano && data ? data.getFullYear() - festa.ano : 0;
  if (n < 1) return '';
  const t = `${n} ${n === 1 ? 'ano' : 'anos'}`;
  return festa.tipo === 'aniversario' ? `faz ${t}` : festa.tipo === 'casamento' ? `${t} de casados` : t;
}

// Favoritos que pedem atenção: de uma semana antes até a pessoa concluir (R49)
export function lembretes(festas, favoritos, hoje) {
  return festas.flatMap((festa) => {
    const fav = favoritos[festa.id];
    if (!fav) return [];
    const aberta = (d) => d && iso(d) >= fav.desde && !(fav.concluido >= iso(d));
    const vem = proxima(festa, hoje), foi = anterior(festa, hoje);
    const data = aberta(vem) && dias(vem, hoje) <= 7 ? vem : aberta(foi) ? foi : null;
    return data ? [{ festa, data, falta: dias(data, hoje) }] : [];
  }).sort((a, b) => a.data - b.data);
}

// Datas que mudam todo ano: enésimo domingo do mês
const domingo = (ano, mes, n) => ({ dia: 1 + ((7 - new Date(ano, mes - 1, 1).getDay()) % 7) + 7 * (n - 1), mes });
export const COMEMORATIVAS = {
  maes: { nome: 'Dia das Mães', curto: 'Mães', em: (ano) => domingo(ano, 5, 2) },
  pais: { nome: 'Dia dos Pais', curto: 'Pais', em: (ano) => domingo(ano, 8, 2) },
};

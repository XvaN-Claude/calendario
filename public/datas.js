// Contas de datas. Sem tela e sem dados, para poder testar cada regra.

export const MESES = ['Janeiro', 'Fevereiro', 'Março', 'Abril', 'Maio', 'Junho', 'Julho', 'Agosto', 'Setembro', 'Outubro', 'Novembro', 'Dezembro'];
export const SEMANA = ['domingo', 'segunda', 'terça', 'quarta', 'quinta', 'sexta', 'sábado'];

export const semHora = (d) => new Date(d.getFullYear(), d.getMonth(), d.getDate());
export const ultimoDia = (ano, mes) => new Date(ano, mes, 0).getDate();

// 29 de fevereiro é comemorado no dia 28 quando o ano não é bissexto
export const noAno = ({ dia, mes }, ano) => new Date(ano, mes - 1, Math.min(dia, ultimoDia(ano, mes)));

export function proxima(festa, hoje) {
  const h = semHora(hoje);
  const d = noAno(festa, h.getFullYear());
  return d < h ? noAno(festa, h.getFullYear() + 1) : d;
}

export const diasAte = (festa, hoje) => Math.round((proxima(festa, hoje) - semHora(hoje)) / 864e5);

export const emDias = (n) => (n === 0 ? 'é hoje!' : n === 1 ? 'é amanhã' : `em ${n} dias`);

export function porExtenso(festa, hoje) {
  const d = proxima(festa, hoje);
  return `${SEMANA[d.getDay()]}, ${d.getDate()} de ${MESES[d.getMonth()].toLowerCase()}`;
}

export const proximas = (festas, hoje, quantas = 6) =>
  [...festas].sort((a, b) => diasAte(a, hoje) - diasAte(b, hoje)).slice(0, quantas);

// Datas que mudam todo ano: enésimo domingo do mês
const domingo = (ano, mes, n) => ({ dia: 1 + ((7 - new Date(ano, mes - 1, 1).getDay()) % 7) + 7 * (n - 1), mes });
export const COMEMORATIVAS = {
  maes: { nome: 'Dia das Mães', curto: 'Mães', em: (ano) => domingo(ano, 5, 2) },
  pais: { nome: 'Dia dos Pais', curto: 'Pais', em: (ano) => domingo(ano, 8, 2) },
};

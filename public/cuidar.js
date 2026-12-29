// Tela do dono: copiar o link, confirmar o que apaga e ajustar a foto antes de enviar.
const $ = (s, em = document) => em.querySelector(s);

for (const b of document.querySelectorAll('[data-copiar]')) b.addEventListener('click', async () => {
  const campo = $('input', b.parentElement);
  try { await navigator.clipboard.writeText(campo.value); } catch { campo.select(); document.execCommand('copy'); }
  b.textContent = 'Copiado';
  setTimeout(() => { b.textContent = 'Copiar'; }, 2000);
});
if (navigator.share) for (const b of document.querySelectorAll('[data-compartilhar]')) {
  b.hidden = false;
  b.addEventListener('click', () => navigator.share({ title: $('h1').textContent, url: $('input', b.parentElement).value }).catch(() => {}));
}
// Depois de uma ação, volta com a mesma pessoa aberta
const alvo = document.getElementById(location.hash.slice(1));
if (alvo?.matches('details')) { alvo.open = true; alvo.scrollIntoView({ block: 'center' }); }

document.addEventListener('submit', (e) => {
  const pergunta = e.target.dataset.confirma;
  if (pergunta && !confirm(pergunta)) e.preventDefault();
});

// O nome da festa só é pedido quando o tipo é "outra"
for (const tipo of document.querySelectorAll('[data-tipo]')) {
  const titulo = $('[data-titulo]', tipo.form);
  const mostrar = () => { titulo.hidden = tipo.value !== 'outra'; $('input', titulo).required = !titulo.hidden; };
  tipo.addEventListener('change', mostrar);
  mostrar();
}

// Recorte: a foto sai do aparelho já quadrada e pequena
const janela = $('#recorte'), tela = $('canvas', janela), zoom = $('[type=range]', janela), LADO = 640;
let campo, foto, x, y, usou, dedo;

function desenhar(destino = tela) {
  const base = Math.max(1 / foto.width, 1 / foto.height), l = foto.width * base * zoom.value, a = foto.height * base * zoom.value;
  x = Math.min(0, Math.max(1 - l, x)); y = Math.min(0, Math.max(1 - a, y));
  const c = destino.getContext('2d'), n = destino.width;
  c.fillStyle = '#fff'; c.fillRect(0, 0, n, n);
  c.drawImage(foto, x * n, y * n, l * n, a * n);
}

document.addEventListener('change', async (e) => {
  if (!e.target.matches('[data-foto]') || !e.target.files[0]) return;
  campo = e.target; usou = false;
  try { foto = await createImageBitmap(campo.files[0], { imageOrientation: 'from-image' }); } catch { return; } // formato que o aparelho não lê: o servidor responde
  zoom.value = 1;
  const base = Math.max(1 / foto.width, 1 / foto.height);
  x = (1 - foto.width * base) / 2; y = (1 - foto.height * base) / 3;
  desenhar();
  janela.showModal();
});
zoom.addEventListener('input', () => {
  const antes = Number(zoom.dataset.antes || 1), k = zoom.value / antes;
  x = 0.5 - (0.5 - x) * k; y = 0.5 - (0.5 - y) * k;
  zoom.dataset.antes = zoom.value;
  desenhar();
});
tela.addEventListener('pointerdown', (e) => { dedo = [e.clientX, e.clientY]; tela.setPointerCapture(e.pointerId); });
tela.addEventListener('pointermove', (e) => {
  if (!dedo) return;
  x += (e.clientX - dedo[0]) / tela.clientWidth; y += (e.clientY - dedo[1]) / tela.clientHeight;
  dedo = [e.clientX, e.clientY];
  desenhar();
});
for (const fim of ['pointerup', 'pointercancel']) tela.addEventListener(fim, () => { dedo = null; });

$('[data-usar]', janela).addEventListener('click', () => {
  const final = Object.assign(document.createElement('canvas'), { width: LADO, height: LADO });
  desenhar(final);
  final.toBlob((b) => {
    const troca = new DataTransfer();
    troca.items.add(new File([b], 'foto.jpg', { type: 'image/jpeg' }));
    campo.files = troca.files;
    const previa = $('.previa', campo.closest('label'));
    previa.innerHTML = '<img alt="Foto escolhida">';
    $('img', previa).src = URL.createObjectURL(b);
    previa.hidden = false;
    usou = true;
    janela.close();
  }, 'image/jpeg', 0.88);
});
$('[data-cancelar]', janela).addEventListener('click', () => janela.close());
janela.addEventListener('close', () => { zoom.dataset.antes = 1; if (!usou) { campo.value = ''; $('.previa', campo.closest('label')).hidden = true; } });

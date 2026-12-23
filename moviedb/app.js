const $ = (s) => document.querySelector(s);
const csrf = $('meta[name="csrf"]').content;
const MESES = ['ene', 'feb', 'mar', 'abr', 'may', 'jun', 'jul', 'ago', 'sep', 'oct', 'nov', 'dic'];
const LUGARES = { cine: 'Cine', home: 'Home Cinema' };
let actual = null; // película abierta en el diálogo

async function api(accion, params = {}, body = null) {
  const url = 'api.php?' + new URLSearchParams({ accion, ...params });
  const res = await fetch(url, body && {
    method: 'POST',
    headers: { 'Content-Type': 'application/json', 'X-CSRF-Token': csrf },
    body: JSON.stringify(body),
  });
  const data = await res.json();
  if (!res.ok) throw new Error(data.error || 'Error inesperado');
  return data;
}

function hoy() {
  const d = new Date();
  d.setMinutes(d.getMinutes() - d.getTimezoneOffset());
  return d.toISOString().slice(0, 10);
}

function el(tag, texto, clase) {
  const n = document.createElement(tag);
  if (texto) n.textContent = texto;
  if (clase) n.className = clase;
  return n;
}

function tarjeta(p, detalle) {
  const b = el('button', '', 'tarjeta');
  b.type = 'button';
  if (p.poster_path) {
    const img = el('img');
    img.src = 'https://image.tmdb.org/t/p/w185' + p.poster_path;
    img.alt = '';
    img.loading = 'lazy';
    b.append(img);
  } else {
    b.append(el('span', 'Sin póster', 'sin-poster'));
  }
  b.append(el('strong', p.titulo), el('smallest', detalle));
  b.onclick = () => abrir(p);
  return b;
}

function abrir(p) {
  actual = p;
  const f = $('#ficha');
  $('#ficha-titulo').textContent = p.titulo;
  $('#ficha-error').textContent = '';
  f.fecha_vista.max = hoy();
  f.fecha_vista.value = p.fecha_vista || hoy();
  f.lugar.value = p.lugar || 'cine';
  f.nota.value = p.nota ?? '';
  f.comentario.value = p.comentario || '';
  $('#eliminar').hidden = !p.id;
  $('#dialogo').showModal();
}

async function cargar(anio) {
  const data = await api('listar', anio ? { anio } : {});
  const sel = $('#anio');
  const elegido = Number(anio || data.anios[0]);
  sel.replaceChildren(...data.anios.map((a) => new Option(a, a, false, a === elegido)));
  const filtro = $('#filtro').value;
  const deGenero = (p) => (p.generos ? p.generos.split(', ') : []);
  const selGenero = $('#genero');
  const disponibles = [...new Set(data.peliculas.flatMap(deGenero))].sort((a, b) => a.localeCompare(b, 'es'));
  const genero = disponibles.includes(selGenero.value) ? selGenero.value : '';
  selGenero.replaceChildren(new Option('Todos los géneros', ''), ...disponibles.map((g) => new Option(g, g)));
  selGenero.value = genero;
  const minima = Number($('#minima').value);
  const lista = data.peliculas.filter((p) =>
    (!filtro || p.lugar === filtro) && (!genero || deGenero(p).includes(genero)) && (!minima || Number(p.nota) >= minima));
  $('#resumen').textContent = `${lista.length} ${lista.length === 1 ? 'película' : 'películas'} en ${elegido}`;
  if (!filtro && lista.length) {
    const cine = lista.filter((p) => p.lugar === 'cine').length;
    $('#resumen').textContent += ` (Cine: ${cine} · Home Cinema: ${lista.length - cine})`;
  }
  const porMes = Array(12).fill(0);
  lista.forEach((p) => porMes[Number(p.fecha_vista.slice(5, 7)) - 1]++);
  $('#meses').textContent = porMes.map((n, i) => n && `${MESES[i]}: ${n}`).filter(Boolean).join(' · ');
  $('#vistas').replaceChildren(...lista.map((p) => {
    /* const fecha = p.fecha_vista.split('-').reverse().join('-'); */
	const fecha = p.fecha_vista;
    const card = tarjeta(p, `${fecha} · ${LUGARES[p.lugar]}` + (p.nota ? ` · ★ ${p.nota}` : ''));
    if (p.generos) card.append(el('x-small', p.generos));
    return card;
  }));
}

const mostrarError = (e) => { $('#aviso').textContent = e.message; };

$('#buscador').onsubmit = async (e) => {
  e.preventDefault();
  $('#aviso').textContent = '';
  try {
    const res = await api('buscar', { q: $('#q').value });
    $('#resultados').replaceChildren(...res.map((p) => tarjeta(p, p.anio || '')));
    if (!res.length) $('#aviso').textContent = 'Sin resultados.';
  } catch (err) { mostrarError(err); }
};

$('#ficha').onsubmit = async (e) => {
  e.preventDefault();
  const datos = { ...actual, ...Object.fromEntries(new FormData(e.target)) };
  try {
    await api(actual.id ? 'editar' : 'agregar', {}, datos);
    $('#dialogo').close();
    $('#resultados').replaceChildren();
    $('#q').value = '';
    await cargar(datos.fecha_vista.slice(0, 4));
  } catch (err) { $('#ficha-error').textContent = err.message; }
};

$('#eliminar').onclick = async () => {
  if (!confirm(`¿Eliminar "${actual.titulo}"?`)) return;
  try {
    await api('eliminar', {}, { id: actual.id });
    $('#dialogo').close();
    await cargar($('#anio').value);
  } catch (err) { $('#ficha-error').textContent = err.message; }
};

$('#cancelar').onclick = () => $('#dialogo').close();
$('#filtro').onchange = $('#genero').onchange = $('#minima').onchange = () => cargar($('#anio').value).catch(mostrarError);
$('#anio').onchange = (e) => cargar(e.target.value).catch(mostrarError);
cargar().catch(mostrarError);

@verbatim
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Pedidos · SaaS Multitenant</title>
<style>
  :root { --azul: #1e3a8a; --azul2: #2563eb; --gris: #6b7280; --borde: #e5e7eb; --fondo: #f3f4f6; }
  * { box-sizing: border-box; }
  body { margin: 0; font-family: "Segoe UI", system-ui, sans-serif; background: var(--fondo); color: #111827; }
  header { background: var(--azul); color: #fff; padding: 14px 28px; display: flex; align-items: center; gap: 16px; }
  header h1 { font-size: 18px; margin: 0; flex: 1; }
  header .empresa { font-size: 14px; opacity: .9; }
  main { max-width: 1180px; margin: 24px auto; padding: 0 20px; display: grid; grid-template-columns: 360px 1fr; gap: 20px; align-items: start; }
  .card { background: #fff; border: 1px solid var(--borde); border-radius: 10px; padding: 20px; }
  .card h2 { font-size: 16px; margin: 0 0 14px; color: var(--azul); }
  label { display: block; font-size: 13px; color: var(--gris); margin: 12px 0 4px; }
  input { width: 100%; padding: 9px 10px; border: 1px solid #d1d5db; border-radius: 6px; font-size: 14px; }
  input:focus { outline: 2px solid var(--azul2); outline-offset: -1px; }
  button { font: inherit; font-size: 13px; padding: 8px 14px; border-radius: 6px; border: 1px solid transparent; cursor: pointer; }
  button:focus-visible { outline: 2px solid var(--azul2); outline-offset: 2px; }
  .primario { background: var(--azul2); color: #fff; width: 100%; margin-top: 16px; padding: 10px; font-size: 14px; }
  .primario:hover { background: var(--azul); }
  .secundario { background: #fff; border-color: #d1d5db; color: #111827; }
  .secundario:hover { background: #f9fafb; }
  .peligro { background: #fff; border-color: #fca5a5; color: #b91c1c; }
  header button { background: transparent; border-color: rgba(255,255,255,.5); color: #fff; }
  #login { max-width: 400px; margin: 70px auto; }
  .demo { font-size: 13px; color: var(--gris); margin-top: 16px; line-height: 1.7; }
  .demo a { color: var(--azul2); cursor: pointer; text-decoration: underline; }
  .producto { display: grid; grid-template-columns: 1fr 70px; gap: 10px; align-items: center; padding: 9px 0; border-bottom: 1px solid var(--borde); }
  .producto small { color: var(--gris); display: block; }
  .producto input { text-align: center; padding: 6px; }
  .resumen { display: flex; justify-content: space-between; margin-top: 14px; font-weight: 600; }
  table { width: 100%; border-collapse: collapse; font-size: 14px; }
  th { text-align: left; font-size: 12px; text-transform: uppercase; color: var(--gris); padding: 8px; border-bottom: 2px solid var(--borde); }
  td { padding: 10px 8px; border-bottom: 1px solid var(--borde); vertical-align: top; }
  td.num, th.num { text-align: right; }
  .items { color: var(--gris); font-size: 13px; }
  .acciones { display: flex; flex-wrap: wrap; gap: 6px; }
  .estado { display: inline-block; padding: 3px 10px; border-radius: 999px; font-size: 12px; font-weight: 600; text-transform: capitalize; }
  .pendiente { background: #fef3c7; color: #92400e; } .pagado { background: #dbeafe; color: #1e40af; }
  .procesando { background: #ede9fe; color: #5b21b6; } .enviado { background: #dcfce7; color: #166534; }
  .cancelado { background: #fee2e2; color: #991b1b; }
  .vacio { color: var(--gris); text-align: center; padding: 30px; }
  #aviso { position: fixed; bottom: 22px; right: 22px; max-width: 380px; padding: 12px 16px; border-radius: 8px; color: #fff; font-size: 14px; display: none; box-shadow: 0 6px 20px rgba(0,0,0,.15); }
  #aviso.ok { background: #15803d; display: block; } #aviso.error { background: #b91c1c; display: block; }
  .oculto { display: none !important; }
  @media (max-width: 860px) { main { grid-template-columns: 1fr; } }
</style>
</head>
<body>
<header>
  <h1>Sistema de Pedidos · SaaS Multitenant</h1>
  <span class="empresa" id="empresa"></span>
  <button id="salir" class="oculto">Cerrar sesión</button>
</header>

<section id="login" class="card oculto">
  <h2>Iniciar sesión</h2>
  <form id="formLogin">
    <label for="email">Correo</label>
    <input id="email" type="email" required autocomplete="username">
    <label for="password">Contraseña</label>
    <input id="password" type="password" required autocomplete="current-password">
    <button class="primario" type="submit">Entrar</button>
  </form>
  <div class="demo">
    Cuentas de prueba (contraseña <code>password</code>):<br>
    <a data-email="ana@andina.test">ana@andina.test</a> · Tienda Andina<br>
    <a data-email="luis@pacifico.test">luis@pacifico.test</a> · Comercial Pacífico
  </div>
</section>

<main id="panel" class="oculto">
  <section class="card">
    <h2>Nuevo pedido</h2>
    <form id="formPedido">
      <div id="catalogo"></div>
      <div class="resumen"><span>Total estimado</span><span id="estimado">$0.00</span></div>
      <button class="primario" type="submit">Crear pedido</button>
    </form>
  </section>
  <section class="card">
    <h2>Pedidos de mi empresa</h2>
    <table>
      <thead><tr><th>#</th><th>Detalle</th><th class="num">Total</th><th>Estado</th><th>Acciones</th></tr></thead>
      <tbody id="pedidos"></tbody>
    </table>
  </section>
</main>

<div id="aviso" role="status" aria-live="polite"></div>

<script>
const $ = (id) => document.getElementById(id);
const dinero = (n) => '$' + Number(n).toFixed(2);
const esc = (s) => String(s).replace(/[&<>"']/g, (c) => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;' }[c]));

// Mismas transiciones que el enum EstadoPedido del backend (el backend es quien las valida).
const SIGUIENTE = { pendiente: ['pagado', 'cancelado'], pagado: ['procesando', 'cancelado'], procesando: ['enviado', 'cancelado'] };
const ACCION = { pagado: 'Pagar', procesando: 'Procesar', enviado: 'Enviar', cancelado: 'Cancelar' };
const CON_FACTURA = ['pagado', 'procesando', 'enviado'];

let productos = [];

function avisar(texto, tipo = 'ok') {
  const a = $('aviso');
  a.textContent = texto;
  a.className = tipo;
  clearTimeout(avisar.t);
  avisar.t = setTimeout(() => (a.className = ''), 4500);
}

// Toda llamada viaja con el token en el header Authorization (API sin estado).
async function api(ruta, opciones = {}) {
  const r = await fetch('/api' + ruta, {
    ...opciones,
    headers: { Accept: 'application/json', 'Content-Type': 'application/json',
               Authorization: 'Bearer ' + sessionStorage.getItem('token'), ...(opciones.headers || {}) },
  });
  if (r.status === 401 && ruta !== '/login') { salir(); throw new Error('Tu sesión expiró. Vuelve a iniciar sesión.'); }
  if (!r.ok) {
    const e = await r.json().catch(() => ({}));
    throw new Error(e.errors ? Object.values(e.errors).flat().join(' ') : (e.message || 'Error ' + r.status));
  }
  return r;
}

function mostrar(logueado) {
  $('login').classList.toggle('oculto', logueado);
  $('panel').classList.toggle('oculto', !logueado);
  $('salir').classList.toggle('oculto', !logueado);
  $('empresa').textContent = logueado ? sessionStorage.getItem('usuario') + ' · ' + sessionStorage.getItem('empresa') : '';
}

function salir() {
  sessionStorage.clear();
  $('aviso').className = '';
  mostrar(false);
}

async function cargar() {
  productos = await (await api('/productos')).json();
  $('catalogo').innerHTML = productos.map((p) => `
    <div class="producto">
      <label for="p${p.id}" style="margin:0;color:inherit">${esc(p.nombre)}
        <small>${dinero(p.precio)} · stock ${p.stock}</small></label>
      <input id="p${p.id}" type="number" min="0" value="0" data-id="${p.id}" aria-label="Cantidad de ${esc(p.nombre)}">
    </div>`).join('');
  estimar();

  const pedidos = (await (await api('/pedidos')).json()).data;
  $('pedidos').innerHTML = pedidos.length ? pedidos.map((p) => `
    <tr>
      <td>${p.id}</td>
      <td class="items">${p.items.map((i) => esc(i.cantidad + ' × ' + i.producto.nombre)).join('<br>')}</td>
      <td class="num">${dinero(p.total)}</td>
      <td><span class="estado ${p.estado}">${p.estado}</span></td>
      <td><div class="acciones">
        ${(SIGUIENTE[p.estado] || []).map((e) =>
          `<button class="${e === 'cancelado' ? 'peligro' : 'secundario'}" data-pedido="${p.id}" data-estado="${e}">${ACCION[e]}</button>`).join('')}
        ${CON_FACTURA.includes(p.estado) ? `<button class="secundario" data-factura="${p.id}">Factura PDF</button>` : ''}
      </div></td>
    </tr>`).join('') : '<tr><td colspan="5" class="vacio">Aún no hay pedidos.</td></tr>';
}

function estimar() {
  const total = productos.reduce((s, p) => s + p.precio * (Number($('p' + p.id)?.value) || 0), 0);
  $('estimado').textContent = dinero(total);
}

$('formLogin').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  try {
    const d = await (await api('/login', { method: 'POST', body: JSON.stringify({ email: $('email').value, password: $('password').value }) })).json();
    sessionStorage.setItem('token', d.token);
    sessionStorage.setItem('usuario', d.usuario);
    sessionStorage.setItem('empresa', d.empresa);
    mostrar(true);
    await cargar();
  } catch (e) { avisar(e.message, 'error'); }
});

document.querySelectorAll('[data-email]').forEach((a) => a.addEventListener('click', () => {
  $('email').value = a.dataset.email;
  $('password').value = 'password';
}));

$('catalogo').addEventListener('input', estimar);

$('formPedido').addEventListener('submit', async (ev) => {
  ev.preventDefault();
  const items = productos.map((p) => ({ producto_id: p.id, cantidad: Number($('p' + p.id).value) || 0 })).filter((i) => i.cantidad > 0);
  try {
    const p = await (await api('/pedidos', { method: 'POST', body: JSON.stringify({ items }) })).json();
    avisar(`Pedido #${p.id} creado por ${dinero(p.total)}.`);
    await cargar();
  } catch (e) { avisar(e.message, 'error'); }
});

$('pedidos').addEventListener('click', async (ev) => {
  const b = ev.target.closest('button');
  if (!b) return;
  try {
    if (b.dataset.factura) {
      const blob = await (await api(`/pedidos/${b.dataset.factura}/factura`)).blob();
      window.open(URL.createObjectURL(blob), '_blank');
      return;
    }
    const p = await (await api(`/pedidos/${b.dataset.pedido}/estado`, { method: 'PUT', body: JSON.stringify({ estado: b.dataset.estado }) })).json();
    avisar(`Pedido #${p.id} ahora está ${p.estado}.` + (p.estado === 'pagado' ? ' La factura se genera en segundo plano.' : ''));
    await cargar();
  } catch (e) { avisar(e.message, 'error'); }
});

$('salir').addEventListener('click', salir);

mostrar(!!sessionStorage.getItem('token'));
if (sessionStorage.getItem('token')) cargar().catch((e) => avisar(e.message, 'error'));
</script>
</body>
</html>
@endverbatim

const API_BASE = '../backend/public';

const telaLogin = document.getElementById('tela-login');
const appShell = document.getElementById('app-shell');
const toastEl = document.getElementById('toast');
const notifPopover = document.getElementById('notif-popover');
const notifBadge = document.getElementById('notif-badge');
const listaNotificacoes = document.getElementById('lista-notificacoes');

let notifTimer = null;

function toast(msg, erro = false) {
  toastEl.textContent = msg;
  toastEl.style.background = erro ? '#7f1d1d' : '#14532d';
  toastEl.style.borderColor = erro ? '#ef4444' : '#22c55e';
  toastEl.classList.remove('hidden');
  setTimeout(() => toastEl.classList.add('hidden'), 3200);
}

function escapeHtml(valor) {
  return String(valor ?? '').replace(/[&<>"']/g, (c) => ({
    '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;', "'": '&#39;'
  }[c]));
}

async function apiJson(endpoint, options = {}) {
  const res = await fetch(`${API_BASE}/${endpoint}`, {
    credentials: 'include',
    ...options
  });
  const data = await res.json().catch(() => ({}));
  if (!res.ok) throw new Error(data.erro || `Erro HTTP ${res.status}`);
  return data;
}

// Notificações (sininho)
async function carregarNotificacoes() {
  try {
    const res = await apiJson('notificacoes_listar.php?limite=15');
    const dados = res.dados || { nao_lidas: 0, itens: [] };
    const naoLidas = Number(dados.nao_lidas || 0);

    notifBadge.textContent = String(naoLidas);
    notifBadge.classList.toggle('hidden', naoLidas <= 0);

    const itens = dados.itens || [];
    listaNotificacoes.innerHTML = itens.map((n) => `
      <li class="notif-item ${Number(n.lida) === 0 ? 'nao-lida' : ''}" data-notif-id="${n.id}">
        <strong>${escapeHtml(n.titulo)}</strong>
        <span>${escapeHtml(n.mensagem)}</span>
        <small>${escapeHtml(n.criado_em)} · ${Number(n.lida) === 0 ? 'Não lida' : 'Lida'}</small>
      </li>
    `).join('') || '<li class="notif-item"><small>Sem notificações.</small></li>';
  } catch (_) {
    // Silencia erro de polling temporário
  }
}

document.getElementById('btn-notificacoes').addEventListener('click', async () => {
  notifPopover.classList.toggle('hidden');
  if (!notifPopover.classList.contains('hidden')) {
    await carregarNotificacoes();
  }
});

listaNotificacoes.addEventListener('click', async (e) => {
  const item = e.target.closest('[data-notif-id]');
  if (!item) return;
  const id = Number(item.dataset.notifId);
  try {
    await apiJson('notificacoes_marcar_lida.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ notificacao_id: id })
    });
    await carregarNotificacoes();
  } catch (err) {
    toast(err.message, true);
  }
});

document.getElementById('btn-marcar-todas').addEventListener('click', async () => {
  try {
    await apiJson('notificacoes_marcar_lida.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({})
    });
    await carregarNotificacoes();
  } catch (err) {
    toast(err.message, true);
  }
});

document.addEventListener('click', (e) => {
  if (!e.target.closest('.notif-wrap')) {
    notifPopover.classList.add('hidden');
  }
});

// Login
document.getElementById('form-login').addEventListener('submit', async (e) => {
  e.preventDefault();
  const erroEl = document.getElementById('login-erro');
  erroEl.textContent = '';
  const form = new FormData(e.target);

  try {
    const data = await apiJson('login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        login: form.get('login'),
        senha: form.get('senha')
      })
    });
    document.getElementById('usuario-nome').textContent = data.sessao.nome_usuario;
    document.getElementById('usuario-perfil').textContent = data.sessao.perfil;
    telaLogin.classList.add('hidden');
    appShell.classList.remove('hidden');
    await carregarAtivas();
    await carregarNotificacoes();

    if (notifTimer) clearInterval(notifTimer);
    notifTimer = setInterval(carregarNotificacoes, 30000);
  } catch (err) {
    erroEl.textContent = err.message;
  }
});

// Logout
document.getElementById('btn-sair').addEventListener('click', async () => {
  if (notifTimer) clearInterval(notifTimer);
  notifPopover.classList.add('hidden');
  await apiJson('logout.php', { method: 'POST' }).catch(() => {});
  appShell.classList.add('hidden');
  telaLogin.classList.remove('hidden');
});

// Abas
document.querySelectorAll('.tab').forEach((btn) => {
  btn.addEventListener('click', () => {
    document.querySelectorAll('.tab').forEach((b) => b.classList.remove('active'));
    document.querySelectorAll('.panel').forEach((p) => p.classList.add('hidden'));
    btn.classList.add('active');
    document.getElementById(`tab-${btn.dataset.tab}`).classList.remove('hidden');
  });
});

// Movimentações ativas
async function carregarAtivas() {
  const tbody = document.getElementById('tbody-ativas');
  try {
    const data = await apiJson('movimentacoes_ativas.php');
    tbody.innerHTML = (data.dados || []).map((row) => {
      const destino = row.rua ? `${row.rua} (${row.bloco}-${row.numero_lote}${row.numero_casa ? ', casa ' + row.numero_casa : ''})` : '-';
      return `
        <tr>
          <td>${escapeHtml(row.nome_completo)}</td>
          <td>${escapeHtml(row.categoria)}</td>
          <td>${escapeHtml(destino)}</td>
          <td>${escapeHtml(row.placa || '-')}</td>
          <td>${escapeHtml(row.data_hora_entrada)}</td>
          <td><button type="button" class="saida" data-saida="${row.id}">Saída</button></td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="6">Nenhuma movimentação ativa.</td></tr>';
  } catch (err) {
    toast(err.message, true);
  }
}

document.getElementById('btn-atualizar-ativas').addEventListener('click', carregarAtivas);

document.getElementById('tbody-ativas').addEventListener('click', async (e) => {
  const id = e.target.dataset.saida;
  if (!id) return;
  try {
    await apiJson('movimentacoes_saida.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ movimentacao_id: Number(id) })
    });
    toast('Saída registrada.');
    await carregarAtivas();
  } catch (err) {
    toast(err.message, true);
  }
});

// Registrar entrada
document.getElementById('form-entrada').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = new FormData(e.target);
  const payload = Object.fromEntries(form.entries());
  try {
    await apiJson('movimentacoes_entrada.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    e.target.reset();
    toast('Entrada registrada.');
    await carregarAtivas();
  } catch (err) {
    toast(err.message, true);
  }
});

// Buscar moradores
document.getElementById('form-busca-morador').addEventListener('submit', async (e) => {
  e.preventDefault();
  const params = new URLSearchParams();
  for (const [k, v] of new FormData(e.target).entries()) {
    if (String(v).trim() !== '') params.set(k, String(v).trim());
  }
  try {
    const rows = await apiJson(`moradores.php?${params.toString()}`);
    const lista = Array.isArray(rows) ? rows : (rows.dados || []);
    document.getElementById('tbody-moradores').innerHTML = lista.map((m) => `
      <tr>
        <td>${escapeHtml(m.nome_completo)}</td>
        <td>${escapeHtml(m.tipo_vinculo)}</td>
        <td>${escapeHtml(`${m.rua} (${m.bloco}-${m.numero_lote}${m.numero_casa ? ', casa ' + m.numero_casa : ''})`)}</td>
        <td>${escapeHtml(m.veiculos || '-')}</td>
        <td>${Number(m.bloqueado) === 1 ? 'BLOQUEADO' : 'ATIVO'}</td>
      </tr>
    `).join('') || '<tr><td colspan="5">Nenhum morador encontrado.</td></tr>';
  } catch (err) {
    toast(err.message, true);
  }
});

// Cadastrar morador
document.getElementById('form-cad-morador').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = Object.fromEntries(new FormData(e.target).entries());
  try {
    await apiJson('moradores_cadastrar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(payload)
    });
    e.target.reset();
    toast('Morador/vínculo salvo.');
  } catch (err) {
    toast(err.message, true);
  }
});

// Encomendas
document.getElementById('form-encomenda').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    const res = await apiJson('encomendas_registrar.php', {
      method: 'POST',
      body: fd
    });
    e.target.reset();
    toast(`Encomenda registrada (notificados: ${res.dados?.notificados ?? 0}).`);
    await carregarNotificacoes();
  } catch (err) {
    toast(err.message, true);
  }
});
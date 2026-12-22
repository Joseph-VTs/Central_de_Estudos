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
  } catch (_) {}
}

document.getElementById('btn-notificacoes').addEventListener('click', async () => {
  notifPopover.classList.toggle('hidden');
  if (!notifPopover.classList.contains('hidden')) await carregarNotificacoes();
});

listaNotificacoes.addEventListener('click', async (e) => {
  const item = e.target.closest('[data-notif-id]');
  if (!item) return;
  try {
    await apiJson('notificacoes_marcar_lida.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ notificacao_id: Number(item.dataset.notifId) })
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
  if (!e.target.closest('.notif-wrap')) notifPopover.classList.add('hidden');
});

// Login / Logout
document.getElementById('form-login').addEventListener('submit', async (e) => {
  e.preventDefault();
  const erroEl = document.getElementById('login-erro');
  erroEl.textContent = '';
  const form = new FormData(e.target);

  try {
    const data = await apiJson('login.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ login: form.get('login'), senha: form.get('senha') })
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

document.getElementById('btn-sair').addEventListener('click', async () => {
  if (notifTimer) clearInterval(notifTimer);
  notifPopover.classList.add('hidden');
  await apiJson('logout.php', { method: 'POST' }).catch(() => {});
  appShell.classList.add('hidden');
  telaLogin.classList.remove('hidden');
});

// Abas
document.querySelectorAll('.tab').forEach((btn) => {
  btn.addEventListener('click', async () => {
    document.querySelectorAll('.tab').forEach((b) => b.classList.remove('active'));
    document.querySelectorAll('.panel').forEach((p) => p.classList.add('hidden'));
    btn.classList.add('active');
    const tab = btn.dataset.tab;
    document.getElementById(`tab-${tab}`).classList.remove('hidden');

    if (tab === 'encomendas') await carregarEncomendas();
    if (tab === 'contratos') await carregarContratos();
    if (tab === 'reservas') await carregarReservas();
    if (tab === 'autorizacoes') await carregarAutorizacoes();
  });
});

// Movimentações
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

document.getElementById('form-entrada').addEventListener('submit', async (e) => {
  e.preventDefault();
  const payload = Object.fromEntries(new FormData(e.target).entries());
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

// Moradores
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
async function carregarEncomendas() {
  const tbody = document.getElementById('tbody-encomendas');
  const status = document.getElementById('filtro-status-encomenda').value;
  try {
    const res = await apiJson(`encomendas_listar.php?status=${encodeURIComponent(status)}`);
    const rows = res.dados || [];
    tbody.innerHTML = rows.map((enc) => {
      const terreno = enc.rua ? `${escapeHtml(enc.rua)} (${escapeHtml(enc.bloco)}-${escapeHtml(enc.numero_lote)})` : `#${escapeHtml(enc.terreno_id)}`;
      const detalhes = `${escapeHtml(enc.transportadora || 'Sem transp.')}${enc.apelido_utilizado ? ' · ' + escapeHtml(enc.apelido_utilizado) : ''}`;
      const retirada = enc.status === 'AGUARDANDO_RETIRADA'
        ? `<button type="button" class="aprovar" data-retirar-encomenda="${enc.id}">Retirar</button>`
        : `<small>${escapeHtml(enc.retirado_por_nome || '-')}</small>`;
      return `
        <tr>
          <td>#${escapeHtml(enc.id)}</td>
          <td>${terreno}</td>
          <td>${detalhes}</td>
          <td>${escapeHtml(enc.foto_expira_em || '-')}</td>
          <td><strong>${escapeHtml(enc.status)}</strong></td>
          <td>${retirada}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="6">Nenhuma encomenda encontrada.</td></tr>';
  } catch (err) {
    toast(err.message, true);
  }
}

document.getElementById('btn-atualizar-encomendas').addEventListener('click', carregarEncomendas);
document.getElementById('filtro-status-encomenda').addEventListener('change', carregarEncomendas);

document.getElementById('form-encomenda').addEventListener('submit', async (e) => {
  e.preventDefault();
  const fd = new FormData(e.target);
  try {
    const res = await apiJson('encomendas_registrar.php', { method: 'POST', body: fd });
    e.target.reset();
    toast(`Encomenda registrada (notificados: ${res.dados?.notificados ?? 0}).`);
    await carregarEncomendas();
    await carregarNotificacoes();
  } catch (err) {
    toast(err.message, true);
  }
});

document.getElementById('tbody-encomendas').addEventListener('click', async (e) => {
  const id = e.target.dataset.retirarEncomenda;
  if (!id) return;
  const retiradoPor = window.prompt('Nome de quem está retirando a encomenda:');
  if (!retiradoPor || !retiradoPor.trim()) return;
  try {
    await apiJson('encomendas_retirar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ encomenda_id: Number(id), retirado_por_nome: retiradoPor.trim() })
    });
    toast(`Retirada da encomenda #${id} registrada.`);
    await carregarEncomendas();
  } catch (err) {
    toast(err.message, true);
  }
});

// Contratos
async function carregarContratos() {
  const tbody = document.getElementById('tbody-contratos');
  const status = document.getElementById('filtro-status-contrato').value;
  try {
    const res = await apiJson(`contratos_listar.php?status=${encodeURIComponent(status)}`);
    const rows = res.dados || [];
    tbody.innerHTML = rows.map((c) => {
      const vigencia = (c.data_inicio || c.data_fim) ? `${escapeHtml(c.data_inicio || '-')} até ${escapeHtml(c.data_fim || '-')}` : '-';
      const anexoInfo = c.ultimo_anexo_nome
        ? `<div>${escapeHtml(c.ultimo_anexo_nome)}</div><code class="hash">${escapeHtml(c.ultimo_anexo_sha256 || '')}</code>`
        : '<span class="muted">Sem anexo</span>';
      return `
        <tr>
          <td>#${escapeHtml(c.id)}</td>
          <td>${escapeHtml(c.tipo)}</td>
          <td><strong>${escapeHtml(c.status)}</strong></td>
          <td>${vigencia}</td>
          <td>${anexoInfo}</td>
          <td class="acoes-cell">
            <button type="button" class="secundario" data-selecionar-contrato="${c.id}">Selecionar</button>
            <button type="button" class="aprovar" data-decidir-contrato="${c.id}" data-decisao="VALIDADO">Validar</button>
            <button type="button" class="rejeitar" data-decidir-contrato="${c.id}" data-decisao="REJEITADO">Rejeitar</button>
          </td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="6">Nenhum contrato encontrado.</td></tr>';
  } catch (err) {
    toast(err.message, true);
  }
}

document.getElementById('btn-atualizar-contratos').addEventListener('click', carregarContratos);
document.getElementById('filtro-status-contrato').addEventListener('change', carregarContratos);

document.getElementById('form-upload-contrato').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const res = await apiJson('contratos_upload.php', { method: 'POST', body: new FormData(e.target) });
    e.target.reset();
    toast(`Anexo salvo (SHA-256: ${String(res.dados?.sha256 || '').slice(0, 12)}...).`);
    await carregarContratos();
  } catch (err) {
    toast(err.message, true);
  }
});

document.getElementById('form-decisao-contrato').addEventListener('submit', async (e) => {
  e.preventDefault();
  const form = new FormData(e.target);
  const duracaoRaw = String(form.get('duracao_dias') || '').trim();
  try {
    await apiJson('contratos_decidir.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        contrato_id: Number(form.get('contrato_id')),
        decisao: String(form.get('decisao')),
        data_inicio: String(form.get('data_inicio') || '').trim() || null,
        duracao_dias: duracaoRaw !== '' ? Number(duracaoRaw) : null,
        motivo: String(form.get('motivo') || '').trim() || null
      })
    });
    toast('Decisão do contrato registrada.');
    await carregarContratos();
  } catch (err) {
    toast(err.message, true);
  }
});

document.getElementById('tbody-contratos').addEventListener('click', async (e) => {
  const selId = e.target.dataset.selecionarContrato;
  if (selId) {
    document.getElementById('decisao-contrato-id').value = selId;
    toast(`Contrato #${selId} carregado no formulário.`);
    return;
  }
  const decId = e.target.dataset.decidirContrato;
  const decisao = e.target.dataset.decisao;
  if (!decId || !decisao) return;
  const duracaoSelect = document.getElementById('decisao-duracao').value;
  const dataInicio = document.getElementById('decisao-data-inicio').value || null;
  const motivo = document.getElementById('decisao-motivo').value || null;
  try {
    await apiJson('contratos_decidir.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({
        contrato_id: Number(decId),
        decisao,
        data_inicio: decisao === 'VALIDADO' ? dataInicio : null,
        duracao_dias: decisao === 'VALIDADO' && duracaoSelect !== '' ? Number(duracaoSelect) : null,
        motivo
      })
    });
    toast(`Contrato #${decId} marcado como ${decisao}.`);
    await carregarContratos();
  } catch (err) {
    toast(err.message, true);
  }
});

// Reservas do salão
async function carregarReservas() {
  const tbody = document.getElementById('tbody-reservas');
  const status = document.getElementById('filtro-status-reserva').value;
  try {
    const res = await apiJson(`reservas_listar.php?status=${encodeURIComponent(status)}`);
    const rows = res.dados || [];
    tbody.innerHTML = rows.map((r) => {
      const terreno = r.rua ? `${escapeHtml(r.rua)} (${escapeHtml(r.bloco)}-${escapeHtml(r.numero_lote)})` : `#${escapeHtml(r.terreno_id)}`;
      const horario = `${escapeHtml(r.data_reserva)} · ${escapeHtml(String(r.hora_inicio).slice(0, 5))}–${escapeHtml(String(r.hora_fim).slice(0, 5))}`;
      const contrato = r.contrato_id ? `#${escapeHtml(r.contrato_id)} (${escapeHtml(r.contrato_status || '')})` : '-';
      const acoes = r.status === 'PENDENTE'
        ? `<button type="button" class="aprovar" data-decidir-reserva="${r.id}" data-decisao="APROVADA">Aprovar</button>
           <button type="button" class="rejeitar" data-decidir-reserva="${r.id}" data-decisao="REPROVADA">Reprovar</button>`
        : '<span class="muted">-</span>';
      return `
        <tr>
          <td>#${escapeHtml(r.id)}</td>
          <td>${horario}</td>
          <td>${terreno}</td>
          <td>${escapeHtml(r.solicitante_nome || '-')}</td>
          <td><strong>${escapeHtml(r.status)}</strong></td>
          <td>${contrato}</td>
          <td class="acoes-cell">${acoes}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="7">Nenhuma reserva encontrada.</td></tr>';
  } catch (err) {
    toast(err.message, true);
  }
}

document.getElementById('btn-atualizar-reservas').addEventListener('click', carregarReservas);
document.getElementById('filtro-status-reserva').addEventListener('change', carregarReservas);

document.getElementById('form-solicitar-reserva').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const res = await apiJson('reservas_solicitar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.fromEntries(new FormData(e.target).entries()))
    });
    e.target.reset();
    toast(`Reserva #${res.dados?.reserva_id ?? ''} solicitada.`);
    await carregarReservas();
  } catch (err) {
    toast(err.message, true);
  }
});

document.getElementById('tbody-reservas').addEventListener('click', async (e) => {
  const id = e.target.dataset.decidirReserva;
  const decisao = e.target.dataset.decisao;
  if (!id || !decisao) return;
  try {
    const res = await apiJson('reservas_decidir.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ reserva_id: Number(id), decisao })
    });
    const extra = res.dados?.contrato_id ? ` · Contrato #${res.dados.contrato_id} gerado` : '';
    toast(`Reserva #${id} ${decisao.toLowerCase()}${extra}.`);
    await carregarReservas();
  } catch (err) {
    toast(err.message, true);
  }
});

// Autorizações frequentes
async function carregarAutorizacoes() {
  const tbody = document.getElementById('tbody-autorizacoes');
  const status = document.getElementById('filtro-status-autorizacao').value;
  try {
    const res = await apiJson(`autorizacoes_listar.php?status=${encodeURIComponent(status)}`);
    const rows = res.dados || [];
    tbody.innerHTML = rows.map((a) => {
      const vigencia = `${escapeHtml(a.data_inicio || '-')} até ${escapeHtml(a.data_fim || '-')} (${escapeHtml(a.duracao_dias)}d)`;
      const contrato = a.contrato_id ? `#${escapeHtml(a.contrato_id)} (${escapeHtml(a.contrato_status || '')})` : '-';
      const acoes = a.status === 'PENDENTE'
        ? `<button type="button" class="aprovar" data-decidir-autorizacao="${a.id}" data-decisao="APROVADA">Aprovar</button>
           <button type="button" class="rejeitar" data-decidir-autorizacao="${a.id}" data-decisao="REPROVADA">Reprovar</button>`
        : '<span class="muted">-</span>';
      return `
        <tr>
          <td>#${escapeHtml(a.id)}</td>
          <td>${escapeHtml(a.nome_completo)}</td>
          <td>${escapeHtml(a.tipo_servico)}</td>
          <td>${vigencia}</td>
          <td><strong>${escapeHtml(a.status)}</strong></td>
          <td>${contrato}</td>
          <td class="acoes-cell">${acoes}</td>
        </tr>
      `;
    }).join('') || '<tr><td colspan="7">Nenhuma autorização encontrada.</td></tr>';
  } catch (err) {
    toast(err.message, true);
  }
}

document.getElementById('btn-atualizar-autorizacoes').addEventListener('click', carregarAutorizacoes);
document.getElementById('filtro-status-autorizacao').addEventListener('change', carregarAutorizacoes);

document.getElementById('form-solicitar-autorizacao').addEventListener('submit', async (e) => {
  e.preventDefault();
  try {
    const res = await apiJson('autorizacoes_solicitar.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify(Object.fromEntries(new FormData(e.target).entries()))
    });
    e.target.reset();
    toast(`Autorização #${res.dados?.autorizacao_id ?? ''} solicitada.`);
    await carregarAutorizacoes();
  } catch (err) {
    toast(err.message, true);
  }
});

document.getElementById('tbody-autorizacoes').addEventListener('click', async (e) => {
  const id = e.target.dataset.decidirAutorizacao;
  const decisao = e.target.dataset.decisao;
  if (!id || !decisao) return;
  try {
    const res = await apiJson('autorizacoes_decidir.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ autorizacao_id: Number(id), decisao })
    });
    const extra = res.dados?.contrato_id ? ` · Contrato #${res.dados.contrato_id} gerado` : '';
    toast(`Autorização #${id} ${decisao.toLowerCase()}${extra}.`);
    await carregarAutorizacoes();
  } catch (err) {
    toast(err.message, true);
  }
});
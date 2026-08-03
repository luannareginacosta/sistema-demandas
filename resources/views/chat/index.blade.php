@extends('layouts.template')

@section('content')<style>
/* ===========================================================
   CHAT STYLE – VISUAL WHATSAPP
   =========================================================== */

/* Estrutura base */
.chat-body .chat-details { display: flex !important; flex-direction: column !important; }
.chat-body .chat-details > li { transform: none !important; }
.chat-body { transform: none !important; }

/* Estado vazio */
.empty-state { padding: 12px; color: #6c757d; text-align:center; }

/* Avatares */
.avatar-45 { width:45px; height:45px; object-fit:cover; border-radius:50%; }
.avatar-65 { width:65px; height:65px; object-fit:cover; border-radius:50%; }

/* Avatar usado dentro das mensagens */
.msg-avatar {
  width: 35px;
  height: 35px;
  border-radius: 50%;
  object-fit: cover;
}

/* Aviso trial (mantido) */
.trial-notice{
  --tn-border: linear-gradient(90deg, #22c55e 0%, #2563eb 50%, #a855f7 100%);
  display:flex; align-items:center; gap:12px;
  padding:12px 14px; border-radius:12px; position:relative;
  background:#fff;
  box-shadow:0 6px 24px rgba(2,8,23,.06);
  border:1px solid transparent;
  margin-bottom: 12px;
}
.trial-notice::before{
  content:""; position:absolute; inset:-1px; z-index:-1; border-radius:12px;
  background:var(--tn-border);
}
.tn-icon{
  width:38px; height:38px; border-radius:10px; display:grid; place-items:center;
  background: #f1f5f9;
  animation: tnPulse 2.4s ease-in-out infinite;
}
.tn-icon .material-symbols-outlined{ font-size:22px; color:#0ea5e9; }
@keyframes tnPulse{
  0%,100%{ transform:scale(1); box-shadow:0 0 0 0 rgba(14,165,233,.18); }
  50%    { transform:scale(1.04); box-shadow:0 0 0 8px rgba(14,165,233,.08); }
}
.tn-content{ line-height:1.35 }
.tn-content strong{ font-size:15px; color:#0f172a }
.tn-sub{ font-size:13px; color:#475569; margin-top:2px; max-width:860px }
.tn-close{
  margin-left:auto; border:0; background:transparent; color:#64748b; padding:6px;
  border-radius:8px; cursor:pointer;
}
.tn-close:hover{ background:#f8fafc; color:#0f172a }

/* ===========================================================
   WHATSAPP-LIKE BUBBLES
   =========================================================== */

/* Cada linha de mensagem */
#messagesList > li {
  margin-bottom: 10px;
  display: flex;
  flex-direction: column;
}

/* Bolha de texto */
.bubble {
  display: inline-block;
  padding: 10px 14px;
  font-size: 15px;
  line-height: 1.45;
  border-radius: 16px;
  white-space: pre-wrap;
  word-break: break-word;
  max-width: 85%;
  width: fit-content;
  box-shadow: 0 1px 1px rgba(0,0,0,.05);
}

/* Recebidas (esquerda) */
.bubble-in {
  background: #ffffff;
  border: 1px solid #eee;
  border-radius: 16px 16px 16px 4px;
  align-self: flex-start;
  color: #111;
}

/* Minhas (direita) */
.bubble-out {
  background: #d9fdd3; /* verde claro WhatsApp */
  border: 1px solid #c7ebc3;
  border-radius: 16px 16px 4px 16px;
  align-self: flex-end;
  color: #111;
}

/* Alinhamento horizontal das linhas */
.message-row {
  display: flex;
  align-items: flex-end;
  gap: 6px;
}
.message-row.left { justify-content: flex-start; }
.message-row.right { justify-content: flex-end; }

/* Hora da mensagem */
.time-small {
  font-size: 12px;
  color: #6b7280;
  margin-top: 2px;
  text-align: right;
}

/* Link de "Carregar mais" */
.load-more-link {
  font-size: 13px;
  color: #0d6efd;
  cursor: pointer;
  margin-bottom: 10px;
  text-align:center;
}

/* Responsividade */
@media (max-width: 480px) {
  .bubble { max-width: 92%; font-size:14px; }
}

/* ===========================================================
   CAMPOS E BOTÕES
   =========================================================== */
.form-control,
.form-select { height:44px; }
.btn-icon{
  width:36px; height:36px; padding:0;
  display:inline-flex; align-items:center; justify-content:center;
  border-radius:8px;
}
.btn-icon i.material-symbols-outlined{ font-size:20px; line-height:1; }

/* Badge suave */
.badge-soft{
  padding:4px 8px; border-radius:8px; font-size:13px;
}

/* Correção do scroll */
.scroll-bar { scrollbar-width: thin; scrollbar-color: #ccc transparent; }
.scroll-bar::-webkit-scrollbar { width: 6px; }
.scroll-bar::-webkit-scrollbar-thumb { background: #ccc; border-radius: 6px; }
</style>


<div class="main-content-container overflow-hidden" id="chatApp">
  {{-- AVISO: Uso limitado em dias --}}
  <div id="trialNotice" class="trial-notice d-none" role="status" aria-live="polite">
    <div class="tn-icon">
      <span class="material-symbols-outlined">schedule</span>
    </div>
    <div class="tn-content">
      <strong>Uso limitado em dias</strong>
      <div class="tn-sub">
        Estamos disponibilizando esta funcionalidade em caráter de avaliação por tempo reduzido,
        para que a equipe conheça o fluxo e valide a aderência ao dia a dia. Caso seja interessante,
        poderemos estender o acesso para o plano completo.
      </div>
    </div>
    <button type="button" class="tn-close" aria-label="Dispensar aviso">
      <span class="material-symbols-outlined">close</span>
    </button>
  </div>

  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">Chat</h3>
    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item active" aria-current="page"><span>Apps</span></li>
        <li class="breadcrumb-item active" aria-current="page"><span class="text-secondary">Chat</span></li>
      </ol>
    </nav>
  </div>

  <div class="row">
    {{-- LISTA DE CONTATOS --}}
    <div class="col-lg-5 col-xxl-4">
      <div class="card bg-white rounded-10 border border-white mb-4 pb-20">
        <div class="p-20">
          <h3 class="mb-20">Mensagens</h3>
          <form class="table-src-form position-relative ms-0 mb-20" onsubmit="return false;">
            <input type="text" id="searchUser" class="form-control w-100" style="height:45px;" placeholder="Buscar contato...">
            <div class="src-btn position-absolute top-50 start-0 translate-middle-y bg-transparent p-0 border-0">
              <span class="material-symbols-outlined">search</span>
            </div>
          </form>
        </div>

        <div style="height: 630px; margin: 0 -1px;" class="scroll-bar">
          <ul class="p-0 mb-0 list-unstyled chat-list last-child-only-border-none" id="userList">
            @forelse($servidores as $u)
              <li class="border-bottom border-light d-flex justify-content-between align-items-center user-item"
                  style="padding: 15px 20px; cursor:pointer;"
                  data-user-id="{{ $u->id }}"
                  data-user-name="{{ $u->name }}"
                  data-user-photo="{{ $u->photo ? asset('storage/'.$u->photo) : asset('assets/images/user1.jpg') }}">
                <div class="d-flex align-items-center">
                  <div class="flex-shrink-0 position-relative">
                    <img src="{{ $u->photo ? asset('storage/'.$u->photo) : asset('assets/images/user1.jpg') }}"
                         class="rounded-circle avatar-45" alt="{{ $u->name }}">
                    @if(($onlineUsers[$u->id] ?? false) === true)
                      <span class="d-block border border-2 border-white bg-success rounded-circle position-absolute bottom-0 end-0"
                            style="width:10px; height:10px;"></span>
                    @endif
                  </div>
                  <div class="flex-grow-1 ms-12">
                    <h4 class="fs-16 fw-medium mb-0">{{ $u->name }}</h4>
                    <span class="fs-14 text-body d-block" style="margin-top: 5px;">Clique para conversar</span>
                  </div>
                </div>
              </li>
            @empty
              <li class="p-3 text-muted">Nenhum usuário encontrado.</li>
            @endforelse
          </ul>
        </div>
      </div>
    </div>

    {{-- JANELA DO CHAT --}}
    <div class="col-lg-7 col-xxl-8">
      <div class="card bg-white rounded-10 border border-white mb-4">
        {{-- Header --}}
        <div class="p-20 d-flex justify-content-between align-items-center border-bottom border-border-color-60 chat-header">
          <div class="d-flex align-items-center">
            <div class="flex-shrink-0 position-relative">
              <img id="chatPhoto" src="{{ asset('assets/images/user1.jpg') }}" class="rounded-circle avatar-65" alt="user">
              <span class="d-block border border-2 border-white bg-success rounded-circle position-absolute bottom-0 end-0"
                    style="width:10px; height:10px; bottom:5px !important; right:3px !important;"></span>
            </div>
            <div class="flex-grow-1 ms-3 position-relative top-3">
              <h4 class="fs-18 fw-medium mb-0" id="chatName">Selecione um contato</h4>
              <span class="fs-15 text-secondary d-block" id="chatStatus">—</span>
            </div>
          </div>
        </div>

        {{-- Corpo do chat --}}
        <div class="chat-body scroll-bar" id="chatBody" style="height: 585px;">
          <ul class="p-20 mb-0 list-unstyled chat-details" id="messagesList" style="display:flex; flex-direction:column;">
            <li class="empty-state">Nenhuma conversa carregada.</li>
          </ul>
        </div>

        {{-- Input --}}
        <div class="p-20">
          <div class="bg-light p-20 rounded-10 chat-submit">
            <div class="d-flex gap-2 flex-wrap align-items-center">
              <div class="flex-grow-1 ms-0">
                <form class="position-relative z-1 your-message-padding" style="padding-right:70px;" onsubmit="return false;">
                  @csrf
                  <div class="form-floating">
                    <input type="text" class="form-control border-white"
                           style="height:57px; min-height:57px; padding:10px 15px;"
                           id="messageInput" placeholder="Digite sua mensagem..." disabled>
                    <label for="messageInput" style="height:57px; min-height:57px; padding:16px 15px;">Digite sua mensagem...</label>
                  </div>
                  <button type="button" id="btnSend"
                          class="border-0 btn btn-primary p-0 position-absolute top-0 end-0"
                          style="width:57px; height:57px;" disabled>
                    <i class="material-symbols-outlined text-white" style="line-height:57px;">send</i>
                  </button>
                </form>
              </div>
            </div>
            <small class="text-muted d-block mt-2">As mensagens de hoje são carregadas automaticamente quando você escolhe alguém.</small>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- JS --}}
<script>
(function () {
  const el  = (s) => document.querySelector(s);
  const els = (s) => Array.from(document.querySelectorAll(s));

  // avatar padrão seguro (sem quebrar o JS por conta de aspas)
  const DEFAULT_AVATAR = @json(asset('assets/images/user1.jpg'));

  // Trial banner
  (function(){
    const KEY_DISMISS = 'trialNoticeDismissed_v1';
    const TRIAL_END_ISO = '2025-11-20T23:59:59-03:00'; // ajuste a data final aqui
    const now = new Date();
    const ends = new Date(TRIAL_END_ISO);
    const elTrial = document.getElementById('trialNotice');
    const btn = elTrial?.querySelector('.tn-close');
    const dismissed = localStorage.getItem(KEY_DISMISS) === '1';
    if (elTrial && !dismissed && now < ends) {
      elTrial.classList.remove('d-none');
    }
    btn?.addEventListener('click', () => {
      elTrial.classList.add('d-none');
      localStorage.setItem(KEY_DISMISS, '1');
    });
  })();

  let selectedUserId = null;
  let lastId  = 0; // maior id já carregado
  let firstId = 0; // menor id já carregado (pra "carregar mais")
  let polling = null;

  const userList     = el('#userList');
  const messagesList = el('#messagesList');
  const chatBody     = el('#chatBody');
  const inputMsg     = el('#messageInput');
  const btnSend      = el('#btnSend');

  function escapeHtml(str) {
    return (str || '').replace(/[&<>"']/g, (m) => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[m]));
  }

  function scrollToBottom() { chatBody.scrollTop = chatBody.scrollHeight; }

  /* ====== NOVO: renderMessage com alinhamento fixo ====== */function renderMessage(m) {
  const isMe = Number(m.user_id) === {{ auth()->id() ?? 0 }};
  const li = document.createElement('li');

  if (isMe) {
    // Minhas mensagens → direita
    li.innerHTML = `
      <div class="message-row right">
        <div>
          <p class="bubble bubble-out">${escapeHtml(m.body)}</p>
          <span class="time-small">${m.at || ''}</span>
        </div>
        <img src="${m.photo || DEFAULT_AVATAR}" class="msg-avatar" alt="${escapeHtml(m.user_name)}">
      </div>`;
  } else {
    // Recebidas → esquerda
    li.innerHTML = `
      <div class="message-row left">
        <img src="${m.photo || DEFAULT_AVATAR}" class="msg-avatar" alt="${escapeHtml(m.user_name)}">
        <div>
          <p class="bubble bubble-in">${escapeHtml(m.body)}</p>
          <span class="time-small">${m.at || ''}</span>
        </div>
      </div>`;
  }

  return li;
}
  function ensureLoadMoreLink() {
    if (messagesList.querySelector('.js-load-more')) return;
    const li = document.createElement('li');
    li.className = 'js-load-more load-more-link';
    li.textContent = 'Carregar mais...';
    li.addEventListener('click', function () {
      if (!selectedUserId || !firstId) return;
      fetchDay({ before: firstId, appendTop: true });
    });
    messagesList.prepend(li);
  }

  function clearMessages() {
    messagesList.innerHTML = '<li class="empty-state">Nenhuma conversa carregada.</li>';
  }

  function appendMessages(items) {
    if (!items.length) return;
    if (messagesList.querySelector('.empty-state')) messagesList.innerHTML = '';
    items.forEach(m => {
      messagesList.appendChild(renderMessage(m));
      lastId  = Math.max(lastId, Number(m.id));
      firstId = firstId ? Math.min(firstId, Number(m.id)) : Number(m.id);
    });
    ensureLoadMoreLink();
    scrollToBottom();
  }

  function prependMessages(items) {
    if (!items.length) return;
    const loadMore = messagesList.querySelector('.js-load-more');
    items.forEach(m => {
      const li = renderMessage(m);
      if (loadMore) {
        messagesList.insertBefore(li, loadMore.nextSibling);
      } else {
        messagesList.prepend(li);
      }
      firstId = firstId ? Math.min(firstId, Number(m.id)) : Number(m.id);
      lastId  = Math.max(lastId, Number(m.id));
    });
  }

  function fetchDay({ before = 0, appendTop = false } = {}) {
    if (!selectedUserId) return;
    const params = new URLSearchParams({ user: selectedUserId, mode: 'day' });
    if (before > 0) params.append('before', before);

    fetch(`{{ route('chat.messages') }}?` + params.toString(), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(r => r.json())
      .then(({ ok, items }) => {
        if (!ok) return;
        items = (items || []).sort((a, b) => Number(a.id) - Number(b.id));
        if (appendTop) {
          prependMessages(items);
        } else {
          messagesList.innerHTML = '';
          ensureLoadMoreLink();
          appendMessages(items);
        }
      })
      .catch(() => {});
  }

  function fetchNew() {
    if (!selectedUserId || !lastId) return;
    const params = new URLSearchParams({ user: selectedUserId, mode: 'new', after: lastId });
    fetch(`{{ route('chat.messages') }}?` + params.toString(), {
      headers: { 'X-Requested-With': 'XMLHttpRequest' }
    })
      .then(r => r.json())
      .then(({ ok, items }) => {
        if (!ok || !items.length) return;
        items = (items || []).sort((a, b) => Number(a.id) - Number(b.id));
        appendMessages(items);
      })
      .catch(() => {});
  }

  function startPolling() {
    stopPolling();
    polling = setInterval(fetchNew, 4000);
  }

  function stopPolling() {
    if (polling) { clearInterval(polling); polling = null; }
  }

  // clique no contato
  userList.addEventListener('click', function (e) {
    const li = e.target.closest('.user-item');
    if (!li) return;

    selectedUserId = Number(li.dataset.userId);
    document.querySelectorAll('#userList .user-item').forEach(x => x.classList.remove('active'));
    li.classList.add('active');

    // header
    el('#chatName').textContent = li.dataset.userName || 'Contato';
    el('#chatPhoto').src = li.dataset.userPhoto || DEFAULT_AVATAR;
    el('#chatStatus').textContent = '—';

    // habilita input
    inputMsg.disabled = false;
    btnSend.disabled  = false;

    // zera ids e carrega de HOJE já
    lastId  = 0;
    firstId = 0;
    fetchDay();
    startPolling();
  });

  // enviar msg
  function sendMessage() {
    const body = inputMsg.value.trim();
    if (!body || !selectedUserId) return;

    fetch(`{{ route('chat.store') }}`, {
      method: 'POST',
      headers: {
        'X-CSRF-TOKEN': '{{ csrf_token() }}',
        'Accept': 'application/json',
        'Content-Type': 'application/json'
      },
      body: JSON.stringify({ body, to: selectedUserId })
    })
      .then(r => r.json())
      .then(({ ok, item }) => {
        if (!ok) return;
        if (messagesList.querySelector('.empty-state')) messagesList.innerHTML = '';
        messagesList.appendChild(renderMessage(item));
        lastId  = Math.max(lastId, Number(item.id));
        firstId = firstId ? Math.min(firstId, Number(item.id)) : Number(item.id);
        ensureLoadMoreLink();
        inputMsg.value = '';
        scrollToBottom();
      })
      .catch(() => {});
  }

  btnSend.addEventListener('click', sendMessage);
  inputMsg.addEventListener('keydown', function (e) {
    if (e.key === 'Enter' && !e.shiftKey) {
      e.preventDefault();
      sendMessage();
    }
  });

  // filtro de usuários (acentos-insensível)
  el('#searchUser').addEventListener('input', function () {
    const norm = (s) => (s || '')
      .toLowerCase()
      .normalize('NFD')
      .replace(/[\u0300-\u036f]/g, '')
      .trim();

    const term = norm(this.value);
    els('#userList .user-item').forEach(li => {
      const name = norm(li.dataset.userName);
      li.style.display = name.includes(term) ? '' : 'none';
    });
  });

  // deep link ?u=ID
  document.addEventListener('DOMContentLoaded', function() {
    const params = new URLSearchParams(location.search);
    const uid = params.get('u');
    if (uid) {
      const li = document.querySelector(`.user-item[data-user-id="${uid}"]`);
      if (li) {
        li.click();
      }
    }
  });
})();
</script>
@endsection

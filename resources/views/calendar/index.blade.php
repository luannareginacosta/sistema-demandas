@extends('layouts.template')

@section('content')
<div class="main-content-container overflow-hidden">
  <div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mb-4 mt-1">
    <h3 class="mb-0">Calendário de Demandas</h3>

    <nav aria-label="breadcrumb">
      <ol class="breadcrumb align-items-center mb-0 lh-1">
        <li class="breadcrumb-item">
          <a href="{{ route('home') }}" class="d-flex align-items-center text-decoration-none">
            <i class="ri-home-8-line fs-15 text-primary me-1"></i>
            <span class="text-body fs-14 hover">Dashboard</span>
          </a>
        </li>
        <li class="breadcrumb-item active" aria-current="page"><span>Apps</span></li>
        <li class="breadcrumb-item active" aria-current="page"><span class="text-secondary">Calendar</span></li>
      </ol>
    </nav>
  </div>

  <div class="row">
    <div class="col-xxl-8 col-xxxl-12">
      <div class="card bg-white rounded-10 border border-white p-20 mb-4">
        <div class="d-flex align-items-center justify-content-between flex-wrap gap-2 mb-3">
          <div class="d-flex gap-2 align-items-center">
            <button id="btn-today" class="btn btn-outline-primary">
              <i class="material-symbols-outlined me-1">today</i> Hoje
            </button>
            <div class="btn-group" role="group">
              <button id="btn-prev" class="btn btn-outline-secondary" title="Anterior">
                <i class="material-symbols-outlined">chevron_left</i>
              </button>
              <button id="btn-next" class="btn btn-outline-secondary" title="Próximo">
                <i class="material-symbols-outlined">chevron_right</i>
              </button>
            </div>
          </div>

          <div class="d-flex align-items-center gap-3">
            {{-- Filtro: Somente minhas (responsável = usuário logado) --}}
            <div class="form-check form-switch m-0">
              <input class="form-check-input" type="checkbox" id="onlyMine">
              <label class="form-check-label" for="onlyMine">Somente minhas</label>
            </div>

            <div class="btn-group" role="group" aria-label="views">
              <button data-view="dayGridMonth" class="btn btn-outline-secondary active">Mês</button>
              <button data-view="timeGridWeek" class="btn btn-outline-secondary">Semana</button>
              <button data-view="listWeek"   class="btn btn-outline-secondary">Lista</button>
            </div>
          </div>
        </div>

        <div class="calendar-wrap">
          <div id="calendar"></div>
        </div>
      </div>
    </div>

    <div class="col-xxl-4 col-xxxl-12">
      <div class="card bg-white rounded-10 border border-white p-20 mb-4">
        <h3 class="mb-20">Working Schedule</h3>

        <div class="calendar-container style-two mb-20">
          <div class="calendar-header mb-3">
            <button id="prevMonth" class="change-btn"><i class="ri-arrow-left-s-line"></i></button>
            <div class="">
              <select id="monthSelect" class="month-year"></select>
              <select id="yearSelect" class="month-year"></select>
            </div>
            <button id="nextMonth" class="change-btn"><i class="ri-arrow-right-s-line"></i></button>
          </div>
          <table class="calendar-table">
            <thead>
              <tr>
                <th>D</th><th>S</th><th>T</th><th>Q</th><th>Q</th><th>S</th><th>S</th>
              </tr>
            </thead>
            <tbody id="calendarBody"></tbody>
          </table>
        </div>

        <h3 class="mb-20">EVENTOS</h3>
        <ul id="sidebarEvents" class="p-0 mb-0 list-unstyled last-child-none working-schedule-list"></ul>

        {{-- Modal decorativo mantido --}}
        <div class="modal fade" id="exampleModal2" tabindex="-1" aria-labelledby="exampleModal2Label" aria-hidden="true">
          <div class="modal-dialog modal-dialog-centered rounded-10" style="max-width: 550px;">
            <form class="modal-content bg-white">
              <div class="modal-header border-border-color-40 p-20">
                <h1 class="modal-title fs-18 fw-medium mb-0" id="exampleModal2Label">Add New Event</h1>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
              </div>
              <div class="modal-body p-20 pb-0">
                <div class="row">
                  <div class="col-lg-12">
                    <div class="mb-20">
                      <label class="label">Event Name</label>
                      <div class="form-floating">
                        <input type="text" class="form-control" id="evtName" placeholder="Event Name">
                        <label for="evtName">Event Name</label>
                      </div>
                    </div>
                  </div>
                  <div class="col-lg-12">
                    <div class="mb-20">
                      <label class="label">Event Date</label>
                      <input type="date" class="form-control" id="evtDate">
                    </div>
                  </div>
                  <div class="col-lg-12">
                    <div class="mb-20">
                      <label class="label">Event Time</label>
                      <input type="time" class="form-control" id="evtTime">
                    </div>
                  </div>
                </div>
              </div>
              <div class="modal-footer border-0 p-20 pt-0">
                <button type="button" class="btn btn-danger fw-normal text-white" data-bs-dismiss="modal">Cancelar</button>
                <button type="button" class="btn btn-primary fw-normal text-white" disabled>Criar</button>
              </div>
            </form>
          </div>
        </div>
        {{-- /Modal --}}
      </div>
    </div>
  </div>
</div>
@endsection

@push('styles')
<link href="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.css" rel="stylesheet">
<style>
  #calendar { min-height: 68vh; }
  .fc .fc-toolbar-title { font-size: 1.15rem; }
  .working-schedule-list li { border-bottom: 1px dashed var(--bs-border-color); margin-bottom: 20.6px; padding-bottom: 20.6px; }
</style>
@endpush

@push('scripts')
<script src="https://cdn.jsdelivr.net/npm/fullcalendar@6.1.15/index.global.min.js"></script>
<script>
document.addEventListener('DOMContentLoaded', () => {
  const calendarEl = document.getElementById('calendar');
  const sidebarEl  = document.getElementById('sidebarEvents');
  const onlyMine   = document.getElementById('onlyMine');

  const calendar = new FullCalendar.Calendar(calendarEl, {
    locale: 'pt-br',
    timeZone: 'America/Fortaleza',
    initialView: 'dayGridMonth',
    height: 'auto',
    headerToolbar: false,
    firstDay: 0,
    navLinks: true,
    nowIndicator: true,
    eventTimeFormat: { hour: '2-digit', minute: '2-digit', meridiem: false },

    // >>> AQUI: fonte dos eventos com parâmetro dinâmico "mine"
    eventSources: [{
      url: @json(route('calendar.events')),
      method: 'GET',
      extraParams: () => ({
        mine: (onlyMine && onlyMine.checked) ? 1 : 0
      }),
      failure: () => console.error('Falha ao carregar eventos.')
    }],

    eventClick(info) {
      if (info.event.url) window.location.href = info.event.url;
      info.jsEvent.preventDefault();
    },

    eventDidMount(info) {
      const p = info.event.extendedProps || {};
      const linhas = [
        info.event.title,
        p.status ? ('Status: ' + p.status) : '',
        p.responsavel ? ('Responsável: ' + p.responsavel) : '',
        p.setor ? ('Setor: ' + p.setor) : '',
        p.secretaria ? ('Secretaria: ' + p.secretaria) : '',
        p.inicio ? ('Início: ' + p.inicio) : '',
        p.fim ? ('Fim: ' + p.fim) : '',
      ].filter(Boolean);
      info.el.title = linhas.join('\n');
    },

    datesSet() {
      // atualiza barra lateral (próximos 5)
      const events = calendar.getEvents()
        .filter(e => e.start)
        .sort((a,b) => a.start - b.start)
        .slice(0, 5);

      sidebarEl.innerHTML = '';
      if (events.length === 0) {
        sidebarEl.innerHTML = '<li class="text-secondary">Sem eventos.</li>';
      } else {
        events.forEach(e => {
          const start   = e.start;
          const horario = e.allDay ? '' : ` (${start.toLocaleTimeString('pt-BR',{hour:'2-digit',minute:'2-digit'})})`;
          const dataFmt = start.toLocaleDateString('pt-BR',{ day:'2-digit', month:'long' });

          sidebarEl.insertAdjacentHTML('beforeend', `
            <li class="border-border-color">
              <div class="d-flex">
                <div class="flex-shrink-0">
                  <span class="d-block bg-primary rounded-circle position-relative top-9" style="width: 10px; height: 10px;"></span>
                </div>
                <div class="flex-grow-1 ms-10">
                  <p class="fs-16 mb-1 lh-1-8">${e.title}</p>
                  <span class="fs-16">
                    <span class="text-primary">${dataFmt}</span>${horario}
                  </span>
                </div>
              </div>
            </li>
          `);
        });
      }
    }
  });

  calendar.render();

  // Controles de navegação/visão
  document.getElementById('btn-prev')?.addEventListener('click', () => calendar.prev());
  document.getElementById('btn-next')?.addEventListener('click', () => calendar.next());
  document.getElementById('btn-today')?.addEventListener('click', () => calendar.today());
  document.querySelectorAll('[data-view]').forEach(btn => {
    btn.addEventListener('click', () => {
      document.querySelectorAll('[data-view]').forEach(b => b.classList.remove('active'));
      btn.classList.add('active');
      calendar.changeView(btn.getAttribute('data-view'));
    });
  });

  // Toggle "Somente minhas" => refetch com mine=1|0
  onlyMine?.addEventListener('change', () => {
    calendar.refetchEvents();
  });

  // ==== MINI CALENDÁRIO (decorativo) ====
  const monthNames = ['Janeiro','Fevereiro','Março','Abril','Maio','Junho','Julho','Agosto','Setembro','Outubro','Novembro','Dezembro'];
  const monthSelect = document.getElementById('monthSelect');
  const yearSelect  = document.getElementById('yearSelect');
  const calBody     = document.getElementById('calendarBody');

  monthNames.forEach((m, i) => monthSelect.insertAdjacentHTML('beforeend', `<option value="${i}">${m}</option>`));
  const yNow = new Date().getFullYear();
  for (let y = yNow - 3; y <= yNow + 3; y++) {
    yearSelect.insertAdjacentHTML('beforeend', `<option value="${y}">${y}</option>`);
  }

  function renderMini(y, m) {
    calBody.innerHTML = '';
    const first = new Date(y, m, 1);
    const last  = new Date(y, m + 1, 0);
    const startDay = first.getDay();
    let day = 1;
    for (let r = 0; r < 6; r++) {
      let tr = document.createElement('tr');
      for (let c = 0; c < 7; c++) {
        let td = document.createElement('td');
        td.className = 'text-center py-1';
        if (r === 0 && c < startDay) td.innerHTML = '&nbsp;';
        else if (day > last.getDate()) td.innerHTML = '&nbsp;';
        else { td.textContent = day; day++; }
        tr.appendChild(td);
      }
      calBody.appendChild(tr);
      if (day > last.getDate()) break;
    }
  }

  function syncSelectsToCalendar() {
    const d = calendar.getDate();
    monthSelect.value = d.getMonth();
    yearSelect.value  = d.getFullYear();
    renderMini(d.getFullYear(), d.getMonth());
  }

  document.getElementById('prevMonth')?.addEventListener('click', () => { calendar.prev(); syncSelectsToCalendar(); });
  document.getElementById('nextMonth')?.addEventListener('click', () => { calendar.next(); syncSelectsToCalendar(); });
  monthSelect.addEventListener('change', () => {
    const y = parseInt(yearSelect.value, 10);
    const m = parseInt(monthSelect.value, 10);
    calendar.gotoDate(new Date(y, m, 1));
    syncSelectsToCalendar();
  });
  yearSelect.addEventListener('change', () => {
    const y = parseInt(yearSelect.value, 10);
    const m = parseInt(monthSelect.value, 10);
    calendar.gotoDate(new Date(y, m, 1));
    syncSelectsToCalendar();
  });

  syncSelectsToCalendar();
});
</script>
@endpush

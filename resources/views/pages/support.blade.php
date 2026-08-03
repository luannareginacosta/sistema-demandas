@extends('layouts.template')
@section('content')
@php
  $telefoneWhats = '5588988006632'; // DDI+DDD+número (somente dígitos)
@endphp

<div class="main-content-container overflow-hidden">
  <div class="card bg-white rounded-10 border border-white p-4 p-md-5 mb-4">
    <div class="d-flex align-items-start justify-content-between flex-wrap gap-3">
      <div>
        <h3 class="mb-2">Central de Suporte</h3>
        <p class="text-secondary mb-0">
          Precisa de ajuda com o sistema? Fale com a gente por WhatsApp, e-mail ou ligação.
        </p>
      </div>
      <div class="d-flex flex-wrap gap-2">
        {{-- BOTÃO ABRE MODAL --}}
        <button type="button" data-bs-toggle="modal" data-bs-target="#modalWhats"
                class="btn btn-success d-inline-flex align-items-center">
          <i class="ri-whatsapp-line me-2"></i> WhatsApp agora
        </button>
        <a href="mailto:contato@cmg.net.br" class="btn btn-outline-primary d-inline-flex align-items-center">
          <i class="ri-mail-send-line me-2"></i> Enviar e-mail
        </a>
        <a href="tel:+5588988006632" class="btn btn-outline-secondary d-inline-flex align-items-center">
          <i class="ri-phone-line me-2"></i> Ligar
        </a>
      </div>
    </div>

    <hr class="my-4">

    <div class="row g-4">
      <div class="col-lg-7">
        <div class="card bg-light border-0 rounded-10 p-3 p-md-4 h-100">
          <h5 class="mb-3">Canais oficiais</h5>
          <ul class="list-unstyled mb-0">
            <li class="d-flex align-items-start mb-3">
              <i class="ri-whatsapp-line text-success me-2 fs-5"></i>
              <div>
                <div class="fw-medium">WhatsApp</div>
                <a href="#" data-bs-toggle="modal" data-bs-target="#modalWhats"
                   class="text-decoration-none">+55 88 98800-6632</a>
                <br><small class="text-muted">Atendimento: 08h às 18h</small>
              </div>
            </li>
            <li class="d-flex align-items-start mb-3">
              <i class="ri-mail-line text-primary me-2 fs-5"></i>
              <div>
                <div class="fw-medium">E-mail</div>
                <a href="mailto:contato@cmg.net.br" class="text-decoration-none">contato@cmg.net.br</a>
              </div>
            </li>
            <li class="d-flex align-items-start">
              <i class="ri-customer-service-2-line text-secondary me-2 fs-5"></i>
              <div>
                <div class="fw-medium">Telefone</div>
                <a href="tel:+5588988006632" class="text-decoration-none">+55 88 98800-6632</a>
              </div>
            </li>
          </ul>
        </div>
      </div>

      <div class="col-lg-5">
        <div class="card border-0 rounded-10 p-3 p-md-4 h-100"
             style="background:linear-gradient(135deg,#10b981 0%,#059669 100%);">
          <div class="text-white">
            <h5 class="mb-2">Dica para agilizar o atendimento</h5>
            <p class="mb-3 opacity-75">
              Informe o que você estava fazendo, o erro exibido (se houver) e envie um print da tela.
            </p>
            <button data-bs-toggle="modal" data-bs-target="#modalWhats"
                    class="btn btn-light text-success fw-semibold">
              <i class="ri-whatsapp-line me-1"></i> Escrever mensagem
            </button>
          </div>
        </div>
      </div>
    </div>
  </div>
</div>

{{-- MODAL WHATSAPP --}}
<div class="modal fade" id="modalWhats" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:480px;">
    <div class="modal-content border-0 shadow rounded-10">
      <div class="modal-header bg-success text-white rounded-top">
        <h5 class="modal-title"><i class="ri-whatsapp-line me-1"></i> Enviar Mensagem no WhatsApp</h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body">
        <form id="formWhats">
          <div class="mb-3">
            <label for="mensagemWhats" class="form-label">Digite sua mensagem</label>
            <textarea class="form-control" id="mensagemWhats" name="mensagem" rows="4"
                      placeholder="Olá, preciso de suporte com..."></textarea>
          </div>
          <div class="d-flex justify-content-end gap-2">
            <button type="button" class="btn btn-light" data-bs-dismiss="modal">Cancelar</button>
            <button type="submit" class="btn btn-success">
              <i class="ri-send-plane-line me-1"></i> Enviar
            </button>
          </div>
        </form>
      </div>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.getElementById('formWhats').addEventListener('submit', function(e){
  e.preventDefault();
  const telefone = '{{ $telefoneWhats }}';
  const msg = document.getElementById('mensagemWhats').value.trim() || 'Olá, preciso de suporte.';
  const texto = encodeURIComponent(msg);
  const link = `https://wa.me/${telefone}?text=${texto}`;
  window.open(link, '_blank');
  const modal = bootstrap.Modal.getInstance(document.getElementById('modalWhats'));
  modal.hide();
});
</script>
@endpush
@endsection

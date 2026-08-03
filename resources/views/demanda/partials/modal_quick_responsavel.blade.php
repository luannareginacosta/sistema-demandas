<div class="modal fade" id="modalQuickResponsavel" tabindex="-1" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width:520px;">
    <div class="modal-content">
      <div class="modal-header"><h5 class="modal-title">Novo Responsável</h5>
        <button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
      <form id="formQuickResponsavel">
        <div class="modal-body">
          @csrf
          <div class="mb-3">
            <label class="label">Nome</label>
            <input type="text" name="name" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="label">E-mail</label>
            <input type="email" name="email" class="form-control" required>
          </div>
          <div class="mb-3">
            <label class="label">Senha</label>
            <input type="password" name="password" class="form-control" required>
          </div>
          <input type="hidden" name="setor_id" value="">
        </div>
        <div class="modal-footer">
          <button class="btn btn-secondary" data-bs-dismiss="modal" type="button">Cancelar</button>
          <button class="btn btn-primary text-white" type="submit">Salvar</button>
        </div>
     

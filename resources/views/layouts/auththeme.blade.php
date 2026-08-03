<!DOCTYPE html>
<html lang="zxx">
    <head>
		<meta charset="utf-8">
		<meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">

		<link rel="stylesheet" href="assets/css/sidebar-menu.css">
		<link rel="stylesheet" href="assets/css/simplebar.css">
		<link rel="stylesheet" href="assets/css/prism.css">
        <link rel="stylesheet" href="assets/css/quill.snow.css">
        <link rel="stylesheet" href="assets/css/remixicon.css">
        <link rel="stylesheet" href="assets/css/swiper-bundle.min.css">
        <link rel="stylesheet" href="assets/css/jsvectormap.min.css">
		<link rel="stylesheet" href="assets/css/style.css">
		
		<link rel="icon" type="image/png" href="assets/images/favicon.png">
        
		<title>Login</title>
    </head>
    <body class="bg-body-bg">
        
        <!-- Start Preloader Area -->
        <div class="preloader" id="preloader">
            <div class="preloader">
                <div class="waviy position-relative">
                    <span class="d-inline-block">D</span>
                    <span class="d-inline-block">E</span>
                    <span class="d-inline-block">M</span>
                    <span class="d-inline-block">A</span>
                                        <span class="d-inline-block">N</span>
                    <span class="d-inline-block">D</span>
                    <span class="d-inline-block">A</span>
                    <span class="d-inline-block">S</span>

                </div>
            </div>
        </div>
        <!-- End Preloader Area -->

                                    @yield('content')



        <button class="switch-toggle dark-btn p-0 bg-transparent lh-0 border-0" id="switch-toggle"></button>

       
  <!-- BOTÃO FLUTUANTE DE SUPORTE -->
<button class="btn btn-success theme-settings-btn p-0 position-fixed z-2 text-center rounded-circle shadow"
    style="bottom:24px; right:24px; width:56px; height:56px; line-height:54px;"
    type="button"
    data-bs-toggle="modal"
    data-bs-target="#modalSuporteWpp"
    title="Falar com o suporte via WhatsApp">
    <i class="text-white ri-whatsapp-line fs-28"></i>
</button>

<!-- MODAL DE SUPORTE -->
<div class="modal fade" id="modalSuporteWpp" tabindex="-1" aria-labelledby="modalSuporteWppLabel" aria-hidden="true">
  <div class="modal-dialog modal-dialog-centered" style="max-width: 450px;">
    <div class="modal-content border-0 shadow-lg rounded-4">
      <div class="modal-header bg-success text-white">
        <h5 class="modal-title" id="modalSuporteWppLabel">
          <i class="ri-customer-service-2-line me-1"></i> Falar com o Suporte
        </h5>
        <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Fechar"></button>
      </div>
      <div class="modal-body p-4">
        <p class="text-secondary mb-3">Descreva abaixo sua dúvida ou problema:</p>
        <textarea id="msgSuporte" class="form-control mb-3" rows="4"
                  placeholder="Exemplo: Estou com dificuldade para acessar o módulo de faturas..." required></textarea>
        <button id="btnEnviarWpp" class="btn btn-success w-100 text-white fw-semibold py-2">
          <i class="ri-whatsapp-line me-1"></i> Enviar mensagem
        </button>
        <div class="text-center mt-3">
          <small class="text-muted">
            Atendimento CMG — Segunda a Sexta, 08h às 18h
          </small>
        </div>
      </div>
    </div>
  </div>
</div>

<!-- SCRIPT -->
<script>
document.addEventListener('DOMContentLoaded', function () {
  const btnEnviar = document.getElementById('btnEnviarWpp');
  const inputMsg = document.getElementById('msgSuporte');

  btnEnviar.addEventListener('click', function () {
    const msg = encodeURIComponent(inputMsg.value.trim());
    if (!msg) {
      alert('Por favor, digite uma mensagem antes de enviar.');
      inputMsg.focus();
      return;
    }

    const telefone = '5588988006632'; // número do suporte CMG (sem + nem espaços)
    const url = `https://wa.me/${telefone}?text=${msg}`;
    window.open(url, '_blank');
  });
});
</script>

        <!-- End Theme Setting Area -->
     
        <!-- Link Of JS File -->
        <script src="assets/js/bootstrap.bundle.min.js"></script>
        <script src="assets/js/sidebar-menu.js"></script>
        <script src="assets/js/quill.min.js"></script>
        <script src="assets/js/data-table.js"></script>
        <script src="assets/js/prism.js"></script>
        <script src="assets/js/clipboard.min.js"></script>
        <script src="assets/js/simplebar.min.js"></script>
        <script src="assets/js/apexcharts.min.js"></script>
        <script src="assets/js/echarts.min.js"></script>
        <script src="assets/js/swiper-bundle.min.js"></script>
        <script src="assets/js/fullcalendar.main.js"></script>
        <script src="assets/js/jsvectormap.min.js"></script>
        <script src="assets/js/world-merc.js"></script>
        <script src="assets/js/custom/apexcharts.js"></script>
        <script src="assets/js/custom/echarts.js"></script>
        <script src="assets/js/custom/maps.js"></script>
        <script src="assets/js/custom/custom.js"></script>
    </body>
</html>
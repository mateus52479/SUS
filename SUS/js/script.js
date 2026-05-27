// ============================================================
// SCRIPT.JS - FUNCOES AVANCADAS - SUS AGENDAMENTO
// ============================================================
// Responsavel por:
// - Atualizacao AJAX da fila em tempo real
// - Pesquisa rapida de protocolos
// - Atualizacao automatica da pagina
// ============================================================

(function() {
  'use strict';

  // ============================================================
  // 1. ATUALIZACAO DA FILA VIA AJAX
  // ============================================================
  // Atualiza a posicao na fila sem recarregar a pagina
  function atualizarFila() {
    const filaContainer = document.querySelector('.queue-status-card');
    if (!filaContainer) return;

    // Coleta dados da pagina atual para requisicao AJAX
    const protocolo = document.querySelector('.status-protocolo');
    if (!protocolo) return;

    // Extrai numero do protocolo
    const textoProtocolo = protocolo.textContent.trim();
    const numeroProtocolo = textoProtocolo.replace('Protocolo: ', '');

    // Cria requisicao AJAX
    const xhr = new XMLHttpRequest();
    xhr.open('GET', 'php/api_fila.php?protocolo=' + encodeURIComponent(numeroProtocolo), true);
    xhr.setRequestHeader('X-Requested-With', 'XMLHttpRequest');

    xhr.onload = function() {
      if (xhr.status === 200) {
        try {
          const dados = JSON.parse(xhr.responseText);
          if (dados.erro) return;

          // Atualiza posicao se o elemento existir
          const posicaoEl = document.querySelector('.position-number');
          const pessoasFrenteEl = document.querySelectorAll('.qii-value');
          const progressFill = document.querySelector('.progress-fill');

          if (posicaoEl && dados.posicao) {
            posicaoEl.textContent = dados.posicao;
          }

          if (pessoasFrenteEl.length > 0 && dados.pessoas_frente !== undefined) {
            pessoasFrenteEl[0].textContent = dados.pessoas_frente;
          }

          if (pessoasFrenteEl.length > 1 && dados.estimativa) {
            pessoasFrenteEl[1].textContent = dados.estimativa + ' min';
          }

          // Atualiza barra de progresso
          if (progressFill && dados.total_fila > 0) {
            const percentual = Math.round((dados.pessoas_frente / dados.total_fila) * 100);
            progressFill.style.width = percentual + '%';
          }

          // Se o status mudou para 'em_atendimento', recarrega a pagina
          if (dados.status_fila === 'em_atendimento') {
            location.reload();
          }
        } catch (e) {
          // Ignora erros de parsing
        }
      }
    };

    xhr.send();
  }

  // Inicia atualizacao periodica da fila (a cada 30 segundos)
  setInterval(atualizarFila, 30000);

  // ============================================================
  // 2. PESQUISA RAPIDA DE PROTOCOLOS
  // ============================================================
  function initPesquisaProtocolo() {
    const searchInputs = document.querySelectorAll('.input-search');
    searchInputs.forEach(function(input) {
      input.addEventListener('keyup', function(event) {
        if (event.key === 'Enter') {
          this.closest('form')?.submit();
        }
      });
    });
  }

  initPesquisaProtocolo();

  // ============================================================
  // 3. ATUALIZACAO AUTOMATICA DA PAGINA (DASHBOARD)
  // ============================================================
  // Recarrega suavemente dados do dashboard a cada 60 segundos
  // para manter informacoes atualizadas
  var lastActivity = Date.now();

  document.addEventListener('click', function() {
    lastActivity = Date.now();
  });

  document.addEventListener('keydown', function() {
    lastActivity = Date.now();
  });

  setInterval(function() {
    // So recarrega se o usuario estiver inativo por 5 minutos
    // e estiver em uma pagina que precisa de atualizacao
    var inativo = (Date.now() - lastActivity) > 300000;
    var paginasQueAtualizam = ['dashboard.php', 'fila.php'];

    var paginaAtual = window.location.pathname.split('/').pop();
    if (inativo && paginasQueAtualizam.indexOf(paginaAtual) !== -1) {
      location.reload();
    }
  }, 60000);

  // ============================================================
  // 4. NOTIFICACOES - MARCAR COMO LIDA
  // ============================================================
  document.querySelectorAll('.notificacao-item.nao-lida').forEach(function(item) {
    item.addEventListener('click', function() {
      this.classList.remove('nao-lida');
      // Em producao, enviaria requisicao AJAX para marcar como lida
    });
  });

})();

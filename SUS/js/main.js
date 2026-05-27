// ============================================================
// JAVASCRIPT PRINCIPAL - SUS AGENDAMENTO
// ============================================================
// Responsavel por:
// - Menu lateral responsivo (toggle)
// - Modo escuro
// - Formatacao de CPF e telefone
// - Confirmacoes de acoes
// ============================================================

(function() {
  'use strict';

  // ============================================================
  // 1. MENU LATERAL RESPONSIVO
  // ============================================================
  const menuToggle = document.getElementById('menuToggle');
  const sidebar = document.getElementById('sidebar');

  if (menuToggle && sidebar) {
    menuToggle.addEventListener('click', function() {
      sidebar.classList.toggle('open');
    });

    // Fecha sidebar ao clicar fora (mobile)
    document.addEventListener('click', function(event) {
      const isMobile = window.innerWidth <= 768;
      if (isMobile && sidebar.classList.contains('open')) {
        if (!sidebar.contains(event.target) && !menuToggle.contains(event.target)) {
          sidebar.classList.remove('open');
        }
      }
    });
  }

  // ============================================================
  // 2. MODO ESCURO
  // ============================================================
  function initDarkMode() {
    const toggleBtn = document.createElement('button');
    toggleBtn.className = 'dark-mode-toggle';
    toggleBtn.innerHTML = '&#9790;';
    toggleBtn.setAttribute('aria-label', 'Alternar modo escuro');
    toggleBtn.setAttribute('title', 'Alternar modo escuro');
    document.body.appendChild(toggleBtn);

    // Verifica preferencia salva
    const darkMode = localStorage.getItem('sus-dark-mode');
    if (darkMode === 'enabled') {
      document.body.classList.add('dark-mode');
      toggleBtn.innerHTML = '&#9728;';
    }

    toggleBtn.addEventListener('click', function() {
      document.body.classList.toggle('dark-mode');
      const isDark = document.body.classList.contains('dark-mode');
      localStorage.setItem('sus-dark-mode', isDark ? 'enabled' : 'disabled');
      toggleBtn.innerHTML = isDark ? '&#9728;' : '&#9790;';
    });
  }

  // Inicializa modo escuro apos carregar a pagina
  if (document.readyState === 'complete') {
    initDarkMode();
  } else {
    window.addEventListener('load', initDarkMode);
  }

  // ============================================================
  // 3. MASCARA DE CPF
  // ============================================================
  function mascaraCPF(input) {
    if (!input) return;
    input.addEventListener('input', function() {
      let value = this.value.replace(/\D/g, '');
      if (value.length > 11) value = value.slice(0, 11);
      if (value.length > 9) {
        this.value = value.replace(/(\d{3})(\d{3})(\d{3})(\d{2})/, '$1.$2.$3-$4');
      } else if (value.length > 6) {
        this.value = value.replace(/(\d{3})(\d{3})(\d{1,3})/, '$1.$2.$3');
      } else if (value.length > 3) {
        this.value = value.replace(/(\d{3})(\d{1,3})/, '$1.$2');
      } else {
        this.value = value;
      }
    });
  }

  const cpfInput = document.getElementById('cpf');
  mascaraCPF(cpfInput);

  // ============================================================
  // 4. MASCARA DE TELEFONE
  // ============================================================
  function mascaraTelefone(input) {
    if (!input) return;
    input.addEventListener('input', function() {
      let value = this.value.replace(/\D/g, '');
      if (value.length > 11) value = value.slice(0, 11);
      if (value.length > 6) {
        this.value = value.replace(/(\d{2})(\d{5})(\d{4})/, '($1) $2-$3');
      } else if (value.length > 2) {
        this.value = value.replace(/(\d{2})(\d{1,4})/, '($1) $2');
      } else {
        this.value = value;
      }
    });
  }

  const telefoneInput = document.getElementById('telefone');
  mascaraTelefone(telefoneInput);

  // ============================================================
  // 5. CONFIRMACAO DE ACOES PERIGOSAS
  // ============================================================
  document.querySelectorAll('[data-confirm]').forEach(function(el) {
    el.addEventListener('click', function(event) {
      if (!confirm(this.getAttribute('data-confirm'))) {
        event.preventDefault();
      }
    });
  });

  // ============================================================
  // 6. AUTO-FECHAR ALERTAS
  // ============================================================
  document.querySelectorAll('.alert').forEach(function(alert) {
    setTimeout(function() {
      alert.style.opacity = '0';
      alert.style.transition = 'opacity 0.5s ease';
      setTimeout(function() {
        if (alert.parentNode) {
          alert.style.display = 'none';
        }
      }, 500);
    }, 8000);
  });

})();

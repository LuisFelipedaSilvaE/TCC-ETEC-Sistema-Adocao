document.addEventListener('DOMContentLoaded', () => {
  // Selecione os elementos do DOM
  const navMenu = document.querySelector('.nav-menu');
  const hamburgerMenu = document.querySelector('.hamburger-menu');

  // Adicione eventos aos elementos
  hamburgerMenu.addEventListener('click', () => {
      navMenu.classList.toggle('show');
  });

  // Função para abrir o mapa
  function openMap() {
      const endereco = document.getElementById('endereco').value;
      const url = `https://www.google.com/maps/search/?api=1&query=${encodeURIComponent(endereco)}`;
      
      // Abre o mapa em uma nova aba
      window.open(url, '_blank');

      // Aguarda 2 segundos e exibe o modal de confirmação
      setTimeout(() => {
          const confirmModal = document.getElementById('confirmModal');
          confirmModal.style.display = 'flex';

          // Adiciona os eventos aos botões do modal
          document.getElementById('confirmYes').onclick = function() {
              confirmModal.style.display = 'none';
              alert("Endereço confirmado! Você pode continuar com a adoção.");
          };

          document.getElementById('confirmNo').onclick = function() {
              confirmModal.style.display = 'none';
              alert("Por favor, ajuste o endereço antes de continuar.");
          };
      }, 2000);
  }

  // Expondo a função openMap globalmente para uso no HTML
  window.openMap = openMap;
});

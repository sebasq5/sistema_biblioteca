<!-- Public Footer (Tailwind) -->
<footer id="contacto" class="gradient-bg text-white py-12">
  <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
    <div class="grid md:grid-cols-4 gap-8">
      <!-- Logo and Description -->
      <div class="md:col-span-2">
        <div class="flex items-center space-x-3 mb-4">
          <div class="w-10 h-10 rounded-lg flex items-center justify-center" style="background-color:#FFCC00;">
            <svg class="w-6 h-6" style="color:#003366;" fill="currentColor" viewBox="0 0 24 24"><path d="M12 2L2 7v10c0 5.55 3.84 9.74 9 11 5.16-1.26 9-5.45 9-11V7l-10-5z"/></svg>
          </div>
          <div>
            <h3 class="text-xl font-bold">SRB</h3>
            <p class="text-sm text-blue-100">Sistema de Reservas</p>
          </div>
        </div>
        <p class="text-blue-100 mb-4">Facilitando el acceso a espacios de estudio para toda la comunidad universitaria.</p>
        <p id="university-name" class="font-semibold">PUCE-SA</p>
      </div>
      <!-- Quick Links -->
      <div>
        <h4 class="font-semibold mb-4">Enlaces rápidos</h4>
        <ul class="space-y-2">
          <li><a href="#inicio" class="text-blue-100 hover:text-white transition-colors">Inicio</a></li>
          <li><a href="#beneficios" class="text-blue-100 hover:text-white transition-colors">Beneficios</a></li>
          <li><a href="#como-funciona" class="text-blue-100 hover:text-white transition-colors">Cómo funciona</a></li>
        </ul>
      </div>
      <!-- Legal Links -->
      <div>
        <h4 class="font-semibold mb-4">Legal</h4>
        <ul class="space-y-2">
          <li><a href="#" class="text-blue-100 hover:text-white transition-colors">Privacidad</a></li>
          <li><a href="#" class="text-blue-100 hover:text-white transition-colors">Contacto</a></li>
          <li><a href="#" class="text-blue-100 hover:text-white transition-colors">Soporte</a></li>
        </ul>
      </div>
    </div>
    <div class="border-t border-blue-800 mt-8 pt-8 text-center">
      <p class="text-blue-100">© <?php echo date('Y'); ?> Sistema de Reserva de Cubículos. Todos los derechos reservados.</p>
    </div>
  </div>
</footer>

<script>
  // Smooth scrolling for navigation links
  document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
      const href = this.getAttribute('href');
      if (href && href.startsWith('#')) {
        e.preventDefault();
        const target = document.querySelector(href);
        if (target) target.scrollIntoView({ behavior: 'smooth', block: 'start' });
      }
    });
  });
</script>

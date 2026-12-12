<footer class="border-t border-base-300 bg-base-200 text-base-content">
  <div class="dui-footer mx-auto max-w-7xl px-6 py-12 sm:py-16 lg:px-8">
    <nav>
      <h6 class="dui-footer-title">Explorar</h6>
      <a href="{{ route('maps') }}" class="dui-link dui-link-hover">Mapa</a>
      <x-quick-search.visible>
        <a href="{{ route('quick-search.create') }}" class="dui-link dui-link-hover">Buscador</a>
      </x-quick-search.visible>
      <a href="{{ route('search-pets.index') }}" class="dui-link dui-link-hover">Filtros</a>
      <a href="{{ route('submissions.index') }}" class="dui-link dui-link-hover">Publicaciones</a>
      <a href="{{ route('blog.index') }}" class="dui-link dui-link-hover">Blog</a>
    </nav>

    <nav>
      <h6 class="dui-footer-title">Comunidad</h6>
      <a href="{{ route('gatherings.index') }}" class="dui-link dui-link-hover">Agrupaciones</a>
      <a href="{{ route('local-network.index') }}" class="dui-link dui-link-hover">Redes Locales</a>
      <a href="{{ route('search-walks.index') }}" class="dui-link dui-link-hover">Caminatas Solidarias</a>
      <a href="{{ route('testimonials.index') }}" class="dui-link dui-link-hover">Testimonios</a>
      <a href="{{ route('reunions.index') }}" class="dui-link dui-link-hover">Reencuentros</a>
      <a href="{{ route('meetups.index') }}" class="dui-link dui-link-hover">Charlas</a>
      <a href="{{ route('press') }}" class="dui-link dui-link-hover">Prensa</a>
      <a href="{{ route('how-it-works') }}" class="dui-link dui-link-hover">Cómo Funciona</a>
      <a href="{{ route('phone-reports.create') }}" class="dui-link dui-link-hover">Reportar teléfono sospechoso</a>
      <a href="{{ route('developers.agents') }}" class="dui-link dui-link-hover">Agentes de IA</a>
    </nav>

    <nav>
      <h6 class="dui-footer-title">Legal</h6>
      <a href="{{ route('terms') }}" target="_tos" class="dui-link dui-link-hover">Términos y Condiciones</a>
      <a href="{{ route('privacy') }}" target="_privacy" class="dui-link dui-link-hover">Política de Privacidad</a>
      <a href="{{ route('terms') }}#ley-14346" target="_tos" class="dui-link dui-link-hover">Ley 14.346 de protección animal</a>
    </nav>

    <nav>
      <h6 class="dui-footer-title">Sumate</h6>
      <a href="{{ config('donations.url') }}"
         target="_blank"
         rel="noopener noreferrer"
         class="dui-btn dui-btn-sm group gap-2 border-none bg-gradient-to-r from-pink-500 via-red-500 to-orange-500 text-white shadow-md transition-transform hover:scale-105 hover:from-pink-600 hover:via-red-600 hover:to-orange-600"
         aria-label="Cafecito">
        <svg class="h-5 w-5 animate-pulse" fill="currentColor" viewBox="0 0 20 20">
          <path fill-rule="evenodd" d="M3.172 5.172a4 4 0 015.656 0L10 6.343l1.172-1.171a4 4 0 115.656 5.656L10 17.657l-6.828-6.829a4 4 0 010-5.656z" clip-rule="evenodd"/>
        </svg>
        Apoyar con Cafecito
        <svg class="h-4 w-4 transition-transform group-hover:translate-x-1" fill="none" stroke="currentColor" viewBox="0 0 24 24">
          <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 7l5 5m0 0l-5 5m5-5H6"/>
        </svg>
      </a>
    </nav>
  </div>

  <div class="dui-footer dui-footer-center border-t border-base-300 px-6 py-6 text-sm text-base-content/70">
    <aside class="grid-flow-row gap-1">
      <p>&copy; {{ date('Y') }} Misión Mascota. Todos los derechos reservados.</p>
      <p class="text-xs text-base-content/50">Red de ayuda a mascotas perdidas y encontradas en Argentina</p>
      <p class="text-xs text-base-content/50"><x-legal.powered-by /></p>
    </aside>
  </div>
</footer>

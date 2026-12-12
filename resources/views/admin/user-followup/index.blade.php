@extends('layouts.admin')

@push('scripts')
<script @cspNonce type="text/javascript">
document.addEventListener('DOMContentLoaded', function () {
    var usersOptions = {
        valueNames: ['user-id', 'user-name', 'user-email', 'registered-at', 'last-seen', 'followup-sent']
    };
    var usersList = new window.List('users-table', usersOptions);

    usersList.sort('registered-at', { order: "asc" });

    window.showNotification = function(message, type = 'success') {
        const container = document.getElementById('notification-container');
        const notification = document.createElement('div');

        const bgColor = type === 'success'
            ? 'bg-green-50 dark:bg-green-900/20 border-green-200 dark:border-green-800'
            : 'bg-red-50 dark:bg-red-900/20 border-red-200 dark:border-red-800';
        const textColor = type === 'success'
            ? 'text-green-900 dark:text-green-200'
            : 'text-red-900 dark:text-red-200';
        const iconColor = type === 'success'
            ? 'text-green-600 dark:text-green-400'
            : 'text-red-600 dark:text-red-400';
        const iconPath = type === 'success'
            ? 'M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z'
            : 'M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z';

        notification.className = `mb-6 rounded-lg border p-4 ${bgColor}`;
        notification.innerHTML = `
            <div class="flex items-center gap-3">
                <svg class="w-6 h-6 ${iconColor}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="${iconPath}" />
                </svg>
                <p class="text-sm font-semibold ${textColor}">${message}</p>
            </div>
        `;

        container.innerHTML = '';
        container.appendChild(notification);

        setTimeout(() => {
            notification.style.transition = 'opacity 0.5s';
            notification.style.opacity = '0';
            setTimeout(() => notification.remove(), 500);
        }, 5000);
    };

    window.sendFollowupEmail = async function(userId, userName, force = false, buttonElement) {
        const message = force
            ? `Estás por FORZAR el envío del email de seguimiento para "${userName}". Esto ignorará las validaciones. ¿Continuar?`
            : `¿Enviar email de seguimiento a "${userName}"?`;

        if (!confirm(message)) {
            return;
        }

        const originalText = buttonElement.textContent;
        buttonElement.disabled = true;
        buttonElement.textContent = 'Enviando...';
        buttonElement.classList.add('opacity-50', 'cursor-not-allowed');

        try {
            const response = await fetch(`/admin/seguimiento-usuarios/${userId}/enviar`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').content,
                    'Accept': 'application/json'
                },
                body: JSON.stringify({ force: force })
            });

            const data = await response.json();

            if (data.success) {
                showNotification(data.message, 'success');

                const row = buttonElement.closest('tr');
                const followupCell = row.querySelector('.followup-sent');
                if (followupCell && data.data.sent_at) {
                    followupCell.innerHTML = `
                        <div class="flex flex-col">
                            <span class="inline-flex items-center rounded-full bg-green-100 dark:bg-green-900/30 px-2 py-1 text-xs font-medium text-green-700 dark:text-green-400">
                                Enviado
                            </span>
                            <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                                ${data.data.sent_at}
                            </span>
                        </div>
                    `;
                }

                buttonElement.textContent = 'Enviado';
            } else {
                showNotification(data.message, 'error');
                buttonElement.disabled = false;
                buttonElement.textContent = originalText;
                buttonElement.classList.remove('opacity-50', 'cursor-not-allowed');
            }
        } catch (error) {
            showNotification('Error al enviar el email: ' + error.message, 'error');
            buttonElement.disabled = false;
            buttonElement.textContent = originalText;
            buttonElement.classList.remove('opacity-50', 'cursor-not-allowed');
        }
    };
});
</script>
@endpush

@section('content')
<div class="bg-white dark:bg-gray-900 py-6 sm:py-8">
  <div class="mx-auto px-6 lg:px-8">
    <div class="mx-auto text-center mb-8">
      <h2 class="text-3xl font-bold tracking-tight text-gray-900 dark:text-white sm:text-4xl py-6">
        Seguimiento de Usuarios Inactivos
      </h2>
      <p class="text-md text-gray-600 dark:text-gray-400">
        Enviar emails de seguimiento a usuarios registrados sin reportes de mascotas
      </p>
    </div>

    {{-- Filter Buttons --}}
    <div class="mb-8 flex flex-wrap gap-3">
      <a href="{{ route('admin.user-followup.index', ['filter' => 'pending']) }}"
         class="rounded px-4 py-2 text-sm font-semibold shadow-sm {{ $filter === 'pending' ? 'bg-amber-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-white hover:bg-gray-300 dark:hover:bg-gray-600' }}">
        Pendientes de Envío
      </a>
      <a href="{{ route('admin.user-followup.index', ['filter' => 'sent']) }}"
         class="rounded px-4 py-2 text-sm font-semibold shadow-sm {{ $filter === 'sent' ? 'bg-green-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-white hover:bg-gray-300 dark:hover:bg-gray-600' }}">
        Emails Enviados
      </a>
      <a href="{{ route('admin.user-followup.index', ['filter' => 'bounced']) }}"
         class="rounded px-4 py-2 text-sm font-semibold shadow-sm {{ $filter === 'bounced' ? 'bg-red-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-white hover:bg-gray-300 dark:hover:bg-gray-600' }}">
        Emails Rebotados
      </a>
      <a href="{{ route('admin.user-followup.index', ['filter' => 'all']) }}"
         class="rounded px-4 py-2 text-sm font-semibold shadow-sm {{ $filter === 'all' ? 'bg-indigo-600 text-white' : 'bg-gray-200 dark:bg-gray-700 text-gray-900 dark:text-white hover:bg-gray-300 dark:hover:bg-gray-600' }}">
        Todos ({{ $users->total() }})
      </a>
    </div>

    {{-- Notification Container --}}
    <div id="notification-container"></div>

    {{-- Flash Messages --}}
    @if(session('success'))
    <div class="mb-6 rounded-lg bg-green-50 dark:bg-green-900/20 border border-green-200 dark:border-green-800 p-4">
      <div class="flex items-center gap-3">
        <svg class="w-6 h-6 text-green-600 dark:text-green-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
        </svg>
        <p class="text-sm font-semibold text-green-900 dark:text-green-200">{{ session('success') }}</p>
      </div>
    </div>
    @endif

    @if(session('error'))
    <div class="mb-6 rounded-lg bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-800 p-4">
      <div class="flex items-center gap-3">
        <svg class="w-6 h-6 text-red-600 dark:text-red-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
        </svg>
        <p class="text-sm font-semibold text-red-900 dark:text-red-200">{{ session('error') }}</p>
      </div>
    </div>
    @endif

    {{-- WhatsApp Warning --}}
    @unless($whatsappConfigured)
    <div class="mb-6 rounded-lg bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-800 p-4">
      <div class="flex items-start gap-3">
        <svg class="w-6 h-6 text-amber-600 dark:text-amber-400 flex-shrink-0 mt-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="M12 9v3.75m-9.303 3.376c-.866 1.5.217 3.374 1.948 3.374h14.71c1.73 0 2.813-1.874 1.948-3.374L13.949 3.378c-.866-1.5-3.032-1.5-3.898 0L2.697 16.126zM12 15.75h.007v.008H12v-.008z" />
        </svg>
        <div class="text-sm text-amber-800 dark:text-amber-300">
          <p class="font-semibold mb-1">WhatsApp no configurado</p>
          <p>Para enviar emails de seguimiento, necesitás configurar el número de WhatsApp de soporte. Agregá <code class="bg-amber-100 dark:bg-amber-800 px-1 rounded">BIZ_WHATSAPP_SUPPORT_PHONE=541155551234</code> al archivo .env</p>
        </div>
      </div>
    </div>
    @endunless

    {{-- Info Box --}}
    <div class="mb-8 rounded-lg bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 p-4">
      <div class="flex items-start gap-3">
        <svg class="w-6 h-6 text-blue-600 dark:text-blue-400 flex-shrink-0 mt-0.5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
          <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
        </svg>
        <div class="text-sm text-blue-800 dark:text-blue-300">
          <p class="font-semibold mb-2">Sobre este email de seguimiento:</p>
          <ul class="list-disc list-inside space-y-1">
            <li>Se muestra a usuarios verificados que no tienen ningún reporte (perdido, encontrado, avistado o avistamiento rápido)</li>
            <li>El email ofrece ayuda en caso de problemas al completar formularios</li>
            <li>Explica que para acceso a herramientas internas deben contactarse por WhatsApp</li>
            <li>Advierte que las cuentas sin actividad pueden ser bloqueadas para proteger la comunidad</li>
          </ul>
        </div>
      </div>
    </div>

    {{-- Table --}}
    <div id="users-table" class="mx-auto max-w-full overflow-x-auto">
      <input class="search bg-gray-50 dark:bg-gray-800 border-2 rounded border-gray-300 dark:border-gray-600 px-4 py-2 mb-4 font-bold text-xl text-gray-900 dark:text-white w-full" placeholder="Buscar en la tabla..." />

      <table class="min-w-full divide-y divide-gray-200 dark:divide-gray-700">
        <thead class="bg-gray-50 dark:bg-gray-800">
          <tr>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider sort" data-sort="user-id">ID</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider sort" data-sort="user-name">Nombre</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider sort" data-sort="user-email">Email</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider sort" data-sort="registered-at">Registrado</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider sort" data-sort="last-seen">Último acceso</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider sort" data-sort="followup-sent">Email Enviado</th>
            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 dark:text-gray-400 uppercase tracking-wider">Acciones</th>
          </tr>
        </thead>
        <tbody class="list bg-white dark:bg-gray-900 divide-y divide-gray-200 dark:divide-gray-700">
          @forelse($users as $user)
          @php
            $alreadySent = $user->followup_email_sent_at !== null;
            $bounced = $user->email_bounced_at !== null;
          @endphp
          <tr class="{{ $bounced ? 'bg-red-50 dark:bg-red-900/10' : '' }}">
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 user-id">
              {{ $user->id }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-900 dark:text-white user-name">
              {{ $user->name }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 user-email">
              <div class="flex flex-col">
                <span>{{ $user->email }}</span>
                @if($bounced)
                  <span class="text-xs text-red-500 dark:text-red-400 italic">(rebotado)</span>
                @endif
              </div>
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 registered-at" data-registered-at="{{ $user->created_at?->timestamp }}">
              {{ $user->created_at?->format('d/m/Y') ?? 'N/D' }}
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400 last-seen">
              @if($user->last_seen)
                {{ $user->last_seen->format('d/m/Y H:i') }}
              @else
                <span class="text-gray-400 dark:text-gray-500 italic">Nunca</span>
              @endif
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm followup-sent" data-followup-sent="{{ $user->followup_email_sent_at?->timestamp }}">
              @if($user->followup_email_sent_at)
                <div class="flex flex-col">
                  <span class="inline-flex items-center rounded-full bg-green-100 dark:bg-green-900/30 px-2 py-1 text-xs font-medium text-green-700 dark:text-green-400">
                    Enviado
                  </span>
                  <span class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                    {{ $user->followup_email_sent_at->format('d/m/Y H:i') }}
                  </span>
                </div>
              @else
                <span class="inline-flex items-center rounded-full bg-gray-100 dark:bg-gray-800 px-2 py-1 text-xs font-medium text-gray-600 dark:text-gray-400">
                  No enviado
                </span>
              @endif
            </td>
            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500 dark:text-gray-400">
              <div class="flex gap-2">
                @if($user->can_send_email && $whatsappConfigured)
                  <button
                    x-data @click="sendFollowupEmail({{ $user->id }}, @js($user->name), false, $el)"
                    class="dui-btn dui-btn-secondary dui-btn-xs"
                    {{ $alreadySent ? 'disabled title="Ya se envió un email"' : '' }}>
                    {{ $alreadySent ? 'Enviado' : 'Enviar' }}
                  </button>
                @endif

                @if(($alreadySent || $bounced) && $whatsappConfigured)
                  <button
                    x-data @click="sendFollowupEmail({{ $user->id }}, @js($user->name), true, $el)"
                    class="dui-btn dui-btn-warning dui-btn-xs">
                    Forzar envío
                  </button>
                @endif

                @unless($whatsappConfigured)
                  <span class="text-xs text-gray-400 dark:text-gray-500 italic">Configurar WhatsApp</span>
                @endunless
              </div>
            </td>
          </tr>
          @empty
          <tr>
            <td colspan="7" class="px-6 py-8 text-center text-gray-500 dark:text-gray-400">
              No se encontraron usuarios con los filtros seleccionados.
            </td>
          </tr>
          @endforelse
        </tbody>
      </table>
    </div>

    {{-- Pagination --}}
    <div class="mt-6">
      {{ $users->links() }}
    </div>
  </div>
</div>
@endsection

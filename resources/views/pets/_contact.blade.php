@push('head')
<style @cspNonce>
    .toggle-switch {
        appearance: none;
        width: 2rem;
        height: 1rem;
        background-color: #ccc;
        border-radius: 9999px;
        position: relative;
        outline: none;
        cursor: pointer;
        transition: background-color 0.2s;
    }

    .toggle-switch:checked {
        background-color: #4ade80; /* Tailwind green-400 */
    }

    .toggle-switch:before {
        content: "";
        width: 1rem;
        height: 1rem;
        background-color: white;
        border-radius: 50%;
        position: absolute;
        top: 0;
        left: 0;
        transform: translateX(0);
        transition: transform 0.2s;
    }

    .toggle-switch:checked:before {
        transform: translateX(1rem);
    }

    /* Blurred effect for hidden details */
    .blur {
        filter: blur(6px);
        transition: filter 0.3s ease;
    }

    /* Prevent text selection for protected data */
    .select-none {
        user-select: none;
        -webkit-user-select: none;
        -moz-user-select: none;
        -ms-user-select: none;
    }
</style>
@endpush

<div class="bg-white dark:bg-gray-800 shadow rounded-lg p-6 my-6">
    <h2 class="text-2xl font-bold mb-6 text-gray-900 dark:text-gray-100">Datos de Contacto</h2>

    <div class="flex items-center mb-4">
        <label for="toggle-contact" class="font-bold mr-2 text-gray-900 dark:text-gray-100">Mostrar Datos de Contacto:</label>
        <input type="checkbox" id="toggle-contact" class="toggle-switch">
    </div>

    <div class="mb-4 p-3 bg-gray-50 dark:bg-gray-700 rounded-lg border border-gray-200 dark:border-gray-600 inline-flex items-center space-x-2">
        <svg class="h-5 w-5 {{ $can_display ? 'text-green-500 dark:text-green-400' : 'text-yellow-500 dark:text-yellow-400' }}" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            @if($can_display)
                <path stroke-linecap="round" stroke-linejoin="round" d="M9 12.75L11.25 15 15 9.75M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            @else
                <path stroke-linecap="round" stroke-linejoin="round" d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z" />
            @endif
        </svg>
        <span class="text-sm font-semibold {{ $can_display ? 'text-green-700 dark:text-green-400' : 'text-yellow-700 dark:text-yellow-400' }}">
            Estado: <span id="contact-status">{{ $can_display ? 'Disponibles' : 'Protegidos' }}</span>
        </span>
    </div>

    <div id="contact-details" class="space-y-4">
        <div class="bg-gradient-to-r from-blue-50 to-indigo-50 dark:from-blue-950 dark:to-indigo-950 rounded-lg p-4 border-l-4 border-blue-500 dark:border-blue-400">
            <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400 font-semibold mb-1">Nombre</div>
            <div class="text-lg font-bold text-gray-800 dark:text-gray-200 break-words" id="contact-name">
                {{ $can_display ? ($contact->firstname ?? 'N/A') : Str::limit($contact->firstname ?? 'N/A', 3) }}
            </div>
        </div>

        <div class="bg-gradient-to-r from-green-50 to-emerald-50 dark:from-green-950 dark:to-emerald-950 rounded-lg p-4 border-l-4 border-green-500 dark:border-green-400">
            <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400 font-semibold mb-1">Teléfono</div>
            <div class="text-lg font-bold text-gray-800 dark:text-gray-200 break-all {{ $can_display ? '' : 'blur select-none' }}" id="contact-phone">
                {{ $can_display ? ($contact->mobile ?? 'No disponible') : 'TELEFONO_PROTEGIDO' }}
            </div>
        </div>

        <div class="bg-gradient-to-r from-purple-50 to-pink-50 dark:from-purple-950 dark:to-pink-950 rounded-lg p-4 border-l-4 border-purple-500 dark:border-purple-400">
            <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400 font-semibold mb-1">Email</div>
            <div class="text-lg font-bold text-gray-800 dark:text-gray-200 break-all {{ $can_display ? '' : 'blur select-none' }}" id="contact-email">
                {{ $can_display ? ($contact->email ?? 'No disponible') : 'EMAIL_PROTEGIDO' }}
            </div>
        </div>

        @if ($contact->instagram)
            <div class="bg-gradient-to-r from-fuchsia-50 to-rose-50 dark:from-fuchsia-950 dark:to-rose-950 rounded-lg p-4 border-l-4 border-fuchsia-500 dark:border-fuchsia-400">
                <div class="text-xs uppercase tracking-wide text-gray-500 dark:text-gray-400 font-semibold mb-1">Instagram</div>
                <div class="text-lg font-bold text-gray-800 dark:text-gray-200 break-all {{ $can_display ? '' : 'blur select-none' }}" id="contact-instagram">
                    @if ($can_display)
                        <a href="{{ $contact->getInstagramUrl() }}" target="_blank" rel="noopener noreferrer"
                           class="inline-flex items-center gap-2 text-fuchsia-700 dark:text-fuchsia-300 hover:underline">
                            <svg class="h-5 w-5 shrink-0" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16"><path d="M8 0C5.829 0 5.556.01 4.703.048 3.85.088 3.269.222 2.76.42a3.9 3.9 0 0 0-1.417.923A3.9 3.9 0 0 0 .42 2.76C.222 3.268.087 3.85.048 4.7.01 5.555 0 5.827 0 8.001c0 2.172.01 2.444.048 3.297.04.852.174 1.433.372 1.942.205.526.478.972.923 1.417.444.445.89.719 1.416.923.51.198 1.09.333 1.942.372C5.555 15.99 5.827 16 8 16s2.444-.01 3.298-.048c.851-.04 1.434-.174 1.943-.372a3.9 3.9 0 0 0 1.416-.923c.445-.445.718-.891.923-1.417.197-.509.332-1.09.372-1.942C15.99 10.445 16 10.173 16 8s-.01-2.445-.048-3.299c-.04-.851-.175-1.433-.372-1.941a3.9 3.9 0 0 0-.923-1.417A3.9 3.9 0 0 0 13.24.42c-.51-.198-1.092-.333-1.943-.372C10.443.01 10.172 0 7.998 0zm-.717 1.442h.718c2.136 0 2.389.007 3.232.046.78.035 1.204.166 1.486.275.373.145.64.319.92.599s.453.546.598.92c.11.281.24.705.275 1.485.039.843.047 1.096.047 3.231s-.008 2.389-.047 3.232c-.035.78-.166 1.203-.275 1.485a2.5 2.5 0 0 1-.599.919c-.28.28-.546.453-.92.598-.28.11-.704.24-1.485.276-.843.038-1.096.047-3.232.047s-2.39-.009-3.233-.047c-.78-.036-1.203-.166-1.485-.276a2.5 2.5 0 0 1-.92-.598 2.5 2.5 0 0 1-.6-.92c-.109-.281-.24-.705-.275-1.485-.038-.843-.046-1.096-.046-3.233s.008-2.388.046-3.231c.036-.78.166-1.204.276-1.486.145-.373.319-.64.599-.92s.546-.453.92-.598c.282-.11.705-.24 1.485-.276.738-.034 1.024-.044 2.515-.045zm4.988 1.328a.96.96 0 1 0 0 1.92.96.96 0 0 0 0-1.92m-4.27 1.122a4.109 4.109 0 1 0 0 8.217 4.109 4.109 0 0 0 0-8.217m0 1.441a2.667 2.667 0 1 1 0 5.334 2.667 2.667 0 0 1 0-5.334"/></svg>
                            <span>{{ '@'.$contact->instagram }}</span>
                        </a>
                    @else
                        INSTAGRAM_PROTEGIDO
                    @endif
                </div>
            </div>
        @endif
    </div>

    <div class="my-6">
        <button id="request-access" class="w-full bg-blue-600 dark:bg-blue-700 text-white font-semibold py-3 px-6 rounded-lg hover:bg-blue-700 dark:hover:bg-blue-600 transition duration-200 flex items-center justify-center space-x-2 shadow-md hover:shadow-lg">
            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                <path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" />
            </svg>
            <span>Ver Datos de Contacto</span>
        </button>
    </div>

    @auth
    <div class="space-y-3">
        <a href="{{ $whatsAppLink }}" class="w-full bg-emerald-600 text-white font-semibold py-3 px-6 rounded-lg hover:bg-emerald-700 transition duration-200 flex items-center justify-center space-x-2 shadow-md hover:shadow-lg">
            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
            </svg>
            <span>WhatsApp de Soporte</span>
        </a>

        <a href="{{ $whatsAppLinkExt }}" class="w-full bg-emerald-600 text-white font-semibold py-3 px-6 rounded-lg hover:bg-emerald-700 transition duration-200 flex items-center justify-center space-x-2 shadow-md hover:shadow-lg">
            <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 16 16">
                <path d="M13.601 2.326A7.85 7.85 0 0 0 7.994 0C3.627 0 .068 3.558.064 7.926c0 1.399.366 2.76 1.057 3.965L0 16l4.204-1.102a7.9 7.9 0 0 0 3.79.965h.004c4.368 0 7.926-3.558 7.93-7.93A7.9 7.9 0 0 0 13.6 2.326zM7.994 14.521a6.6 6.6 0 0 1-3.356-.92l-.24-.144-2.494.654.666-2.433-.156-.251a6.56 6.56 0 0 1-1.007-3.505c0-3.626 2.957-6.584 6.591-6.584a6.56 6.56 0 0 1 4.66 1.931 6.56 6.56 0 0 1 1.928 4.66c-.004 3.639-2.961 6.592-6.592 6.592m3.615-4.934c-.197-.099-1.17-.578-1.353-.646-.182-.065-.315-.099-.445.099-.133.197-.513.646-.627.775-.114.133-.232.148-.43.05-.197-.1-.836-.308-1.592-.985-.59-.525-.985-1.175-1.103-1.372-.114-.198-.011-.304.088-.403.087-.088.197-.232.296-.346.1-.114.133-.198.198-.33.065-.134.034-.248-.015-.347-.05-.099-.445-1.076-.612-1.47-.16-.389-.323-.335-.445-.34-.114-.007-.247-.007-.38-.007a.73.73 0 0 0-.529.247c-.182.198-.691.677-.691 1.654s.71 1.916.81 2.049c.098.133 1.394 2.132 3.383 2.992.47.205.84.326 1.129.418.475.152.904.129 1.246.08.38-.058 1.171-.48 1.338-.943.164-.464.164-.86.114-.943-.049-.084-.182-.133-.38-.232"/>
            </svg>
            <span>WhatsApp a Contacto</span>
        </a>
    </div>
    @endauth

    <div id="privacy-warning" class="rounded-lg bg-gradient-to-r from-yellow-50 to-amber-50 dark:from-yellow-950 dark:to-amber-950 border-l-4 border-yellow-400 dark:border-yellow-500 p-4 my-6 shadow-sm">
        <div class="flex items-start space-x-3">
            <div class="flex-shrink-0">
                <svg class="h-6 w-6 text-yellow-600 dark:text-yellow-400" viewBox="0 0 20 20" fill="currentColor">
                    <path fill-rule="evenodd" d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z" clip-rule="evenodd" />
                </svg>
            </div>
            <div class="flex-1 min-w-0">
                <h3 class="text-sm font-bold text-yellow-900 dark:text-yellow-200 mb-2">🔒 Privacidad y Seguridad</h3>
                <p class="text-sm text-yellow-800 dark:text-yellow-300 leading-relaxed">
                    Los datos de contacto están protegidos para la seguridad de las mascotas y sus familias. Solo las personas registradas pueden verlos. Si publicaste un aviso que coincide con esta mascota, te los mostramos con un clic.
                </p>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script @cspNonce>
document.addEventListener("DOMContentLoaded", function () {
    const toggle = document.getElementById("toggle-contact");
    const requestButton = document.getElementById("request-access");
    const nameField = document.getElementById("contact-name");
    const phoneField = document.getElementById("contact-phone");
    const emailField = document.getElementById("contact-email");
    const instagramField = document.getElementById("contact-instagram");
    const contactStatus = document.getElementById("contact-status");

    // The Instagram block is only rendered when the contact provided a handle
    const protectedFields = [phoneField, emailField, instagramField].filter(Boolean);

    // Toggle switch to show/hide details (blurring effect only)
    toggle.addEventListener("change", function () {
        protectedFields.forEach(function (field) {
            field.classList.toggle("blur");
            field.classList.toggle("select-none");
        });
    });

    // Fetch contact details on request
    requestButton.addEventListener("click", function () {
        // Show loading state
        requestButton.disabled = true;
        requestButton.innerHTML = '<svg class="animate-spin h-5 w-5 mx-auto" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path></svg>';

        fetch("{{ route('api.pet.contact.details', $pet) }}", {
            method: "POST",
            headers: {
                "X-Requested-With": "XMLHttpRequest",
                "Content-Type": "application/json",
                "X-CSRF-TOKEN": "{{ csrf_token() }}"
            },
            body: JSON.stringify({})
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Populate the contact details
                nameField.innerText = data.firstname;
                phoneField.innerText = data.mobile;
                emailField.innerText = data.email;

                if (instagramField && data.instagram) {
                    const link = document.createElement("a");
                    link.href = data.instagram_url;
                    link.target = "_blank";
                    link.rel = "noopener noreferrer";
                    link.className = "inline-flex items-center gap-2 text-fuchsia-700 dark:text-fuchsia-300 hover:underline";
                    link.innerText = "@" + data.instagram;
                    instagramField.replaceChildren(link);
                }

                contactStatus.innerText = "Disponibles";

                // Automatically enable toggle and reveal details
                toggle.checked = true;
                protectedFields.forEach(function (field) {
                    field.classList.remove("blur", "select-none");
                });

                // Show success message
                Swal.fire({
                    title: '¡Datos Revelados!',
                    text: 'Los datos de contacto ya están disponibles.',
                    icon: 'success',
                    confirmButtonText: 'Ok',
                    timer: 3000
                });
            } else {
                Swal.fire({
                    title: 'Sin Permisos',
                    text: 'No tenés permisos para acceder a los datos, por favor ponete en contacto con nosotros vía WhatsApp.',
                    icon: 'warning',
                    confirmButtonText: 'Ok'
                });
            }
        })
        .catch(error => {
            console.error("Error:", error);
            Swal.fire({
                title: 'Error',
                text: 'Hubo un problema al solicitar los datos. Por favor intentá de nuevo.',
                icon: 'error',
                confirmButtonText: 'Ok'
            });
        })
        .finally(() => {
            // Reset button state
            requestButton.disabled = false;
            requestButton.innerHTML = '<svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" d="M15 9h3.75M15 12h3.75M15 15h3.75M4.5 19.5h15a2.25 2.25 0 0 0 2.25-2.25V6.75A2.25 2.25 0 0 0 19.5 4.5h-15a2.25 2.25 0 0 0-2.25 2.25v10.5A2.25 2.25 0 0 0 4.5 19.5Zm6-10.125a1.875 1.875 0 1 1-3.75 0 1.875 1.875 0 0 1 3.75 0Zm1.294 6.336a6.721 6.721 0 0 1-3.17.789 6.721 6.721 0 0 1-3.168-.789 3.376 3.376 0 0 1 6.338 0Z" /></svg><span>Ver Datos de Contacto</span>';
        });
    });

    toggle.checked = {{ $can_display ? 'true' : 'false' }};

    // Ensure class states match the toggle status
    protectedFields.forEach(function (field) {
        if (toggle.checked) {
            field.classList.remove("blur", "select-none");
        } else {
            field.classList.add("blur", "select-none");
        }
    });
});
</script>
@endpush

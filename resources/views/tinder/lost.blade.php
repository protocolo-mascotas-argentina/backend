@extends('layouts.landing')

@section('content')
<div class="container mx-auto p-4">
    <h1 class="text-xl font-bold mb-4">Mascotas Perdidas</h1>

    <!-- Species Selector -->
    <label for="pet_species" class="block text-sm font-medium text-gray-700">Selecciona una especie:</label>
    <select id="pet_species" class="block w-full p-2 border rounded-md mb-4">
        <option value="{{ \App\Utils\Enums\Species::ANY->value }}">(Indistinto)</option>
        <option value="{{ \App\Utils\Enums\Species::DOG->value }}">Caninos</option>
        <option value="{{ \App\Utils\Enums\Species::CAT->value }}">Felinos</option>
    </select>

    <!-- Tinder Card Container -->
    <div id="pet-container" class="relative w-full max-w-lg mx-auto h-[500px] flex items-center justify-center">
        <!-- Pets will be dynamically inserted here -->
    </div>

    <!-- Action Buttons -->
    <div class="flex justify-center space-x-6 mt-6">
        <button id="no-btn" class="px-6 py-3 bg-red-100 text-red-800 rounded-md">❌ Ignorar</button>
        <button id="yes-btn" class="px-6 py-3 bg-green-100 text-green-800 rounded-md">✅ Guardar</button>
    </div>

    <!-- Reset Buttons -->
    <div class="flex justify-center space-x-4 mt-6">
        <button id="reset-liked" class="px-4 py-2 bg-gray-600 text-white rounded-md">🔄 Reiniciar Guardados</button>
        <button id="reset-ignored" class="px-4 py-2 bg-gray-600 text-white rounded-md">🔄 Reiniciar Ignorados</button>
    </div>

    <!-- Liked Pets Drawer Trigger -->
    <div class="text-center mt-6">
        <button id="view-liked-btn" class="px-6 py-3 bg-blue-500 text-white rounded-md">❤️ Ver Guardados</button>
    </div>
</div>

<!-- Liked Pets Drawer -->
<div id="liked-drawer" class="fixed bottom-0 left-0 w-full bg-white shadow-lg transition-transform transform translate-y-full">
    <div class="p-4 flex justify-between items-center">
        <h2 class="text-lg font-bold">Mascotas Guardadas</h2>
        <button id="close-drawer" class="text-gray-600 text-lg">✖</button>
    </div>
    <div id="liked-pets-list" class="flex overflow-x-auto space-x-4 p-4">
        <!-- Liked pets will be added here -->
    </div>
</div>

<div id="fullscreen-modal" class="fixed inset-0 bg-black bg-opacity-90 flex justify-center items-center hidden">
    <img id="fullscreen-img" class="max-w-full max-h-full rounded-lg">
    <button id="close-fullscreen" class="absolute top-4 right-4 text-white text-3xl">&times;</button>
</div>

<script @cspNonce>
document.addEventListener("DOMContentLoaded", function () {
    let currentPage = 1;
    const pageSize = 20;
    let petQueue = [];
    const petContainer = document.getElementById("pet-container");
    const petSpeciesDropdown = document.getElementById("pet_species");
    const noButton = document.getElementById("no-btn");
    const yesButton = document.getElementById("yes-btn");
    const resetLikedButton = document.getElementById("reset-liked");
    const resetIgnoredButton = document.getElementById("reset-ignored");
    const viewLikedButton = document.getElementById("view-liked-btn");
    const likedDrawer = document.getElementById("liked-drawer");
    const likedPetsList = document.getElementById("liked-pets-list");
    const closeDrawer = document.getElementById("close-drawer");
    const xsrfToken = document.querySelector("meta[name='csrf-token']").content;

    let seenPets = JSON.parse(localStorage.getItem("seenPets")) || [];
    let likedPets = JSON.parse(localStorage.getItem("likedPets")) || [];

    async function fetchPets() {
        const petSpecies = petSpeciesDropdown.value;

        try {
            const response = await fetch(`/api/tinder/lost?page=${currentPage}&page_size=${pageSize}&pet_species=${petSpecies}`, {
                method: "GET",
                headers: {
                    "Accept": "application/json",
                    "X-CSRF-TOKEN": xsrfToken
                }
            });

            const data = await response.json();

            if (data.success && data.pets.length > 0) {
                petQueue = [...petQueue, ...data.pets.filter(pet => !seenPets.includes(pet.id))]; // ✅ Append to queue
                currentPage++; // ✅ Move to the next page
                renderNextPet();
            } else {
                document.getElementById("no-more-pets").classList.remove("hidden");
            }
        } catch (error) {
            console.error("Error fetching pets:", error);
        }
    }

    function renderNextPet() {
        if (petQueue.length === 0) {
            fetchPets(); // ✅ Fetch new pets if queue is empty
            return;
        }

        const pet = petQueue.shift(); // ✅ Get the next pet

        if (!pet) {
            fetchPets(); // ✅ Ensure it keeps fetching when all items are seen
            return;
        }

        petContainer.innerHTML = ""; // ✅ Clear previous pet

        let petCard = document.createElement("div");
        petCard.className = "absolute w-full max-w-sm bg-white p-4 shadow-lg rounded-lg transform transition-all duration-500";
        petCard.setAttribute("data-id", pet.id);
        petCard.innerHTML = `
            <img src="${pet.picture}" alt="${pet.name}" class="w-full h-60 object-cover rounded-md cursor-pointer" id="pet-fullscreen">
            <h2 class="text-lg font-semibold mt-2">${pet.name}</h2>
            <p>${pet.details}</p>
            <p class="text-sm text-gray-500">${pet.area} - Perdido hace ${pet.runtime} días</p>
            <a href="${pet.link}" class="text-blue-500 underline mt-2 block">Ver más</a>
        `;

        petContainer.appendChild(petCard);

        // ✅ Open image fullscreen when clicked
        document.getElementById("pet-fullscreen").addEventListener("click", () => {
            openFullscreen(pet.picture);
        });

        let startX = 0;

        petCard.addEventListener("touchstart", (e) => {
            startX = e.touches[0].clientX;
        });

        petCard.addEventListener("touchmove", (e) => {
            let moveX = e.touches[0].clientX - startX;
            petCard.style.transform = `translateX(${moveX}px) rotate(${moveX / 10}deg)`;
        });

        petCard.addEventListener("touchend", (e) => {
            let endX = e.changedTouches[0].clientX;
            let difference = endX - startX;

            if (difference > 100) {
                saveLikedPet(pet);
                animateAndRemoveCard(petCard, "right");
            } else if (difference < -100) {
                saveSeenPet(pet.id);
                animateAndRemoveCard(petCard, "left");
            } else {
                petCard.style.transform = "translateX(0) rotate(0)";
            }
        });

        noButton.onclick = () => {
            saveSeenPet(pet.id);
            animateAndRemoveCard(petCard, "left");
        };

        yesButton.onclick = () => {
            saveLikedPet(pet);
            animateAndRemoveCard(petCard, "right");
        };

        document.onkeydown = (e) => {
            if (e.key === "ArrowRight") {
                saveLikedPet(pet);
                animateAndRemoveCard(petCard, "right");
            } else if (e.key === "ArrowLeft") {
                saveSeenPet(pet.id);
                animateAndRemoveCard(petCard, "left");
            }
        };
    }

    function animateAndRemoveCard(card, direction) {
        card.style.transition = "transform 0.5s ease-out";
        card.style.transform = direction === "right" ? "translateX(500px)" : "translateX(-500px)";
        setTimeout(() => {
            card.remove();
            renderNextPet();
        }, 300);
    }

    function saveSeenPet(petId) {
        seenPets.push(petId);
        localStorage.setItem("seenPets", JSON.stringify(seenPets));
    }

    function saveLikedPet(pet) {
        likedPets.push(pet);
        localStorage.setItem("likedPets", JSON.stringify(likedPets));
    }

    viewLikedButton.onclick = () => {
        likedPetsList.innerHTML = "";

        if (likedPets.length === 0) {
            likedPetsList.innerHTML = "<p class='text-gray-500 p-4'>No has guardado ninguna mascota aún.</p>";
        } else {
            likedPets.forEach(pet => {
                let petCard = document.createElement("div");
                petCard.className = "bg-white p-4 shadow-lg rounded-lg min-w-[250px]";
                petCard.innerHTML = `
                    <img src="${pet.picture}" alt="${pet.name}" class="w-full h-40 object-cover rounded-md">
                    <h2 class="text-lg font-semibold mt-2">${pet.name}</h2>
                    <p>${pet.details}</p>
                    <p class="text-sm text-gray-500">${pet.area} - Perdida hace ${pet.runtime} días</p>
                    <a href="${pet.link}" class="text-blue-500 underline mt-2 block">Ver más</a>
                `;
                likedPetsList.appendChild(petCard);
            });
        }

        likedDrawer.classList.remove("translate-y-full");
    };

    closeDrawer.onclick = () => {
        likedDrawer.classList.add("translate-y-full");
    };

    resetLikedButton.onclick = () => {
        likedPets = [];
        localStorage.setItem("likedPets", JSON.stringify(likedPets));
        Swal.fire({
            title: 'Reiniciada',
            text: 'Lista de guardados reiniciada.',
            icon: 'success'
        });
    };

    resetIgnoredButton.onclick = () => {
        seenPets = [];
        localStorage.setItem("seenPets", JSON.stringify(seenPets));
        Swal.fire({
            title: 'Reiniciada',
            text: 'Lista de ignorados reiniciada.',
            icon: 'success'
        });
    };

    petSpeciesDropdown.addEventListener("change", () => {
        currentPage = 1;
        petQueue = [];
        seenPets = [];
        localStorage.setItem("seenPets", JSON.stringify(seenPets));
        fetchPets();
    });

    function openFullscreen(imageUrl) {
        document.getElementById("fullscreen-img").src = imageUrl;
        document.getElementById("fullscreen-modal").classList.remove("hidden");
    }

    // ✅ Close modal when clicking the close button
    document.getElementById("close-fullscreen").addEventListener("click", () => {
        document.getElementById("fullscreen-modal").classList.add("hidden");
    });

    // ✅ Close modal when tapping anywhere outside the image
    document.getElementById("fullscreen-modal").addEventListener("click", (e) => {
        if (e.target === document.getElementById("fullscreen-modal")) {
            document.getElementById("fullscreen-modal").classList.add("hidden");
        }
    });

    fetchPets();
});
</script>
@endsection

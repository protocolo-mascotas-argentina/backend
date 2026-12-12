import Alpine from 'alpinejs';

/**
 * Pet Browsing History Manager
 * Tracks visited pet posts in localStorage
 */
export default function initPetHistory() {
    Alpine.store('petHistory', {
        visits: [],
        maxVisits: 100,
        storageKey: 'misionmascota_pet_history',

        init() {
            this.loadFromStorage();
        },

        /**
         * Load visits from localStorage
         */
        loadFromStorage() {
            try {
                const stored = localStorage.getItem(this.storageKey);
                if (stored) {
                    this.visits = JSON.parse(stored);
                }
            } catch (error) {
                console.error('Error loading pet history:', error);
                this.visits = [];
            }
        },

        /**
         * Save visits to localStorage
         */
        saveToStorage() {
            try {
                localStorage.setItem(this.storageKey, JSON.stringify(this.visits));
            } catch (error) {
                console.error('Error saving pet history:', error);
            }
        },

        /**
         * Add or update a pet visit
         * @param {Object} pet - Pet data {id, type, title, thumbnail, location}
         */
        addVisit(pet) {
            if (!pet.id || !pet.type) {
                console.error('Invalid pet data for history:', pet);
                return;
            }

            const now = new Date().toISOString();

            // Find existing visit
            const existingIndex = this.visits.findIndex(
                v => v.id === pet.id && v.type === pet.type
            );

            if (existingIndex !== -1) {
                // Bubble up: move to top
                const existing = this.visits.splice(existingIndex, 1)[0];
                existing.visitedAt = now;
                existing.visitCount = (existing.visitCount || 1) + 1;
                // Update other fields that might have changed
                existing.title = pet.title || existing.title;
                existing.thumbnail = pet.thumbnail || existing.thumbnail;
                existing.location = pet.location || existing.location;
                this.visits.unshift(existing);
            } else {
                // Add new visit at the beginning
                this.visits.unshift({
                    id: pet.id,
                    type: pet.type, // 'lost' or 'found'
                    title: pet.title,
                    thumbnail: pet.thumbnail,
                    location: pet.location,
                    visitedAt: now,
                    visitCount: 1
                });
            }

            // Limit storage size
            if (this.visits.length > this.maxVisits) {
                this.visits = this.visits.slice(0, this.maxVisits);
            }

            this.saveToStorage();
        },

        /**
         * Check if a pet has been visited
         * @param {number} id - Pet ID
         * @param {string} type - 'lost' or 'found'
         * @returns {boolean}
         */
        isVisited(id, type) {
            return this.visits.some(v => v.id === id && v.type === type);
        },

        /**
         * Get visit info for a specific pet
         * @param {number} id - Pet ID
         * @param {string} type - 'lost' or 'found'
         * @returns {Object|null}
         */
        getVisit(id, type) {
            return this.visits.find(v => v.id === id && v.type === type) || null;
        },

        /**
         * Get all visits
         * @returns {Array}
         */
        getAllVisits() {
            return this.visits;
        },

        /**
         * Clear all history
         */
        clearHistory() {
            this.visits = [];
            this.saveToStorage();
        },

        /**
         * Remove a specific visit
         * @param {number} id - Pet ID
         * @param {string} type - 'lost' or 'found'
         */
        removeVisit(id, type) {
            this.visits = this.visits.filter(v => !(v.id === id && v.type === type));
            this.saveToStorage();
        },

        /**
         * Format last visit date for display
         * @param {number} id - Pet ID
         * @param {string} type - 'lost' or 'found'
         * @returns {string}
         */
        getLastVisitFormatted(id, type) {
            const visit = this.getVisit(id, type);
            if (!visit) return '';

            const date = new Date(visit.visitedAt);
            const now = new Date();
            const diffMs = now - date;
            const diffHours = Math.floor(diffMs / (1000 * 60 * 60));
            const diffDays = Math.floor(diffMs / (1000 * 60 * 60 * 24));

            if (diffHours < 1) {
                return 'Hace unos minutos';
            } else if (diffHours < 24) {
                return `Hace ${diffHours} hora${diffHours > 1 ? 's' : ''}`;
            } else if (diffDays === 1) {
                return 'Ayer';
            } else if (diffDays < 7) {
                return `Hace ${diffDays} días`;
            } else {
                return date.toLocaleDateString('es-AR', {
                    day: 'numeric',
                    month: 'short',
                    year: date.getFullYear() !== now.getFullYear() ? 'numeric' : undefined
                });
            }
        }
    });

    // Initialize the store
    Alpine.store('petHistory').init();
}

<script>
    /**
     * Filtre les divisions en fonction du pays sélectionné.
     *
     * - Au chargement : aucune division affichée tant qu'aucun pays n'est choisi.
     * - Au changement de pays : affiche uniquement les divisions de dernier niveau.
     *
     * Le <select> division est exclu de custom.js (attribut data-no-choices) :
     * c'est donc ce script qui gère lui-même l'unique instance Choices.js, en la
     * détruisant puis en la recréant à chaque reconstruction (recherche conservée).
     */
    document.addEventListener('DOMContentLoaded', function () {
        var countrySelect  = document.getElementById('country_id');
        var divisionSelect = document.getElementById('division_id');
        if (!countrySelect || !divisionSelect) return;

        var divisions = [];
        try {
            divisions = JSON.parse(divisionSelect.getAttribute('data-divisions') || '[]');
        } catch (e) {
            divisions = [];
        }

        var choicesInstance = null;

        // Mémorise la division pré-sélectionnée par le serveur (vue edit).
        var preselectedDivisionId = divisionSelect.value || '';

        function destroyChoices() {
            if (choicesInstance) {
                try { choicesInstance.destroy(); } catch (e) {}
                choicesInstance = null;
            }
        }

        function rebuildDivisions() {
            var countryId = countrySelect.value;

            // Détruit l'instance Choices existante (nettoie son wrapper DOM).
            destroyChoices();

            // Reconstruit le <select> natif.
            divisionSelect.innerHTML = '';

            var placeholderOption = document.createElement('option');
            placeholderOption.value = '';
            placeholderOption.textContent = 'Sélectionner une division';
            divisionSelect.appendChild(placeholderOption);

            if (countryId !== '') {
                divisions.forEach(function (division) {
                    if (String(division.country) === String(countryId)) {
                        var option = document.createElement('option');
                        option.value = division.id;
                        option.textContent = division.name;
                        // Restaure la présélection si elle appartient à ce pays.
                        if (String(division.id) === String(preselectedDivisionId)) {
                            option.selected = true;
                        }
                        divisionSelect.appendChild(option);
                    }
                });
            }

            // (Re)initialise Choices.js avec la nouvelle liste (recherche active).
            if (typeof Choices !== 'undefined') {
                choicesInstance = new Choices(divisionSelect, {
                    searchEnabled: true,
                    searchPlaceholderValue: 'Rechercher une option…',
                    noResultsText: 'Aucune option trouvée',
                    itemSelectText: 'Sélectionner',
                    shouldSort: false,
                    removeItemButton: divisionSelect.multiple,
                });
            }
        }

        countrySelect.addEventListener('change', rebuildDivisions);
        rebuildDivisions();
    });
</script>
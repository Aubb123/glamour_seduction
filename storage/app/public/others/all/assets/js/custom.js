// ═══════════════════════════════════════════════════════════════
// CUSTOM JS — Scripts personnalisés du projet (dev aubanel)
// Ce fichier est chargé globalement dans _end.blade.php,
// APRÈS app.js (qui contient Choices.js).
// ═══════════════════════════════════════════════════════════════

document.addEventListener("DOMContentLoaded", function () {

    // ---------------------------------------------------------------
    // ACTIVATION AUTOMATIQUE D'UN ONGLET BOOTSTRAP SELON LE #HASH
    // (déplacé depuis _end.blade.php)
    // ---------------------------------------------------------------
    (function () {
        function activateTabFromHash() {
            if (!window.location.hash || !window.bootstrap || !window.bootstrap.Tab) {
                return;
            }

            var tabLink = Array.from(document.querySelectorAll('[data-bs-toggle="tab"]'))
                .find(function (link) {
                    return link.hash === window.location.hash;
                });

            if (tabLink) {
                window.bootstrap.Tab.getOrCreateInstance(tabLink).show();
            }
        }

        if (document.readyState === "loading") {
            document.addEventListener("DOMContentLoaded", activateTabFromHash, { once: true });
        } else {
            activateTabFromHash();
        }

        window.addEventListener("hashchange", activateTabFromHash);
    })();

    // ---------------------------------------------------------------
    // CHOICES.JS — Ajoute un champ de recherche sur tous les <select>
    // ---------------------------------------------------------------
    // Le thème Larkon initialise automatiquement tout <select> portant
    // l'attribut "data-choices". On l'ajoute donc à tous les selects
    // Bootstrap (.form-select) qui ne l'ont pas déjà.
    //
    // Exclusions possibles : ajouter l'attribut "data-no-choices"
    // sur un <select> pour qu'il garde son comportement natif.
    // ---------------------------------------------------------------
    if (typeof Choices === "undefined") {
        console.warn("[custom.js] Choices.js introuvable — recherche sur les selects désactivée.");
        return;
    }

    var selects = document.querySelectorAll("select.form-select:not([data-choices])");

    selects.forEach(function (select) {
        // Respecte une éventuelle exclusion explicite
        if (select.hasAttribute("data-no-choices")) {
            return;
        }

        // Marqueur pour éviter une double initialisation
        select.setAttribute("data-choices", "");

        // Active la recherche (même pour 2 options)
        select.setAttribute("data-choices-search-true", "");

        // Initialise l'instance Choices.js
        new Choices(select, {
            searchEnabled: true,
            searchPlaceholderValue: "Rechercher une option…",
            noResultsText: "Aucune option trouvée",
            itemSelectText: "Sélectionner",
            shouldSort: false,
            removeItemButton: select.multiple,
        });
    });

});
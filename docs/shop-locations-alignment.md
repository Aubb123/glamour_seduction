# Alignement — Emplacements par Boutique (`product_shop_locations`) sur la référence Entrepôt

> Référence : `product_warehouse_locations` (voir `docs/warehouse-locations-analysis.md`).
> Ce document compare couche par couche et classe chaque différence.

## 1. Fichiers boutique-emplacements lus

**Migrations**
- `database/migrations/2026_11_29_000001_create_product_shop_locations_table.php`
- `database/migrations/2026_11_29_000002_create_product_shop_location_translations_table.php`

**Modèles** : `app/Models/ProductShopLocation.php`, `app/Models/ProductShopLocationTranslation.php`
**Enums** : `app/Enums/Products/ShopLocations/ProductShopLocationType.php`, `ProductShopLocationStatus.php`
**Contrôleurs** : `app/Http/Controllers/V1/ProductShopLocationController.php`, `ProductShopLocationTranslationController.php`
**Services** : `app/Services/V1/Controllers/ProductShopLocationService.php`, `ProductShopLocationTranslationService.php`
**Form Requests** : `app/Http/Requests/V1/Products/ShopLocations/StoreProductShopLocationRequest.php`, `UpdateProductShopLocationRequest.php`
**Routes** : `routes/web.php` (lignes 554, 598-619)
**Vues** : `resources/views/v1/backend/pages/products/shop-locations/{index,create,edit,show,trashed}.blade.php` + `partials/{_index-table,_show-start,_show-navigation,_show-end,_trashed-table-translations}.blade.php` + `translations/trashed.blade.php` + `others/{audits,activity-logs}.blade.php`
**Traductions** : `lang/{fr,en}/v1/backend/views/pages/products/shop-locations/messages/shop-locations-messages-{controller,service,validation}.php`
**Factories** : `ProductShopLocationFactory.php`, `ProductShopLocationTranslationFactory.php` (vides)
**Seeders** : `ProductShopLocationSeeder.php`, `ProductShopLocationTranslationSeeder.php` (vide)
**Permissions** : `database/seeders/PermissionSeeder.php` (lignes 67-68)
**Sidebar** : `app/Helpers/Web/Backend/BackendHelper.php` (ligne 585)
**Tests** : `tests/Feature/ProductShopLocationsTest.php`

## 2. Tableau comparatif (catégories)

| Couche | Élément | Différence | Catégorie |
|---|---|---|---|
| Migration | Table `product_shop_locations` | Identique (shop_id au lieu de warehouse_id, index `psl_*`) | ✅ Aligné / 1 (spécifique) |
| Migration | Table traductions | Identique (`psl_translations_*`) | ✅ Aligné |
| Modèle | `ProductShopLocation` | Identique (relations shop/parent/children, `$dependentRelations=['children']`) | ✅ Aligné |
| Modèle | `ProductShopLocationTranslation` | Identique | ✅ Aligné |
| Enums | Type / Status | Identiques (mêmes cases, labels, badgeClass) | ✅ Aligné |
| Contrôleur | `ProductShopLocationController` | Identique modulo Warehouse→Shop (15 actions) | ✅ Aligné |
| Contrôleur | `ProductShopLocationTranslationController` | Identique (4 actions) | ✅ Aligné |
| Service | `ProductShopLocationService` | Identique modulo Warehouse→Shop | ✅ Aligné |
| Service | `ProductShopLocationTranslationService` | Identique | ✅ Aligné |
| Requests | Store/Update | Identiques (shop_id, `unique_in_shop`, `max_product_shop_notes_length`) | ✅ Aligné |
| Routes | CRUD + traductions | Identiques (`backend.product-shop-locations.*`) | ✅ Aligné |
| Vues | index/create/edit/show/trashed/partials | Identiques | ✅ Aligné |
| Vues | `_index-table` libellés | Boutique utilise du texte brut FR au lieu de `__()` (warehouse) | **2. Écart à corriger** (cosmétique) |
| Traductions controller | Clés | Complètes fr+en | ✅ Aligné |
| Traductions service | Clés | **Clés mortes** `default.*`, `update.default_*`, `change_status.*` (non référencées) | **2. Écart à corriger** (nettoyage) |
| Traductions validation | Clés | Complètes fr+en | ✅ Aligné |
| Permissions | `product-shop-locations` / traductions | Identique entrepôt | ✅ Aligné |
| Menu | Section « Boutique » → Emplacements | Présent | ✅ Aligné |
| Seeders/Factories | Présents | Idem (factories vides) | ✅ Aligné |
| Tests | Couverture | **Boutique ~7 tests vs entrepôt ~30** (manque unicité sort_order par boutique, parent/cycle, immuabilité, activation, RBAC complet, pas de clé brute) | **2. Écart à corriger** |
| Service (best practice) | Commentaires | Boutique commente davantage (ex. `activate`/`deactivate`) | **3. Amélioration entrepôt** (signale seulement) |

## 3. Plan d'alignement ordonné

1. **Vues** — `_index-table.blade.php` : remplacer les libellés en dur FR par `__()` (cohérence i18n). Risque : nul.
2. **Traductions service** — supprimer les clés mortes `default.*`, `update.default_*`, `change_status.*` (fr+en). Risque : nul (non référencées).
3. **Tests** — enrichir `ProductShopLocationsTest.php` pour couvrir : unicité sort_order par boutique, parent même boutique/corbeille/cycle, immuabilité code+boutique, activation/désactivation, suppression active/enfants, RBAC complet, absence de clé brute. Risque : nul (tests uniquement).

## 4. Fichiers modifiés/créés

- `resources/views/v1/backend/pages/products/shop-locations/partials/_index-table.blade.php` (i18n)
- `lang/fr/.../shop-locations-messages-service.php` (nettoyage clés mortes)
- `lang/en/.../shop-locations-messages-service.php` (nettoyage clés mortes)
- `tests/Feature/ProductShopLocationsTest.php` (enrichissement)

## 5. Migrations à exécuter

**Aucune.** Le schéma boutique est déjà identique à l'entrepôt (mêmes colonnes, index, uniques, FK). Aucun changement de schéma requis.

## 6. Différences conservées (spécifiques légitimes)

- `shop_id` au lieu de `warehouse_id` (FK vers `product_shops`).
- Index `psl_*` au lieu de `pwl_*`.
- Clés de traduction `unique_in_shop` / `same_shop` au lieu de `unique_in_warehouse` / `same_warehouse`.
- Réutilisation du setting `max_product_warehouse_location_parent_depth` (partagé, pas de doublon `max_product_shop_location_parent_depth`).

## 7. Points nécessitant ta décision

- **Aucun bloquant.** Le seul point optionnel : faut-il créer un setting dédié `max_product_shop_location_parent_depth` (au lieu de réutiliser celui de l'entrepôt) ? Par défaut je conserve la réutilisation (catégorie 1).

## 8. Checklist de tests manuels

- [ ] Création d'un emplacement (fr+en) → redirection show + flash succès
- [ ] Modification (code/boutique immuables, parent, type, sort_order, notes, traductions)
- [ ] Activation / désactivation
- [ ] Suppression (refus si actif ou avec enfants), corbeille, restauration, suppression définitive
- [ ] Liste + DataTables + statistiques + colonne Emplacements
- [ ] Validation : code dupliqué par boutique, sort_order dupliqué par boutique, parent autre boutique/corbeille/cycle, nom dupliqué par boutique+langue
- [ ] Traductions EN/FR : libellés, messages flash, erreurs
- [ ] Permissions : moderator ne peut pas activer/désactiver/supprimer/corbeille/restore/force_destroy
- [ ] Onglet « Emplacements » de la boutique (`backend.product-shops.locations`)
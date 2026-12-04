# Analyse — Gestion des Emplacements par Entrepôt (`product_warehouse_locations`)

> Phase 3 — Analyse en lecture seule. Ce document sert de référence pour la phase
> de comparaison ultérieure avec les emplacements par boutique
> (`product_shop_locations`).

## 1. Liste complète des fichiers lus

**Migrations**
- `database/migrations/2026_11_20_000001_create_product_warehouse_locations_table.php`
- `database/migrations/2026_11_20_000002_create_product_warehouse_location_translations_table.php`

**Modèles**
- `app/Models/ProductWarehouseLocation.php`
- `app/Models/ProductWarehouseLocationTranslation.php`

**Enums**
- `app/Enums/Products/WarehouseLocations/ProductWarehouseLocationType.php`
- `app/Enums/Products/WarehouseLocations/ProductWarehouseLocationStatus.php`

**Contrôleurs**
- `app/Http/Controllers/V1/ProductWarehouseLocationController.php`
- `app/Http/Controllers/V1/ProductWarehouseLocationTranslationController.php`

**Services**
- `app/Services/V1/Controllers/ProductWarehouseLocationService.php`
- `app/Services/V1/Controllers/ProductWarehouseLocationTranslationService.php`

**Form Requests**
- `app/Http/Requests/V1/Products/WarehouseLocations/StoreProductWarehouseLocationRequest.php`
- `app/Http/Requests/V1/Products/WarehouseLocations/UpdateProductWarehouseLocationRequest.php`

**Routes**
- `routes/web.php` (lignes 574-595 : groupe contrôleur + routes emplacements/traductions ;
  ligne 529 : route `backend.product-warehouses.locations`)

**Vues Blade**
- `resources/views/v1/backend/pages/products/warehouse-locations/index.blade.php`
- `.../warehouse-locations/create.blade.php`
- `.../warehouse-locations/edit.blade.php`
- `.../warehouse-locations/show.blade.php`
- `.../warehouse-locations/trashed.blade.php`
- `.../warehouse-locations/partials/_index-table.blade.php`
- `.../warehouse-locations/partials/_show-start.blade.php`
- `.../warehouse-locations/partials/_show-navigation.blade.php`
- `.../warehouse-locations/partials/_show-end.blade.php`
- `.../warehouse-locations/partials/_trashed-table-translations.blade.php`
- `.../warehouse-locations/translations/trashed.blade.php`
- `.../warehouse-locations/others/audits.blade.php`
- `.../warehouse-locations/others/activity-logs.blade.php`

**Traductions (fr + en)**
- `lang/fr/v1/backend/views/pages/products/warehouse-locations/messages/warehouse-locations-messages-controller.php`
- `.../warehouse-locations-messages-service.php`
- `.../warehouse-locations-messages-validation.php`
- `lang/en/...` (les 3 mêmes fichiers)

**Factories** : `ProductWarehouseLocationFactory.php`, `ProductWarehouseLocationTranslationFactory.php` (vides)
**Seeders** : `ProductWarehouseLocationSeeder.php`, `ProductWarehouseLocationTranslationSeeder.php` (vide)
**Permissions** : `database/seeders/PermissionSeeder.php` (lignes 69-70, 233-240)
**Settings** : `database/seeders/SettingSeeder.php` (lignes 270-311 : `max_product_warehouse_notes_length`=2000, `max_product_warehouse_location_parent_depth`=100)
**Sidebar** : `app/Helpers/Web/Backend/BackendHelper.php` (lignes 589-599, section « Entrepôt »)
**Tests** : `tests/Feature/ProductWarehouseLocationsTest.php`

## 2. Résumé structuré par couche

### Migration `product_warehouse_locations`
Colonnes : `id`, `uuid` (unique), `warehouse_id` (FK `product_warehouses`, **restrictOnDelete**, cascadeOnUpdate, obligatoire), `parent_id` (nullable, FK auto vers `product_warehouse_locations`, restrictOnDelete, cascadeOnUpdate ; null = racine), `type` enum(`zone`,`aisle`,`shelf`,`bin`) défaut `shelf`, `code` string(30), `sort_order` unsignedInteger défaut 0, `notes` text nullable, `status` enum(`active`,`inactive`) défaut `inactive`, `timestamps`, `softDeletes`.
Uniques : `(warehouse_id, code)` et `(warehouse_id, sort_order)` (corbeille incluse).
Index : `pwl_warehouse_parent_status_deleted_index` sur `(warehouse_id, parent_id, status, deleted_at)` ; `pwl_type_index` sur `(type)`.

### Migration `product_warehouse_location_translations`
`id`, `uuid` (unique), `location_id` (FK `product_warehouse_locations`, cascadeOnDelete/Update), `lang_id` (FK `langs`, cascadeOnDelete/Update), `name` string(150), `slug` string, `description` text obligatoire, `timestamps`, `softDeletes`.
Uniques nommés : `pwl_translations_location_lang_unique` `(location_id, lang_id)`, `pwl_translations_name_lang_unique` `(name, lang_id)`, `pwl_translations_slug_lang_unique` `(slug, lang_id)`. Index `deleted_at`.

### Modèle `ProductWarehouseLocation`
- `use HasModelBehaviors` (UUID, Slug, SoftDeletes, Audits, ActivityLogs, CloudFiles, Datetime, Factory, Translations).
- `$table='product_warehouse_locations'`, `$translationForeignKey='location_id'`, `$translationModel=ProductWarehouseLocationTranslation::class`.
- `$dependentRelations = ['children']` (bloque la suppression si emplacements enfants).
- `$fillable` : warehouse_id, parent_id, type, code, sort_order, notes, status.
- `$casts` : type→enum, status→enum, sort_order→integer.
- `getRouteKeyName()` = `uuid`.
- Relations : `warehouse()` belongsTo ProductWarehouse, `parent()` belongsTo self, `children()` hasMany self, `stocks()` hasMany ProductWarehouseLocationStock.
- `scopeActive()`, `isRoot()`.

### Modèle `ProductWarehouseLocationTranslation`
`use HasModelBehaviors`, `$timestamps=true`, fillable (location_id, lang_id, name, description), routeKey `uuid`, slug source `name`, relations `location()` belongsTo, `lang()` belongsTo Lang.

### Enums
`ProductWarehouseLocationType` : Zone(primary), Aisle(info), Shelf(success), Bin(warning) — `values()`, `label()`, `badgeClass()`.
`ProductWarehouseLocationStatus` : Active(success), Inactive(danger) — `values()`, `label()`, `badgeClass()`.

### Contrôleur `ProductWarehouseLocationController` (15 actions)
`backend_product_warehouse_locations_index` (liste avec traduction active + warehouse + parent + counts audits/logs, `orderBy warehouse_id, sort_order`), `create` (langs, warehouses, parentLocations, lastSortOrder), `store`, `show` (+ `resolveWarehouseLocationWithSlugCheck` → 404 si slug mismatch), `audits`, `activity_logs`, `edit` (exclut l'emplacement courant + ses descendants via parcours BFS), `update`, `activate`, `deactivate`, `destroy`, `trashed`, `restore`, `force_destroy`. Chaque méthode : try/catch + `logActivity` + messages traduits. `$backendLangPath` centralisé (slashes).

### Contrôleur `ProductWarehouseLocationTranslationController` (4 actions)
`backend_product_warehouse_location_translations_destroy`, `_trashed` (corbeille des traductions d'un emplacement, route `->withTrashed()`), `_restore`, `_force_destroy`.

### Services
`ProductWarehouseLocationService` : `store`/`update` transactionnels (code + warehouse immuables en update), `activate`/`deactivate` (refus si déjà actif/inactif), `destroy` (refus si actif ; `destroy_function` bloque si enfants), `restore` (refus si parent en corbeille), `force_destroy` (refus si actif), `syncTranslations` (sync + `assertTranslationUniqueness` + protection traduction en corbeille).
`ProductWarehouseLocationTranslationService` : destroy/restore/force_destroy avec verrous `lockForUpdate`, protection de la dernière traduction, `assertTranslationRestore`.

### Form Requests
`StoreProductWarehouseLocationRequest` / `UpdateProductWarehouseLocationRequest` : `authorize()=true` (middleware). Règles : `warehouse_id` required exists (store uniquement) ; `parent_id` nullable exists ; type/status via `Rule::in(enum::values())` ; `code` (required, string, max30, regex `^[A-Z0-9_-]+$`, unique PAR ENTREPÔT) — **absent en update (immuable)** ; `sort_order` unique PAR ENTREPÔT (ignore current en update) ; `notes` max via setting `max_product_warehouse_notes_length` ; `translations` required + lang_id/name/description. `withValidator` : doublons lang_id, `validateParent` (même entrepôt, non supprimé, self, cycle via `max_product_warehouse_location_parent_depth`), `validateTranslationNames` (nom unique par entrepôt+langue, insensible casse, corbeille incluse). Messages 100% traduits.

### Routes (groupe `middleware([... 'role:administrator|developer|moderator|support' ...])`, préfixe `/backend`)
`backend.product-warehouse-locations.*` : index, create, store, show/{productWarehouseLocation}/{slug}, audits, activity-logs, edit, update, activate (PATCH), deactivate (PATCH), destroy, trashed, restore/{uuid} (PATCH), force-destroy/{uuid}. `backend.product-warehouse-location-translations.*` : destroy, trashed/{productWarehouseLocation}->withTrashed, restore, force-destroy. Chaque route `middleware('permission:...')`. Route parente `backend.product-warehouses.locations` (permission `product-warehouse-locations.index`).

### Vues
`index`/`trashed` → `_index-table` (statistiques Emplacements/Actifs/Zones/Étagères/Audits/Activités + DataTable `#product-warehouse-locations-table` + menu actions + lignes avec badges enum, lien parent, lien entrepôt, actions activate/deactivate/destroy/restore/force_destroy). `create`/`edit` : stepper 3 étapes (Infos générales / Traductions par langue / Notes internes) + scripts `_stepper-script` + JS de filtrage parent par entrepôt (create). `show` : `_show-start` (header + menu actions) + onglets Détails/Traductions/Métadonnées + `_show-end`. `others/audits`, `others/activity-logs` réutilisent `_show-start`/`_show-end` + partials partagés. `translations/trashed` + `_trashed-table-translations`.

### Traductions
Clés `warehouseLocations.*` (index/create/store/show/edit/update/activate/deactivate/destroy/trashed/restore/force_destroy/audits/activity-logs/translations…) en **fr ET en**. Validation : `warehouse_id`, `parent_id` (integer/exists/trashed/same_warehouse/self/cycle), `type`, `status`, `code`, `sort_order`, `notes`, `translations.*`, `not_found`.

### Permissions
`PermissionSeeder` : `product-warehouse-locations` => `['activate','deactivate','audits','activity_logs']` ; `product-warehouse-location-translations` => `[]`. Rôle `moderator` limité à index/show/create/store/edit/update (pas activate/deactivate/destroy/trashed/restore/force_destroy).

### Settings
- `max_product_warehouse_notes_length` = 2000 (notes emplacement).
- `max_product_warehouse_location_parent_depth` = 100 (profondeur anti-cycle).

### Sidebar
Section « Entrepôt » (icône `ti ti-building-warehouse`) → entrée **Emplacements** = `backend.product-warehouse-locations.index`, patterns `product-warehouse-locations.*` + `product-warehouse-location-translations.*`.

### Factories / Seeders / Tests
Factories vides. `ProductWarehouseLocationSeeder` : 10 emplacements hiérarchiques (COT-01-Z1→A1→S1→B1, PN-01-Z1→S1→B1, RET-01-Z1→S1, TRA-01-Z1) avec traductions fr/en, créés via le service. `ProductWarehouseLocationTranslationSeeder` vide. `ProductWarehouseLocationsTest` : ~30 tests Pest (CRUD, unicité code/sort_order par entrepôt, nom par entrepôt+langue, parent même entrepôt/corbeille/cycle, immuabilité code+entrepôt, suppression active/enfants, corbeille/restore/force_destroy, dernière traduction, RBAC, pas de clé brute).

## 3. Schéma du flux (création d'un emplacement)

```
PATCH/POST /backend/product-warehouse-locations/store
  (middleware v1.web.auth + role + permission:product-warehouse-locations.store)
  → ProductWarehouseLocationController::backend_product_warehouse_locations_store(StoreProductWarehouseLocationRequest)
      → validation (warehouse_id exists, code unique PAR ENTREPÔT + regex, sort_order unique PAR ENTREPÔT,
        type/status enum, parent même entrepôt/non supprimé/sans cycle, translations, nom unique entrepôt+langue)
      → ProductWarehouseLocationService::backend_product_warehouse_locations_store($validated)  [DB::transaction]
          → ProductWarehouseLocation::create([warehouse_id, parent_id, type, code, sort_order, notes, status])
          → syncTranslations() : delete/forceDelete hors langues soumises + assertTranslationUniqueness + upsert par lang_id
      → logActivity(success) + redirect route show (uuid + slug) avec flash success
  → ProductWarehouseLocation::create + ProductWarehouseLocationTranslation::create (slug auto via HasSlug)
  → vue show.blade.php
```

## 4. Conventions et particularités

- **UUID partout** : `getRouteKeyName()='uuid'`, binding implicite `{productWarehouseLocation}` / `{productWarehouseLocationTranslation}`.
- **Slug** : généré automatiquement (trait `HasSlug`, source `name`), route `show` avec `{slug}` vérifié → **404 si mismatch**.
- **`code` + `warehouse_id` immuables** après création (absents des règles Update + champs `readonly disabled` en vue edit).
- **Unicités PAR ENTREPÔT** : `code` et `sort_order` uniques dans un même entrepôt (corbeille incluse) ; nom de traduction unique par entrepôt + langue (insensible casse).
- **Hiérarchie libre** : `parent_id` nullable, même entrepôt, non supprimé, sans cycle (remontée bornée par `max_product_warehouse_location_parent_depth`). `$dependentRelations=['children']` bloque la suppression d'un parent.
- **Activation explicite** : actions `activate`/`deactivate` séparées ; un emplacement actif ne peut être ni supprimé ni supprimé définitivement.
- **Restauration** : refuse si le parent est en corbeille (arborescence cohérente).
- **Traductions obligatoires** (au moins une par langue active), slug/name uniques par langue (corbeille incluse), dernière traduction protégée.
- **SoftDeletes + corbeille** : destroy/restore/force_destroy via helpers `destroy_function`/`restore_function`/`force_destroy_function`.
- **Log d'activité systématique** (`LogActivity` + `logActivity`) et **audits** (`withAuditsCountTotal`, `auditsWithTranslations`).
- **Messages 100% localisés** (fr/en), aucune clé brute (test dédié).
- **Permissions par route** + rôle `moderator` restreint.
- **Stepper 3 étapes** côté vues, scripts partagés (`_stepper-script`, `_last-sort-order`), JS de filtrage parent par entrepôt.
- **DataTables** avec boutons copy/csv/excel/pdf/print, langue selon locale.
- Nommage : contrôleurs `backend_*`, routes `backend.product-warehouse-locations.*`, vues `v1.backend.pages.products.warehouse-locations.*`, messages `warehouse-locations-messages-{controller|service|validation}.warehouseLocations`.

## 5. Lien avec l'entrepôt parent

- **Clé étrangère** : `product_warehouse_locations.warehouse_id` → `product_warehouses.id` (`restrictOnDelete` : un entrepôt avec emplacements ne peut être supprimé ; `cascadeOnUpdate`).
- **Modèle** : `ProductWarehouseLocation::warehouse()` belongsTo ; `ProductWarehouse::locations()` hasMany (côté entrepôt).
- **Routes imbriquées** : `backend.product-warehouses.locations` (onglet « Emplacements » de l'entrepôt) → vue `warehouses.others.locations` qui inclut `warehouse-locations.partials._index-table`. Les routes CRUD emplacements sont plates (`/backend/product-warehouse-locations/...`), non imbriquées sous l'entrepôt.
- **Sélection dans les formulaires** : `create` liste tous les entrepôts (`$warehouses`) + tous les emplacements candidats parents (`$parentLocations`, filtrés JS par entrepôt choisi) ; `edit` affiche l'entrepôt en `readonly disabled` (immuable) et ne propose que les parents du même entrepôt (hors soi et descendants).
- **Filtrage dans les listes** : l'index liste TOUS les emplacements (tous entrepôts), triés par `warehouse_id` puis `sort_order` ; colonne « Entrepôt » avec lien vers la fiche entrepôt.
- **Validation** : `parent_id` doit appartenir au même entrepôt (`parent_id.same_warehouse`) ; unicité code/sort_order scopée par `warehouse_id`.
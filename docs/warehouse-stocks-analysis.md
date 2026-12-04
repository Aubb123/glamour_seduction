# Analyse complète — Gestion des stocks par entrepôt (`product_warehouse_stocks`)

> Phase d'analyse en lecture seule. Ce document sert de référence pour la phase
> suivante (comparaison avec les stocks par boutique + alignement).
> **Périmètre : uniquement les stocks par entrepôt.** Les stocks par boutique et
> les stocks par emplacement ne sont pas analysés ici (hormis les liens).

---

## 1. Liste complète des fichiers lus

### Migrations
- `database/migrations/2026_11_27_000002_create_product_warehouse_stocks_table.php`

### Modèles
- `app/Models/ProductWarehouseStock.php` (modèle du stock)
- `app/Models/ProductWarehouse.php` (entrepôt, lié)
- `app/Models/ProductVariant.php` (variante, liée)
- `app/Traits/HasModelBehaviors.php` (traits communs)

### Contrôleurs
- `app/Http/Controllers/V1/ProductWarehouseStockController.php`

### Services
- `app/Services/V1/Controllers/ProductWarehouseStockService.php`

### Form Requests
- `app/Http/Requests/V1/Products/WarehouseStocks/StoreProductWarehouseStockRequest.php`
- `app/Http/Requests/V1/Products/WarehouseStocks/UpdateProductWarehouseStockRequest.php`

### Enums
- `app/Enums/Products/Warehouses/ProductWarehouseStockTrackingMode.php`

### Routes
- `routes/web.php` (lignes 61, 621-636)

### Vues Blade
- `resources/views/v1/backend/pages/products/warehouse-stocks/index.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/create.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/edit.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/show.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/trashed.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/partials/_index-table.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/partials/_show-start.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/partials/_show-navigation.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/partials/_show-end.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/others/audits.blade.php`
- `resources/views/v1/backend/pages/products/warehouse-stocks/others/activity-logs.blade.php`

### Traductions
- `lang/en/v1/backend/views/pages/products/warehouse-stocks/messages/warehouse-stocks-messages-controller.php`
- `lang/en/v1/backend/views/pages/products/warehouse-stocks/messages/warehouse-stocks-messages-service.php`
- `lang/en/v1/backend/views/pages/products/warehouse-stocks/messages/warehouse-stocks-messages-validation.php`
- `lang/fr/v1/backend/views/pages/products/warehouse-stocks/messages/warehouse-stocks-messages-controller.php`
- `lang/fr/v1/backend/views/pages/products/warehouse-stocks/messages/warehouse-stocks-messages-service.php`
- `lang/fr/v1/backend/views/pages/products/warehouse-stocks/messages/warehouse-stocks-messages-validation.php`

### Seeders / Factories / Tests
- `database/seeders/ProductWarehouseStockSeeder.php`
- `database/factories/ProductWarehouseStockFactory.php`
- `tests/Feature/ProductWarehouseStocksTest.php`

### Permissions / Menu / Helpers
- `database/seeders/PermissionSeeder.php` (lignes 40-89, 235-274)
- `app/Helpers/Web/Backend/BackendHelper.php` (menu lignes 580-609 ; helpers `destroy_function`/`restore_function`/`force_destroy_function` lignes 400-504)
- `app/Helpers/helper.php` (wrappers lignes 82-98)

### Contexte / documentation additionnelle
- `01/Voici le récapitulatif complet et détail.md` (modules 8 & 9, lignes 215-273)

---

## 2. Résumé structuré par couche

### 2.1 Migration — `product_warehouse_stocks`

Colonnes :
| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | auto-incrément |
| `uuid` | uuid | `unique()` |
| `warehouse_id` | foreignId | FK → `product_warehouses` ; `cascadeOnUpdate()->cascadeOnDelete()` |
| `product_variant_id` | foreignId | FK → `product_variants` ; `cascadeOnUpdate()->cascadeOnDelete()` |
| `quantity` | integer | `default(0)` — **peut être négatif en base** (garde-fou applicatif uniquement) |
| `timestamps` | — | `created_at`, `updated_at` |
| `softDeletes` | — | `deleted_at` |

Contraintes / index :
- **Unique** `['warehouse_id','product_variant_id']` nommé `pws_warehouse_variant_unique`.
- **Index** `product_variant_id` nommé `pws_variant_index`.

> ⚠️ Écart avec le doc de conception (`01/...md`) : la doc prévoyait aussi
> `reserved_quantity` et `low_stock_threshold` ; **ces colonnes ne sont PAS
> créées** dans la migration réelle. Seule `quantity` existe.

### 2.2 Modèle — `ProductWarehouseStock`

- Table : `product_warehouse_stocks`.
- Traits : `HasModelBehaviors` (= `HasActivityLogs`, `HasAudit`, `HasCloudFiles`,
  `HasDatetime`, `HasFactory`, `HasSlug`, `HasTranslations`, `HasUuid`, `SoftDeletes`).
  - NB : le doc de conception disait « pas de traits traductions », mais le modèle
    réhydrate `HasModelBehaviors` complet (inclut `HasTranslations`/`HasSlug`).
- `$fillable` : `warehouse_id`, `product_variant_id`, `quantity`.
- `$casts` : `quantity => integer`.
- `getRouteKeyName()` : `uuid` (binding par uuid).
- Relations :
  - `warehouse()` → `belongsTo(ProductWarehouse, 'warehouse_id')`.
  - `variant()` → `belongsTo(ProductVariant, 'product_variant_id')`.
- Scope : `scopeWarehouseTracked($query)` → `whereHas('warehouse', fn => where('stock_tracking_mode','warehouse'))`.
- Docblock : « solde courant (pas d'historique) ; une ligne par couple
  (entrepôt, variante) ; suivi détaillé par emplacement traité ultérieurement ».

Modèles liés :
- `ProductWarehouse` : `stocks()` = `hasMany(ProductWarehouseStock, 'warehouse_id')`.
  `$dependentRelations = ['locations']` (⚠️ `'stocks'` n'y est **pas** ajouté,
  contrairement au doc). Cast `stock_tracking_mode => ProductWarehouseStockTrackingMode`.
- `ProductVariant` : `stocks()` = `hasMany(ProductWarehouseStock, 'product_variant_id')`.
  `$dependentRelations = []` (⚠️ `'stocks'` pas ajouté). SKU unique global.

### 2.3 Contrôleur — `ProductWarehouseStockController`

- Namespace `App\Http\Controllers\V1`, extends `Controller`, `use LogActivity`.
- `$backendLangPath` = `v1/backend/views/pages/products/warehouse-stocks/messages/warehouse-stocks-messages-controller.warehouseStocks`.
- Injection : `ProductWarehouseStockService`.
- Méthodes (toutes `backend_product_warehouse_stocks_*`) :
  - `index()` : `ProductWarehouseStock::with(['warehouse','variant.product'])->withAuditsCountTotal()->withCount(['audits','activityLogs'])->orderByDesc('created_at')->get()` → vue `index`, compact `stocks`.
  - `create()` : charge `ProductWarehouse::withActiveTranslation()->where('stock_tracking_mode','warehouse')->orderBy('sort_order')->get()` (`$warehouses`) et `ProductVariant::with('product')->orderBy('sku')->get()` (`$variants`) → vue `create`.
  - `store(StoreProductWarehouseStockRequest)` : appelle service store ; `stockLabel()` ; log ; redirect index avec flash `success`.
  - `show(ProductWarehouseStock)` : `load(['warehouse','variant.product'])->loadCount(['audits','activityLogs'])` → vue `show`.
  - `audits(...)` : `auditsWithTranslations()->with(['user','auditable'])->orderBy('created_at','desc')->get()` → vue `others.audits`, compact `productWarehouseStock`, `audits`.
  - `activity_logs(...)` : `activityLogs()->with('user')->orderBy('created_at','desc')->get()` → vue `others.activity-logs`, compact `productWarehouseStock`, `logs`.
  - `edit(...)` : `load(['warehouse','variant.product'])` → vue `edit`.
  - `update(UpdateProductWarehouseStockRequest, ...)` : service update ; capture `getChanges()` ; refresh+load ; redirect `show`.
  - `destroy(...)` : service destroy (soft delete) ; redirect index.
  - `trashed()` : `onlyTrashed()->with([...])->withAuditsCountTotal()->withCount([...])->orderBy('deleted_at','desc')->get()` → vue `trashed`, compact **`stocks`**.
  - `restore(string $uuid)` : `onlyTrashed()->where('uuid',$uuid)->firstOrFail()` + `restore_function()`.
  - `force_destroy(string $uuid)` : idem + `force_destroy_function()`.
- `stockLabel()` privé : `"{sku} @ {warehouseName}"` (fallback `code` / `—`).
- Gestion d'erreurs : try/catch par méthode ; `InvalidArgumentException` → flash `error` + `withInput()` ; `Exception` → `abort(500)` (index/show/audits/activity-logs/edit/trashed) ou flash (store/update/destroy/restore/force_destroy).

### 2.4 Service — `ProductWarehouseStockService`

- `$backendLangPath` = `...warehouse-stocks-messages-service.warehouseStocks`.
- `store(array $data)` : `DB::transaction` :
  1. `ProductWarehouse::findOrFail($data['warehouse_id'])`.
  2. `assertWarehouseTracked($warehouse)` (mode `Warehouse` obligatoire).
  3. `ProductVariant::findOrFail($data['product_variant_id'])`.
  4. Refuse doublon `(warehouse_id, product_variant_id)` → `store.already_exists`.
  5. `quantity = (int)$data['quantity']` ; refuse `< 0` → `store.negative_quantity`.
  6. `ProductWarehouseStock::create([...])`.
- `update(ProductWarehouseStock, array $data)` : `DB::transaction` :
  1. `assertWarehouseTracked($stock->warehouse)`.
  2. `quantity` (défaut = valeur courante) ; refuse `< 0` → `update.negative_quantity`.
  3. `update(['quantity' => $quantity])`.
  - NB : `warehouse_id` et `product_variant_id` **immuables** (non modifiables).
- `destroy(ProductWarehouseStock)` : `DB::transaction` + `assertWarehouseTracked` + `destroy_function()` (soft delete + relations).
- `assertWarehouseTracked(ProductWarehouse)` privé : compare `stock_tracking_mode !== ProductWarehouseStockTrackingMode::Warehouse` → `warehouse_not_tracked`.

### 2.5 Form Requests

**Store** :
- `authorize()` → `true` (géré par middleware).
- Règles : `warehouse_id` required|integer|exists:product_warehouses,id ; `product_variant_id` required|integer|exists:product_variants,id ; `quantity` required|integer|min:0.
- Messages : clés `warehouse_id.{required,integer,exists}`, `product_variant_id.{...}`, `quantity.{required,integer,min}`.

**Update** :
- `authorize()` → `true`.
- Règles : `quantity` required|integer|min:0 uniquement.
- Messages : `quantity.{required,integer,min}`.

### 2.6 Routes (`routes/web.php`)

- Import ligne 61 : `use App\Http\Controllers\V1\ProductWarehouseStockController as V1ProductWarehouseStockController;`
- Groupe `Route::controller(V1ProductWarehouseStockController::class)` (lignes 623-636), middleware `permission:product-warehouse-stocks.*` par route :

| Méthode | URI | Nom | Permission |
|---|---|---|---|
| GET | `/backend/product-warehouse-stocks/index` | `backend.product-warehouse-stocks.index` | `product-warehouse-stocks.index` |
| GET | `.../create` | `...create` | `...create` |
| POST | `.../store` | `...store` | `...store` |
| GET | `.../show/{productWarehouseStock}` | `...show` | `...show` |
| GET | `.../audits/{productWarehouseStock}` | `...audits` | `...audits` |
| GET | `.../activity-logs/{productWarehouseStock}` | `...activity-logs` | `...activity_logs` |
| GET | `.../edit/{productWarehouseStock}` | `...edit` | `...edit` |
| PUT | `.../update/{productWarehouseStock}` | `...update` | `...update` |
| DELETE | `.../destroy/{productWarehouseStock}` | `...destroy` | `...destroy` |
| GET | `.../trashed` | `...trashed` | `...trashed` |
| PATCH | `.../restore/{uuid}` | `...restore` | `...restore` |
| DELETE | `.../force-destroy/{uuid}` | `...force_destroy` | `...force_destroy` |

- Commentaire de section : « un solde courant ne se supprime pas logiquement (pas de corbeille) » — **mais** les routes corbeille/restore/force-destroy existent bel et bien.

### 2.7 Vues Blade

- `index` : extends layout `app`, inclut `_toolbar` + partial `_index-table`.
- `_index-table` : DataTable `#product-warehouse-stocks-table` (colonnes #, Variante, Produit, Entrepôt, Quantité, Audits, Logs, Créé le, Actions) ; menu actions (Créer, Liste, Corbeille) ; boutons Voir/Modifier/Supprimer (confirmAction) ; JS DataTables (copy/csv/excel/pdf/print, i18n fr-FR/en-GB).
- `create` : form POST `store` ; champs `warehouse_id` (select, entrepôts mode warehouse uniquement), `product_variant_id` (select `sku — produit`), `quantity` (number min=0). Alerte si aucun entrepôt.
- `edit` : champs entrepôt/variante **readonly disabled** ; form PUT `update` avec `quantity` uniquement.
- `show` : 2 onglets (Informations générales / Métadonnées) ; liens vers variante/produit/entrepôt ; badge quantité ; badge mode de suivi ; UUID, dates formatées.
- `trashed` : table `#product-warehouse-stocks-trashed-table` ; boutons Restaurer (PATCH) / Supprimer définitivement (DELETE). ⚠️ **BUG potentiel** : itère sur `$productWarehouseStocks` alors que le contrôleur passe `$stocks` (variable non définie → corbeille probablement vide/erreur).
- `partials/_show-start` : header + boutons Retour/Modifier/Supprimer.
- `partials/_show-navigation` : onglets Détails / Audits (badge count) / Logs d'activité (badge count).
- `partials/_show-end` : fermeture des divs.
- `others/audits` : inclut `v1.backend.pages.audits.partials._index-table` (`$audits`).
- `others/activity-logs` : inclut `v1.backend.pages.activity-logs.partials._index-table` (`$logs`).

### 2.8 Traductions

Toutes les clés sont sous la racine `warehouseStocks`. Fichiers EN et FR **identiques en structure** :

- **controller** : `not_found`, `index.{success,error}`, `create.{...}`, `store.{success,error,flash_success,flash_error}`, `show.{...}`, `audits.{...}`, `activity-logs.{...}`, `edit.{...}`, `update.{success,warning_meta,error,flash_success,flash_error}`, `destroy.{...}`, `trashed.{...}`, `restore.{success,flash_success,flash_warning,flash_error,error}`, `force_destroy.{...}`. Placeholders `:label`, `:uuid`.
- **service** : `warehouse_not_tracked`, `store.{already_exists,negative_quantity}`, `update.negative_quantity`.
- **validation** : `warehouse_id.{required,integer,exists}`, `product_variant_id.{...}`, `quantity.{required,integer,min}`.

### 2.9 Permissions / Menu

- `PermissionSeeder` : `'product-warehouse-stocks' => ['audits','activity_logs']` (actions de base index/create/store/show/edit/update/destroy/trashed/restore/force_destroy générées en plus). Liste explicite des permissions `product-warehouse-stocks.*` lignes 242-248.
- Rôles : `administrator`/`developer` = `*` ; `moderator` = liste blanche (inclut `product-warehouse-stocks.index/show/create/store/edit/update` mais **pas** destroy/trashed/restore/force_destroy).
- Menu sidebar (`BackendHelper` ligne 595) : groupe « Entrepôt » → « Stocks par entrepôt » → route `backend.product-warehouse-stocks.index`, pattern `backend.product-warehouse-stocks.*`.

### 2.10 Seeders / Factory / Tests

- `ProductWarehouseStockSeeder` : parcourt des couples `(warehouse_code, sku, quantity)` ; cible entrepôts `RET-01` (25/18/12) et `TRA-01` (50/30/0) ; **ignore** les entrepôts non `warehouse` ; `updateOrCreate` sur `(warehouse_id, product_variant_id)`.
- `ProductWarehouseStockFactory` : `warehouse_id` = `ProductWarehouse::factory()`, `product_variant_id` = `ProductVariant::factory()`, `quantity` = 0..9999.
- `ProductWarehouseStocksTest` (Pest) : couvre création, refus doublon, refus quantité négative, refus mode location (store + update), listing, droits par rôle (moderator interdit sur destroy/create).

---

## 3. Flux d'une opération typique

### Création d'un stock (store)
```
Route POST /backend/product-warehouse-stocks/store  (permission:product-warehouse-stocks.store)
  → ProductWarehouseStockController::store(StoreProductWarehouseStockRequest)
      → validation (warehouse_id, product_variant_id, quantity>=0)
      → ProductWarehouseStockService::store($data)  [DB::transaction]
          → ProductWarehouse::findOrFail
          → assertWarehouseTracked (mode == Warehouse)
          → ProductVariant::findOrFail
          → refus doublon (warehouse_id, product_variant_id)
          → refus quantity < 0
          → ProductWarehouseStock::create([warehouse_id, product_variant_id, quantity])
      → stockLabel() + logActivity(success)
  → redirect route index + flash success
```

### Ajustement de quantité (update)
```
Route PUT .../update/{productWarehouseStock}  (permission:...update)
  → Controller::update(UpdateProductWarehouseStockRequest, $stock)
      → validation quantity>=0
      → Service::update($stock, $data)  [DB::transaction]
          → assertWarehouseTracked($stock->warehouse)
          → refus quantity < 0
          → $stock->update(['quantity' => $quantity])
      → getChanges() + refresh + logActivity
  → redirect route show + flash success
```

### Suppression (soft delete)
```
Route DELETE .../destroy/{productWarehouseStock}
  → Controller::destroy → Service::destroy [transaction] → assertWarehouseTracked → destroy_function() (soft delete)
  → redirect index + flash success
```

---

## 4. Logique métier des quantités et de l'historique

- **La quantité est un solde courant**, stocké directement dans `quantity`.
- **Incrément/décrément** : il n'existe **pas** de logique de mouvement dans ce
  module. La quantité est fixée/absolue via store/update (pas de delta). Les
  mouvements (entrées/sorties/transferts) relèvent du module 9
  (`product_stock_movements`) selon le doc, **non implémenté dans le périmètre lu**.
- **Garde-fous** : `quantity >= 0` (validation + service) ; refus de doublon
  `(warehouse, variant)` ; entrepôt en mode `warehouse` obligatoire.
- **Historique** : assuré par les **audits** (`HasAudit` / `auditsWithTranslations`)
  et **activity logs** (`HasActivityLogs` / `logActivity` dans le contrôleur).
  Pas de table d'historique de stock dédiée dans ce module.
- **Immuabilité** : `warehouse_id` / `product_variant_id` non modifiables après création.

---

## 5. Conventions et particularités remarquées

- Nommage : contrôleur `ProductWarehouseStockController`, service
  `ProductWarehouseStockService`, requests `Store/UpdateProductWarehouseStockRequest`,
  routes `backend.product-warehouse-stocks.*`, permissions `product-warehouse-stocks.*`.
- Binding par **uuid** (`getRouteKeyName`), mais `restore`/`force_destroy` par `{uuid}` explicite.
- Traductions centralisées par domaine (controller/service/validation), racine `warehouseStocks`, placeholders `:label`/`:uuid`.
- Chaque méthode contrôleur est entourée de try/catch + `logActivity` (info/warning/error) avec `is_success`.
- `HasModelBehaviors` fournit UUID, soft deletes, audits, activity logs, slug, translations, cloud files, factory.
- Helpers globaux `destroy_function` / `restore_function` / `force_destroy_function` (wrappers `app/Helpers/helper.php` → `BackendHelper`).
- DataTable via assets locaux (`others/backend/datatables/...`), i18n selon locale.
- **Écarts doc vs code** : `reserved_quantity` / `low_stock_threshold` absents ; `'stocks'` non ajouté à `$dependentRelations` de `ProductWarehouse`/`ProductVariant` ; corbeille présente alors que le commentaire route dit « pas de corbeille ».
- **Bug probable** : `trashed.blade.php` itère sur `$productWarehouseStocks` (non fourni) au lieu de `$stocks`.

---

## 6. Liens avec entrepôt / produit / emplacement

- **Entrepôt** : `warehouse_id` FK → `product_warehouses` (cascade). Le stock n'est
  autorisé que si `warehouse.stock_tracking_mode == Warehouse` (enum `ProductWarehouseStockTrackingMode`).
  Sélecteur dans `create` filtré sur ce mode. `ProductWarehouse::stocks()`.
- **Produit / variante** : `product_variant_id` FK → `product_variants` (cascade).
  `variant.product` pour afficher le produit. `ProductVariant::stocks()`.
  SKU globalement unique (affiché comme libellé).
- **Emplacement** : **aucun lien direct** dans ce module. Le stock par emplacement
  (`product_warehouse_location_stocks`) est un système distinct, non analysé ici.
  Le doc indique que le suivi détaillé par emplacement est « traité ultérieurement ».

---

## 7. Mémorisation

Ce système (stocks par entrepôt) est **mémorisé** via le présent fichier
`docs/warehouse-stocks-analysis.md`. La phase suivante (analyse des stocks par
boutique + comparaison + alignement) pourra s'y référer sans relire le code.
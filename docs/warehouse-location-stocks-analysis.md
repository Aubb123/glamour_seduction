# Analyse complète — Stocks par emplacement d'entrepôt (`product_warehouse_location_stocks`)

> Phase d'analyse en lecture seule. Référence pour la phase suivante
> (comparaison avec les stocks par emplacement de boutique + alignement).
> **Périmètre : uniquement les stocks par emplacement d'entrepôt.**

---

## 1. Liste complète des fichiers lus

### Migration
- `database/migrations/2026_11_27_000003_create_product_warehouse_location_stocks_table.php`
  - Seule migration touchant la table (aucune migration ultérieure ne la modifie).

### Modèles
- `app/Models/ProductWarehouseLocationStock.php` (modèle du stock par emplacement)
- `app/Models/ProductWarehouseLocation.php` (emplacement, lié)
- `app/Models/ProductWarehouse.php` (entrepôt parent, lié indirectement)
- `app/Models/ProductVariant.php` (variante, liée — `locationStocks()`)
- `app/Traits/HasModelBehaviors.php` (traits communs)

### Contrôleur
- `app/Http/Controllers/V1/ProductWarehouseLocationStockController.php`

### Service
- `app/Services/V1/Controllers/ProductWarehouseLocationStockService.php`
- `app/Services/V1/Controllers/ProductStockMovementService.php` (lié : mouvements qui modifient le stock)
- `app/Services/V1/Controllers/ProductWarehouseService.php` (lié : `assertStockModeSwitchIsSafe`)

### Form Requests
- `app/Http/Requests/V1/Products/WarehouseLocationStocks/StoreProductWarehouseLocationStockRequest.php`
- `app/Http/Requests/V1/Products/WarehouseLocationStocks/UpdateProductWarehouseLocationStockRequest.php`

### Enum
- `app/Enums/Products/Warehouses/ProductWarehouseStockTrackingMode.php`

### Routes
- `routes/web.php` (l. 59, 655-670)

### Vues Blade
- `resources/views/v1/backend/pages/products/warehouse-location-stocks/index.blade.php`
- `.../warehouse-location-stocks/create.blade.php`
- `.../warehouse-location-stocks/edit.blade.php`
- `.../warehouse-location-stocks/show.blade.php`
- `.../warehouse-location-stocks/trashed.blade.php`
- `.../warehouse-location-stocks/partials/_index-table.blade.php`
- `.../warehouse-location-stocks/partials/_show-start.blade.php`
- `.../warehouse-location-stocks/partials/_show-navigation.blade.php`
- `.../warehouse-location-stocks/partials/_show-end.blade.php`
- `.../warehouse-location-stocks/others/audits.blade.php`
- `.../warehouse-location-stocks/others/activity-logs.blade.php`

### Traductions
- `lang/en/v1/backend/views/pages/products/warehouse-location-stocks/messages/warehouse-location-stocks-messages-controller.php`
- `.../warehouse-location-stocks-messages-service.php`
- `.../warehouse-location-stocks-messages-validation.php`
- `lang/fr/.../warehouse-location-stocks-messages-controller.php`
- `.../warehouse-location-stocks-messages-service.php`
- `.../warehouse-location-stocks-messages-validation.php`

### Seeders / Factory / Tests
- `database/seeders/ProductWarehouseLocationStockSeeder.php`
- `database/factories/ProductWarehouseLocationStockFactory.php`
- `tests/Feature/ProductWarehouseLocationStocksTest.php`

### Permissions / Menu
- `database/seeders/PermissionSeeder.php` (l. 73, 258-264)
- `app/Helpers/Web/Backend/BackendHelper.php` (menu l. 596)

---

## 2. Résumé structuré par couche

### 2.1 Migration — `product_warehouse_location_stocks`

| Colonne | Type | Détail |
|---|---|---|
| `id` | bigint PK | auto-incrément |
| `uuid` | uuid | `unique()` |
| `location_id` | foreignId | FK → `product_warehouse_locations`, `cascadeOnUpdate()->cascadeOnDelete()` |
| `product_variant_id` | foreignId | FK → `product_variants`, `cascadeOnUpdate()->cascadeOnDelete()` |
| `quantity` | integer | `default(0)` (négatif bloqué applicativement) |
| `timestamps` | — | `created_at`, `updated_at` |
| `softDeletes` | — | `deleted_at` |

- **Unique** `pwls_location_variant_unique(location_id, product_variant_id)`.
- **Index** `pwls_variant_index(product_variant_id)`.
- **Pas de `warehouse_id`** : l'entrepôt est retrouvé via `location.warehouse` (pas de colonne redondante).

### 2.2 Modèle — `ProductWarehouseLocationStock`

- Table : `product_warehouse_location_stocks`.
- Traits : `HasModelBehaviors` (UUID, soft deletes, audits, activity logs, slug, translations, cloud files, factory).
- `$fillable` : `location_id`, `product_variant_id`, `quantity`.
- `$casts` : `quantity => integer`.
- `getRouteKeyName()` : `uuid`.
- Relations :
  - `location()` → `belongsTo(ProductWarehouseLocation, 'location_id')`.
  - `variant()` → `belongsTo(ProductVariant, 'product_variant_id')`.
  - `warehouse()` → **méthode** (pas une relation) : `return $this->location?->warehouse;` (entrepôt dérivé de l'emplacement).
- Scope `scopeLocationTracked` : `whereHas('location.warehouse', fn => where('stock_tracking_mode','location'))`.
- Docblock : « solde courant (pas d'historique) ; une ligne par couple (emplacement, variante) ; entrepôt retrouvé via `location.warehouse` ; stock par emplacement permis uniquement pour entrepôt en mode `location` ».

Modèles liés :
- `ProductWarehouseLocation` : `stocks()` = `hasMany(ProductWarehouseLocationStock, 'location_id')` ; `$dependentRelations = ['children']` (⚠️ `'stocks'` **non** ajouté).
- `ProductVariant` : `locationStocks()` = `hasMany(ProductWarehouseLocationStock, 'product_variant_id')`.

### 2.3 Contrôleur — `ProductWarehouseLocationStockController`

- `$backendLangPath` = `...warehouse-location-stocks-messages-controller.warehouseLocationStocks`.
- 12 méthodes `backend_product_warehouse_location_stocks_*` :
  - `index()` : `with(['location.warehouse','variant.product'])->withAuditsCountTotal()->withCount(['audits','activityLogs'])->orderByDesc('created_at')->get()` → `compact('stocks')`.
  - `create()` : `ProductWarehouseLocation::with('warehouse')->whereHas('warehouse', fn => where('stock_tracking_mode','location'))->orderBy('sort_order')->get()` (`$locations`) + `ProductVariant::with('product')->orderBy('sku')->get()` (`$variants`).
  - `store(StoreRequest)` : service store ; `stockLabel()` ; redirect index.
  - `show(...)` : `load(['location.warehouse','variant.product'])->loadCount([...])`.
  - `audits(...)` : `auditsWithTranslations()->with(['user','auditable'])->orderBy('created_at','desc')->get()` → `others.audits`, compact `productWarehouseLocationStock`, `audits`.
  - `activity_logs(...)` : `activityLogs()->with('user')->orderBy('created_at','desc')->get()` → `others.activity-logs`, compact `productWarehouseLocationStock`, `logs`.
  - `edit(...)` : `load(['location.warehouse','variant.product'])`.
  - `update(UpdateRequest, ...)` : service update ; `getChanges()` ; refresh+load ; redirect show.
  - `destroy(...)` : service destroy (soft delete) ; redirect index.
  - `trashed()` : `onlyTrashed()->with([...])->withAuditsCountTotal()->withCount([...])->orderBy('deleted_at','desc')->get()` → `compact('stocks')`.
  - `restore(string $uuid)` : `onlyTrashed()->where('uuid',$uuid)->firstOrFail()` + `restore_function()`.
  - `force_destroy(string $uuid)` : idem + `force_destroy_function()`.
- `stockLabel()` privé : `"{sku} @ {locationCode}"`.
- try/catch par méthode ; `InvalidArgumentException` → flash error + withInput ; `Exception` → abort(500) ou flash.

### 2.4 Service — `ProductWarehouseLocationStockService`

- `store(array $data)` : `DB::transaction` :
  1. `ProductWarehouseLocation::with('warehouse')->findOrFail($data['location_id'])`.
  2. `assertLocationTracked($location)` (entrepôt parent en mode `Location` obligatoire).
  3. Si `warehouse_id` fourni : `assertWarehouseMatchesLocation` (cohérence emplacement/entrepôt).
  4. `ProductVariant::findOrFail(...)`.
  5. Refuse doublon `(location_id, product_variant_id)` → `store.already_exists`.
  6. `quantity < 0` refusé → `store.negative_quantity`.
  7. `create([...])`.
- `update(...)` : transaction ; `assertLocationTracked` ; `quantity < 0` refusé ; `update(['quantity'=>...])`. `location_id`/`product_variant_id` immuables.
- `destroy(...)` : transaction ; `assertLocationTracked` ; `destroy_function()` (soft delete).
- `assertLocationTracked(ProductWarehouseLocation)` : `warehouse?->stock_tracking_mode !== Location` → `warehouse_not_tracked`.
- `assertWarehouseMatchesLocation(...)` : `location->warehouse_id !== warehouseId` → `warehouse_mismatch`.

### 2.5 Form Requests

**Store** : `authorize()=true` ; `location_id` required|integer|exists:product_warehouse_locations,id ; `product_variant_id` required|integer|exists:product_variants,id ; `quantity` required|integer|min:0.
**Update** : `quantity` required|integer|min:0 uniquement.

### 2.6 Routes (`routes/web.php` l. 655-670)

Groupe `Route::controller(V1ProductWarehouseLocationStockController::class)`, middleware `permission:product-warehouse-location-stocks.*` :

| Méthode | URI | Nom |
|---|---|---|
| GET | .../index | `backend.product-warehouse-location-stocks.index` |
| GET | .../create | `...create` |
| POST | .../store | `...store` |
| GET | .../show/{productWarehouseLocationStock} | `...show` |
| GET | .../audits/{productWarehouseLocationStock} | `...audits` |
| GET | .../activity-logs/{productWarehouseLocationStock} | `...activity-logs` |
| GET | .../edit/{productWarehouseLocationStock} | `...edit` |
| PUT | .../update/{productWarehouseLocationStock} | `...update` |
| DELETE | .../destroy/{productWarehouseLocationStock} | `...destroy` |
| GET | .../trashed | `...trashed` |
| PATCH | .../restore/{uuid} | `...restore` |
| DELETE | .../force-destroy/{uuid} | `...force_destroy` |

### 2.7 Vues Blade

- `index` : `_toolbar` + `_index-table`.
- `_index-table` : DataTable `#product-warehouse-location-stocks-table` (colonnes #, Variante, Produit, Emplacement, Entrepôt, Quantité, Audits, Logs, Créé le, Actions). **Audits/Logs cliquables** vers `.../audits` et `.../activity-logs` (comme produits). Menu actions (Créer/Liste/Corbeille).
- `create` : form POST `store` ; `location_id` (select emplacements dont entrepôt en mode location), `product_variant_id`, `quantity`.
- `edit` : emplacement/variante readonly ; form PUT `update` avec `quantity`.
- `show` : 2 onglets (Infos générales / Métadonnées) ; liens variante/produit/emplacement/entrepôt ; badge quantité ; badge mode de suivi.
- `trashed` : table `#product-warehouse-location-stocks-trashed-table` ; Restaurer/Supprimer définitivement. ⚠️ **BUG** : itère `$productWarehouseLocationStocks` alors que le contrôleur passe `$stocks`.
- `partials/_show-start` : header + Retour/Modifier/Supprimer.
- `partials/_show-navigation` : onglets Détails / Audits (badge) / Logs d'activité (badge) — cliquables.
- `partials/_show-end` : fermeture divs.
- `others/audits` : inclut `audits.partials._index-table` (`$audits`).
- `others/activity-logs` : inclut `activity-logs.partials._index-table` (`$logs`).

### 2.8 Traductions

Racine `warehouseLocationStocks`. EN/FR identiques en structure.
- **controller** : `not_found`, `index`, `create`, `store.{success,error,flash_success,flash_error}`, `show`, `audits`, `activity-logs`, `edit`, `update.{success,warning_meta,error,flash_success,flash_error}`, `destroy.{...}`, `trashed`, `restore.{success,flash_success,flash_warning,flash_error,error}`, `force_destroy.{...}`. Placeholders `:label`, `:uuid`.
- **service** : `warehouse_not_tracked`, `warehouse_mismatch`, `store.{already_exists,negative_quantity}`, `update.negative_quantity`.
- **validation** : `location_id.{required,integer,exists}`, `product_variant_id.{...}`, `quantity.{required,integer,min}`.

### 2.9 Permissions / Menu

- `PermissionSeeder` : `'product-warehouse-location-stocks' => ['audits','activity_logs']` (l. 73) ; liste explicite `product-warehouse-location-stocks.{index,show,create,store,edit,update}` (l. 258-264, pour moderator).
- Menu (`BackendHelper` l. 596) : groupe « Entrepôt » → « Stocks par emplacement » → `backend.product-warehouse-location-stocks.index`.

### 2.10 Seeders / Factory / Tests

- `ProductWarehouseLocationStockSeeder` : couples `(location_code, sku, quantity)` ; cible `COT-01-B1` (15/10/8) et `PN-01-B1` (20/15/5) ; ignore emplacements dont entrepôt non `location` ; `updateOrCreate` sur `(location_id, product_variant_id)`.
- `ProductWarehouseLocationStockFactory` : `location_id` = `ProductWarehouseLocation::factory()`, `product_variant_id` = `ProductVariant::factory()`, `quantity` = 0..9999.
- `ProductWarehouseLocationStocksTest` (Pest) : création, refus mode warehouse, refus doublon, refus quantité négative, refus update si entrepôt passé en mode warehouse, listing, droits par rôle.

---

## 3. Flux d'une opération typique

### Création (store)
```
Route POST .../store (permission:...store)
  → Controller::store(StoreRequest)
      → validation (location_id, product_variant_id, quantity>=0)
      → Service::store [DB::transaction]
          → ProductWarehouseLocation::with('warehouse')->findOrFail
          → assertLocationTracked (entrepôt parent mode Location)
          → [si warehouse_id] assertWarehouseMatchesLocation
          → ProductVariant::findOrFail
          → refus doublon (location_id, product_variant_id)
          → refus quantity < 0
          → ProductWarehouseLocationStock::create([location_id, product_variant_id, quantity])
      → stockLabel + logActivity
  → redirect index + flash success
```

### Ajustement (update)
```
Route PUT .../update/{stock}
  → Controller::update(UpdateRequest, $stock)
      → validation quantity>=0
      → Service::update [transaction] : assertLocationTracked → refus qty<0 → update(['quantity'])
      → getChanges + refresh + log
  → redirect show + flash success
```

---

## 4. Relation entre stock par emplacement et stock par entrepôt (POINT CLÉ)

**Il n'existe AUCUN lien de calcul ni de synchronisation entre les deux niveaux.** Vérifié par lecture complète du code :

1. **Deux niveaux mutuellement exclusifs**, pilotés par `product_warehouses.stock_tracking_mode` (enum `ProductWarehouseStockTrackingMode`) :
   - mode `warehouse` → stock global dans `product_warehouse_stocks` (une ligne par entrepôt+variante).
   - mode `location` → stock détaillé dans `product_warehouse_location_stocks` (une ligne par emplacement+variante).
   Un entrepôt donné n'utilise **qu'un seul** des deux modes à la fois.

2. **Le stock d'un entrepôt n'est PAS la somme des stocks de ses emplacements.** Il n'y a pas de colonne dénormalisée, pas d'agrégat, pas de calcul `SUM(quantity)`. `ProductWarehouseLocationStock` n'a pas de `warehouse_id` ; l'entrepôt est dérivé par `location.warehouse`.

3. **Aucune synchronisation** (ni observer, ni event, ni listener, ni service). Le seul endroit où les deux modèles sont manipulés ensemble est `ProductStockMovementService` :
   - `lockStock()` / `lockStockByKey()` choisissent **soit** `ProductWarehouseLocationStock` (si un emplacement est fourni / mode location), **soit** `ProductWarehouseStock` (mode warehouse), et **jamais les deux**.
   - `receipt()` / `issue()` / `transfer()` modifient le stock du niveau actif, puis écrivent un `ProductStockMovement`.
   - Aucun de ces chemins n'écrit dans l'autre table.

4. **Ce qui se passe quand on ajoute/retire/ajuste du stock sur un emplacement** : seule la ligne `product_warehouse_location_stocks` concernée change. Le stock par entrepôt (`product_warehouse_stocks`) n'est **pas** affecté (aucun code ne le met à jour).

5. **Suppression d'un emplacement** :
   - `ProductWarehouseLocation` a `$dependentRelations = ['children']` → la suppression (soft delete) via `destroy_function` **ne bloque pas** s'il existe des stocks (seuls les enfants bloquent).
   - Soft delete de l'emplacement : la ligne emplacement reste en base (deleted_at), ses `product_warehouse_location_stocks` **subsistent** (pas de cascade au soft delete).
   - Force delete de l'emplacement : la contrainte FK `cascadeOnDelete` supprime alors ses `product_warehouse_location_stocks` au niveau DB.
   - Dans tous les cas, le stock par entrepôt n'est pas recalculé.

6. **Transferts** : gérés uniquement par `ProductStockMovementService::transfer()`, entre deux stocks (entrepôt ou emplacement), avec verrouillage ordonné (`sortStockKeys`) pour éviter les interblocages, refus si source=destination, et deux mouvements `Transfer` liés par un `operation_uuid` commun.

7. **Protections** : transactions DB partout ; `quantity >= 0` (validation + service) ; refus doublon `(location_id, product_variant_id)` ; `lockForUpdate()` dans les mouvements ; `assertLocationTracked` (mode location obligatoire) ; `assertWarehouseMatchesLocation` (cohérence emplacement/entrepôt).

> ⚠️ À noter : `ProductWarehouseService::assertStockModeSwitchIsSafe` empêche de passer un entrepôt en mode `warehouse` s'il possède déjà des stocks par emplacement (`stock_mode_switch_has_location_stock`), et inversement (refus `location` si stock global existe). C'est le seul « lien » indirect : un garde-fou de cohérence de mode, pas une synchronisation de quantités.

---

## 5. Conventions et particularités

- Nommage miroir des autres modules stocks : `ProductWarehouseLocationStock*`, routes `backend.product-warehouse-location-stocks.*`, permissions `product-warehouse-location-stocks.*`.
- Binding par **uuid** ; `restore`/`force_destroy` par `{uuid}` explicite.
- Traductions centralisées (controller/service/validation), racine `warehouseLocationStocks`.
- `warehouse()` est une **méthode dérivée** (pas une BelongsTo) : `location?->warehouse`.
- Garde-fou supplémentaire `assertWarehouseMatchesLocation` (sécurité : ne pas faire confiance au `warehouse_id` du navigateur).
- DataTable locale + i18n fr-FR/en-GB ; audits/logs cliquables dans l'index (comme produits).
- **Bug probable** : `trashed.blade.php` itère sur `$productWarehouseLocationStocks` (non fourni) au lieu de `$stocks`.

---

## 6. Liens avec emplacement / variante / entrepôt

- **Emplacement** : `location_id` FK → `product_warehouse_locations` (cascade). Sélecteur `create` filtré sur emplacements dont l'entrepôt est en mode `location`. `ProductWarehouseLocation::stocks()`.
- **Variante / produit** : `product_variant_id` FK → `product_variants` (cascade). `variant.product` pour affichage. `ProductVariant::locationStocks()`. SKU globalement unique.
- **Entrepôt** : **pas de FK directe** ; dérivé par `location.warehouse`. Le stock n'est autorisé que si l'entrepôt parent est en mode `Location`. Affiché dans l'index et le show via `location.warehouse`.

---

## 7. Mémorisation

Système **mémorisé** via `docs/warehouse-location-stocks-analysis.md`. La phase suivante
(analyse des stocks par emplacement de boutique + comparaison + alignement) pourra s'y référer.
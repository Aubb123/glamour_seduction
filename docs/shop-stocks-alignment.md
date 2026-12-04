# Alignement — Stocks par boutique (`product_shop_stocks`) sur Stocks par entrepôt

> Référence = stocks par entrepôt (`docs/warehouse-stocks-analysis.md`).
> Cette phase (étape 2) est en **lecture seule** : aucun fichier modifié.
> La boutique est la cible ; l'entrepôt ne doit **jamais** être modifié.

---

## 1. Fichiers lus (stocks boutique)

### Migration
- `database/migrations/2026_11_29_000003_create_product_shop_stocks_table.php`
  - Aucune migration ultérieure ne modifie `product_shop_stocks` (vérifié par recherche sur `shop_stocks` dans `database/migrations/`).

### Modèle
- `app/Models/ProductShopStock.php`
- `app/Models/ProductShop.php` (boutique, liée)
- `app/Models/ProductVariant.php` (variante, liée — `shopStocks()`)
- `app/Traits/HasModelBehaviors.php` (traits communs)

### Contrôleur
- `app/Http/Controllers/V1/ProductShopStockController.php`

### Service
- `app/Services/V1/Controllers/ProductShopStockService.php`
- `app/Services/V1/Controllers/ProductShopService.php` (lié : `assertStockModeSwitchIsSafe`)

### Form Requests
- `app/Http/Requests/V1/Products/ShopStocks/StoreProductShopStockRequest.php`
- `app/Http/Requests/V1/Products/ShopStocks/UpdateProductShopStockRequest.php`

### Enum
- `app/Enums/Products/Shops/ProductShopStockTrackingMode.php`

### Routes
- `routes/web.php` (l. 50, 638-653)

### Vues Blade
- `resources/views/v1/backend/pages/products/shop-stocks/index.blade.php`
- `.../shop-stocks/create.blade.php`
- `.../shop-stocks/edit.blade.php`
- `.../shop-stocks/show.blade.php`
- `.../shop-stocks/trashed.blade.php`
- `.../shop-stocks/partials/_index-table.blade.php`
- `.../shop-stocks/partials/_show-start.blade.php`
- `.../shop-stocks/partials/_show-navigation.blade.php`
- `.../shop-stocks/partials/_show-end.blade.php`
- `.../shop-stocks/others/audits.blade.php`
- `.../shop-stocks/others/activity-logs.blade.php`

### Traductions
- `lang/en/v1/backend/views/pages/products/shop-stocks/messages/shop-stocks-messages-controller.php`
- `.../shop-stocks-messages-service.php`
- `.../shop-stocks-messages-validation.php`
- `lang/fr/.../shop-stocks-messages-controller.php`
- `.../shop-stocks-messages-service.php`
- `.../shop-stocks-messages-validation.php`

### Tests
- `tests/Feature/ProductShopStocksTest.php`

### Permissions / Menu / Seeders
- `database/seeders/PermissionSeeder.php` (l. 72, 250-256)
- `app/Helpers/Web/Backend/BackendHelper.php` (menu l. 586)
- `database/seeders/DatabaseSeeder.php` (l. 82-85 — aucun `ProductShopStockSeeder`)
- `database/factories/` — **aucun** `ProductShopStockFactory`

---

## 2. Tableau comparatif (catégorie de chaque différence)

Légende : **1** = spécifique légitime à conserver · **2** = écart à corriger · **3** = amélioration possible côté entrepôt (signalée, non appliquée).

| Couche | Élément | Entrepôt (réf.) | Boutique (cible) | Catégorie | Commentaire |
|---|---|---|---|---|---|
| Migration | Table / colonnes | `warehouse_id`, `product_variant_id`, `quantity` int default 0, uuid, timestamps, softDeletes | `shop_id`, `product_variant_id`, `quantity` int default 0, uuid, timestamps, softDeletes | 1 | `shop_id` vs `warehouse_id` = spécifique. Types/format identiques. |
| Migration | Unicité | `pws_warehouse_variant_unique(warehouse_id, product_variant_id)` | `pss_shop_variant_unique(shop_id, product_variant_id)` | 1 | Même logique, nom/préfixe adapté. |
| Migration | Index | `pws_variant_index(product_variant_id)` | `pss_variant_index(product_variant_id)` | 1 | Idem. |
| Modèle | Traits | `HasModelBehaviors` | `HasModelBehaviors` | — | Identique. |
| Modèle | fillable/casts/routeKey | `warehouse_id, product_variant_id, quantity` ; cast int ; uuid | `shop_id, product_variant_id, quantity` ; cast int ; uuid | 1 | `shop_id` spécifique. |
| Modèle | Relations | `warehouse()`, `variant()` | `shop()`, `variant()` | 1 | `shop()` spécifique. |
| Modèle | Scope | `scopeWarehouseTracked` (mode `warehouse`) | `scopeShopTracked` (mode `shop`) | 1 | Logique identique, libellé adapté. |
| Contrôleur | Méthodes | 12 méthodes `backend_product_warehouse_stocks_*` | 12 méthodes `backend_product_shop_stocks_*` | 1 | Structure identique. |
| Contrôleur | `create()` filtre | `where('stock_tracking_mode','warehouse')` | `where('stock_tracking_mode','shop')` | 1 | Adapté. |
| Contrôleur | `stockLabel()` | `"{sku} @ {warehouseName}"` | `"{sku} @ {shopName}"` | 1 | Adapté. |
| Contrôleur | `trashed()` variable | passe `compact('stocks')` | passe `compact('stocks')` | — | **Identique** (voir §4 bug commun). |
| Service | `store/update/destroy` | transaction + `assertWarehouseTracked` + refus doublon + refus qty<0 | transaction + `assertShopTracked` + refus doublon + refus qty<0 | 1 | Logique identique. |
| Service | `assertShopTracked` | `assertWarehouseTracked` (mode Warehouse) | `assertShopTracked` (mode Shop) | 1 | Adapté. |
| Form Requests | Règles/messages | `warehouse_id`, `product_variant_id`, `quantity` | `shop_id`, `product_variant_id`, `quantity` | 1 | Adapté. Update = `quantity` seul (identique). |
| Routes | 12 routes | `backend.product-warehouse-stocks.*` | `backend.product-shop-stocks.*` | 1 | Même structure/middlewares. |
| Vues | index/create/edit/show/trashed/partials | — | — | 1 | Rendu identique (libellés « Boutique »). |
| Vues | `trashed.blade.php` | itère `$productWarehouseStocks` (bug) | itère `$stocks` (correct) | 3 | **La boutique est correcte** ; entrepôt a un bug (non touché). |
| Traductions | controller/service/validation | racine `warehouseStocks` | racine `shopStocks` | 1 | Clés identiques, libellés adaptés. EN/FR cohérents. |
| Permissions | `product-shop-stocks` | `product-warehouse-stocks` | `product-shop-stocks` (+ audits/activity_logs) | 1 | Identique. Moderator: index/show/create/store/edit/update. |
| Menu | Entrée sidebar | « Stocks par entrepôt » (groupe Entrepôt) | « Stocks par boutique » (groupe Boutique) | 1 | Adapté. |
| Seeder | `ProductShopStockSeeder` | `ProductWarehouseStockSeeder` | **absent** | 2 | Écart : entrepôt a un seeder, pas la boutique. |
| Factory | `ProductShopStockFactory` | `ProductWarehouseStockFactory` | **absente** | 2 | Écart : entrepôt a une factory, pas la boutique. |
| Tests | Couverture fonctionnelle | 7 tests (dont update + validation FK) | 8 tests (update + validation FK inclus) | 3 | Boutique ≥ entrepôt (mieux). |
| Service boutique | `assertStockModeSwitchIsSafe` (passage `shop`→`location`) | vérifie aussi `location`→`warehouse` (stock emplacement) | vérifie seulement `shop`→`location` | 1 | Différence **justifiée** : pas de table `product_shop_location_stocks` (commentaire explicite). |
| DatabaseSeeder | Enregistrement seeder | `ProductWarehouseStockSeeder` | aucun seeder à enregistrer | 2 | Conséquence de l'absence de seeder. |

---

## 3. Plan d'alignement ordonné (catégorie 2 uniquement)

> Aucune migration de schéma n'est nécessaire : les colonnes, types, index et contraintes sont déjà alignés. Aucun risque de perte de données.

### Lot 1 — Migrations
- **Aucune action.** Schéma déjà identique (hors `shop_id` vs `warehouse_id`, spécifique légitime).

### Lot 2 — Modèle / Form Requests / Services
- **Aucune action.** Modèle, requests et service sont des miroirs fidèles de l'entrepôt.

### Lot 3 — Contrôleur / routes / permissions
- **Aucune action.** Déjà alignés.

### Lot 4 — Vues Blade
- **Aucune action.** Rendu identique. (Le bug `trashed` de l'entrepôt est catégorie 3, non corrigé.)

### Lot 5 — Traductions (EN/FR)
- **Aucune action.** Clés et libellés déjà cohérents.

### Lot 6 — Menu / seeders / factories / autres
1. **Créer `database/factories/ProductShopStockFactory.php`**
   - Miroir de `ProductWarehouseStockFactory` : `shop_id` = `ProductShop::factory()`, `product_variant_id` = `ProductVariant::factory()`, `quantity` = 0..9999.
   - Raison : aligner la présence d'une factory (catégorie 2).
   - Risque : nul (fichier neuf, non appelé en prod).
2. **Créer `database/seeders/ProductShopStockSeeder.php`**
   - Miroir de `ProductWarehouseStockSeeder`, ciblant des boutiques en mode `shop` (codes à définir), `updateOrCreate` sur `(shop_id, product_variant_id)`.
   - Raison : aligner la présence d'un seeder (catégorie 2).
   - Risque : faible (données de démo). **Point de décision** : quels codes de boutiques / SKU utiliser ? (voir §5).
3. **Modifier `database/seeders/DatabaseSeeder.php`**
   - Ajouter `ProductShopStockSeeder::class` après les seeders boutique existants.
   - Risque : faible (exécution `db:seed`).

---

## 4. Points d'attention / bugs

- **Bug commun (catégorie 3, non corrigé)** : `warehouse-stocks/trashed.blade.php` itère sur `$productWarehouseStocks` (non fourni par le contrôleur qui passe `$stocks`). La version boutique utilise correctement `$stocks`. → La boutique est **meilleure** ; on ne touche pas à l'entrepôt.
- **Soft delete + contrainte d'unicité** : les deux systèmes ont exactement le même comportement (soft delete via `destroy_function`, unique sur `(shop_id|warehouse_id, product_variant_id)`). Aucun écart.
- **Concurrence / quantités** : les deux services sont transactionnels, refusent `quantity < 0`, refusent les doublons. Aucun écart.
- **Historique** : les deux reposent sur audits + activity logs (pas de table de mouvements dédiée dans ce périmètre). Aucun écart.

---

## 5. Points nécessitant ta décision

1. **Seeder boutique** : les stocks par entrepôt ciblent des entrepôts `RET-01` / `TRA-01` et des SKU `MAGIC-*`. Pour la boutique, je n'ai pas trouvé de codes de boutiques de référence dans les seeders. **Quels codes de boutiques et quels SKU dois-je utiliser ?** (Ou préfères-tu un seeder vide / désactivé ?)
2. **Portée de l'alignement** : hormis l'ajout factory + seeder, **aucun écart de catégorie 2** n'a été trouvé (le système boutique est déjà un miroir fidèle). Confirmes-tu que l'étape 3 se limitera à ces ajouts (lots 6) ?

---

## 6. Confirmation

- Étape 2 terminée, `docs/shop-stocks-alignment.md` créé.
- En attente de ta validation avant l'étape 3 (implémentation).
# Alignement — Stocks par emplacement de boutique (`product_shop_location_stocks`)

> Référence = stocks par emplacement d'entrepôt (`docs/warehouse-location-stocks-analysis.md`).
> Cette phase (étape 2) est en **lecture seule** : aucun fichier modifié.

---

## 1. Constat critique : le système boutique n'existe pas

Contrairement à la prémisse de la mission (« un système complet est déjà développé et
fonctionnel »), **le système de stocks par emplacement de boutique est totalement
absent du code**. Vérifications effectuées (lecture réelle, pas de supposition) :

- **Aucune migration** `product_shop_location_stocks` (recherche `shop_location` dans
  `database/migrations/` → seules `product_shop_locations` et
  `product_shop_location_translations` existent).
- **Aucun modèle** `ProductShopLocationStock` (recherche `ShopLocationStock` → 0 résultat).
- **Aucun contrôleur / service / form requests / routes / vues / traductions /
  seeder / factory / test** liés à ces stocks.
- `app/Models/ProductShopLocation.php` n'a **pas** de relation `stocks()`.
- `app/Models/ProductVariant.php` n'a **pas** de relation vers un stock par
  emplacement de boutique (seuls existent `shopStocks()` → `product_shop_stocks` et
  `locationStocks()` → `product_warehouse_location_stocks`).
- Seule mention du concept : un commentaire dans
  `app/Services/V1/Controllers/ProductShopService.php:237` :
  > « (pas de table product_shop_location_stocks), donc rien à vérifier ici pour l'instant. »

**Conclusion : il n'y a rien à comparer ni à aligner.** L'intégralité du système doit
être **créée de zéro**, en miroir du système d'entrepôt (référence).

---

## 2. Fichiers lus (pour établir ce constat)

- `docs/warehouse-location-stocks-analysis.md` (référence)
- `app/Services/V1/Controllers/ProductShopService.php` (commentaire l. 237)
- `app/Models/ProductShopLocation.php` (pas de `stocks()`)
- `app/Models/ProductVariant.php` (relations existantes)
- `routes/web.php` (aucune route `shop-location-stocks`)
- `database/migrations/` (aucune migration `product_shop_location_stocks`)
- Recherche globale `product_shop_location_stocks` / `ShopLocationStock` /
  `shop-location-stocks` → uniquement le commentaire ci-dessus + le doc
  `docs/shop-stocks-alignment.md`.

---

## 3. Tableau comparatif

| Couche | Entrepôt (réf.) | Boutique (cible) | Catégorie |
|---|---|---|---|
| Migration | `product_warehouse_location_stocks` | **absente** | 2 (à créer) |
| Modèle | `ProductWarehouseLocationStock` | **absent** | 2 (à créer) |
| Contrôleur | `ProductWarehouseLocationStockController` (12 méthodes) | **absent** | 2 (à créer) |
| Service | `ProductWarehouseLocationStockService` | **absent** | 2 (à créer) |
| Form Requests | Store/Update | **absentes** | 2 (à créer) |
| Routes | 12 routes `...product-warehouse-location-stocks.*` | **absentes** | 2 (à créer) |
| Vues | 11 vues Blade | **absentes** | 2 (à créer) |
| Traductions | controller/service/validation (EN/FR) | **absentes** | 2 (à créer) |
| Permissions | `product-warehouse-location-stocks` | **absente** | 2 (à créer) |
| Menu | « Stocks par emplacement » (groupe Entrepôt) | **absent** | 2 (à créer) |
| Seeder / Factory / Test | présents | **absents** | 2 (à créer) |
| Relation `stocks()` sur le modèle parent | `ProductWarehouseLocation::stocks()` | **absente** sur `ProductShopLocation` | 2 (à ajouter) |
| Relation sur `ProductVariant` | `locationStocks()` | **absente** pour boutique | 2 (à ajouter) |

---

## 4. Plan d'alignement (création complète, à valider)

> ⚠️ Ce n'est pas une simple correction : c'est la **création de tout un module**
> (schéma + code + vues + traductions + permissions + menu + tests).

1. **Migration** `..._create_product_shop_location_stocks_table.php`
   - Miroir de l'entrepôt : `shop_location_id` (FK `product_shop_locations` cascade),
     `product_variant_id` (FK `product_variants` cascade), `quantity` int default 0,
     uuid, timestamps, softDeletes ; unique `psls_location_variant_unique` +
     index `psls_variant_index`.
   - **Décision requise** : nom de la colonne de rattachement (`location_id` comme
     l'entrepôt, ou `shop_location_id` ?). L'entrepôt utilise `location_id`.
2. **Modèle** `ProductShopLocationStock` (miroir, `shop()` dérivé de `location.shop`).
3. **Form Requests** Store/Update.
4. **Service** `ProductShopLocationStockService` (store/update/destroy + gardes).
5. **Contrôleur** `ProductShopLocationStockController` (12 méthodes).
6. **Routes** `backend.product-shop-location-stocks.*` + permissions.
7. **Vues** Blade (index/create/edit/show/trashed/partials/others).
8. **Traductions** EN/FR (racine `shopLocationStocks`).
9. **Permissions** `PermissionSeeder` + **menu** `BackendHelper`.
10. **Relations** : `ProductShopLocation::stocks()`, `ProductVariant::shopLocationStocks()`.
11. **Seeder / Factory / Test**.

---

## 5. Points nécessitant ta décision (STOP)

1. **Confirmation du constat** : le système boutique n'existe pas. Veux-tu bien que
   je le **crée entièrement** (et non l'« aligner ») ?
2. **Nom de colonne** : `location_id` (identique à l'entrepôt) ou `shop_location_id`
   (plus explicite côté boutique) ?
3. **Portée** : création complète (migration → tests) en une fois, ou par lots
   successifs avec validation à chaque lot ?
4. **Synchronisation avec le stock global** : côté entrepôt, il n'y a **aucune**
   synchronisation entre stock par emplacement et stock par entrepôt (modes exclusifs).
   Confirms-tu que la boutique doit reproduire ce comportement (pas de sync) ?

En attente de ta validation avant toute création (étape 3).
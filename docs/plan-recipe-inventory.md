# Plan: Recipe-driven inventory & real cost (Định lượng món → trừ kho tự động)

Status: proposal — nothing built yet. Written 2026-12-21 against the current `main`.

## 1. Goal

When a drink is paid, the system knows exactly which ingredients it used, takes them out of stock,
and records the real cost of that sale. From that we get:

- stock that stays roughly right between counts (instead of being fixed by hand every Kiểm kho);
- product cost price calculated from ingredients, so profit reports are true;
- a **Hao hụt (shrinkage)** report: what should be left vs what was counted;
- low-stock warnings driven by real usage, plus "days of stock left".

## 2. What exists today (and the gaps)

| Area | Today | Gap for this feature |
|---|---|---|
| Recipes (`recipes`, `recipe_ingredients`) | Ingredients from stock items **or** sub-recipes; quantity in the item's base unit (g/ml…); `yield_quantity` + `yield_unit`; `Recipe_model::compute_total_cost()` handles sub-recipes + cycles | Not linked to products. 12 recipes, mostly prep/toppings — most drinks have no recipe |
| Stock items (`inventory_items`) | `qty_on_hand` counted in the **stock unit** (`unit_id`: Gói, Chai, Hộp…); `base_unit` (g/ml/…) + `base_unit_cost` per base unit | **No conversion** "1 Chai = 1000 ml". 114 of 158 items have no base unit/cost. `qty_on_hand` is DECIMAL(12,2) — too coarse for 40 ml out of a 1000 ml bottle (0.04) or 7 g out of 500 g (0.014) |
| Stock movements (`stock_transactions`) | IN / OUT (to a dispense point: Bar, Bếp) / ADJUST (Kiểm kho sets counted qty, stores the delta). `create_out()` refuses to go below 0 | No link to orders; no "sale" source |
| Products (`products`) | `cost_price` typed by hand (2 of 36 have one); `track_inventory` flag exists but **nothing uses it** | No ingredient list per product |
| Orders | All payments go through `Pos_service::pay()` (web POS `Orders::pay` + app `Api_pos::pay`); legacy `Api_payment::create` marks paid on its own. `order_items.cost_price` is snapshotted when an item is added (`Pos_service` ~line 274). PAID orders can be deleted (`Order_model::delete_order`) | Nothing touches stock on sale or on delete |
| Reports | Products / categories reports use `order_items.cost_price` | Accurate only if cost is accurate |
| Alerts | Telegram low-stock (`Telegram_notifier`, `Stock::_notify_low_stock`) after manual stock changes | Not triggered by sales |

## 3. Design

### 3.1 Data model — migration `020_recipe_inventory`

1. **Unit conversion** — `inventory_items.base_per_unit DECIMAL(14,4) NULL`
   "1 *stock unit* = N *base unit*", e.g. Sinh tố Ổi 1 Chai = 1000 ml; Bột khoai môn 1 Gói = 500 g.
   When base unit = stock unit (e.g. both "gói"), it's 1.
2. **Precision** — `inventory_items.qty_on_hand`, `low_stock_threshold` and `stock_transactions.qty`
   → `DECIMAL(14,4)`. Screens keep showing 2 decimals; the database keeps 4 so small deductions add up correctly.
3. **Product ingredient list** — new table `product_components`
   `id, product_id, inventory_item_id NULL, recipe_id NULL, quantity DECIMAL(12,3), sort_order, created_at`
   Exactly one of `inventory_item_id` / `recipe_id` is set (same idea as `recipe_ingredients`).
   - Stock item → quantity in the item's **base unit** (e.g. 20 ml sữa đặc).
   - Recipe → quantity in the recipe's **yield unit** (e.g. 40 ml of "Cà phê Fin - Cốt", or 1 ly of "Kem muối").
   So "Cà phê sữa" = 40 ml Cốt cà phê + 20 ml sữa đặc + 1 cái ly + 1 cái ống hút — no need to create a recipe per drink.
4. **Cost mode** — `products.cost_mode ENUM('MANUAL','RECIPE') DEFAULT 'MANUAL'`.
   RECIPE: `cost_price` is recalculated from components; MANUAL: as today.
5. **Link stock moves to sales** — `stock_transactions`:
   - `source` enum gains `'SALE'`;
   - new `order_session_id INT UNSIGNED NULL` + index;
   - a sale writes OUT rows; deleting a paid order writes IN rows with the same `order_session_id` (reversal).
6. **Settings** — `stock_auto_deduct`: `off` | `dry_run` | `on` (see rollout).

### 3.2 The deduction engine — new library `Stock_consumption`

- `explode($product_id, $qty)` → `[item_id => base_qty]`
  Walks `product_components`; for a recipe component multiplies by `quantity / recipe.yield_quantity` and
  recurses into its ingredients (sub-recipes included). Reuses the cycle guard idea from `compute_total_cost()`.
  Results cached per request.
- `consume_order($order_id, $user_id)` — called **inside `Pos_service::pay()`**, in the same DB transaction as the payment:
  1. Skip if SALE rows already exist for this order (idempotent — a retried payment can't deduct twice).
  2. Sum `explode()` over all ACTIVE `order_items`.
  3. Convert to stock units: `base_qty / base_per_unit`.
  4. `UPDATE inventory_items SET qty_on_hand = qty_on_hand - x` — **allowed to go negative** (a sale must never be blocked by stock data; negative stock shows in red as "cần kiểm kho").
  5. Insert one OUT row per item (`source = SALE`, `batch_id = 'sale-<order_id>'`, note = order no).
  6. Items with no `base_per_unit`, or recipes with no yield, are **skipped** and listed in a "Thiếu thiết lập" log.
  7. After commit: Telegram low-stock alert for items that just crossed their threshold (move `_notify_low_stock` from `Stock` into a shared place).
- `reverse_order($order_id, $user_id)` — called from `Order_model::delete_order()` for PAID orders, before deleting: writes IN rows that undo exactly the SALE rows of that order.
- Legacy `Api_payment::create` is switched to call `Pos_service::pay()` so there is one payment path.
- `dry_run` mode: steps 1–6 write to a `stock_consumption_preview` log only; stock is not changed.

### 3.3 Real cost price

- `Product_model::compute_cost($product_id)` = Σ components (stock item: `quantity × base_unit_cost`; recipe:
  `quantity × recipe_total_cost / yield_quantity` via `compute_total_cost`). Returns `complete = false` if any piece lacks a cost.
- Stored in `products.cost_price` for RECIPE products, recalculated when:
  the product's components change; a stock item's cost / `base_per_unit` changes; a recipe's ingredients or yield change
  (find the affected products by walking up `product_components` → `recipe_ingredients.source_recipe_id`).
  Also a "Tính lại giá vốn" button for all products.
- `order_items.cost_price` snapshot keeps working unchanged — it just gets a correct number.
- Nice extra on the stock item form: "Giá nhập 1 Chai = 109.000đ" → fills `base_unit_cost = 109.000 / 1000 = 109 đ/ml`.

### 3.4 Admin screens

1. **Stock item form** (`/me/inventory/items/...`): new "Quy đổi: 1 *Chai* = [1000] *ml*" field, and the purchase-price helper.
2. **Product form** (`/me/products/...`): new **"Định lượng (1 phần bán)"** section:
   rows of [stock item or recipe] + quantity + unit label, search box reusing `Inventory_item_model::search`
   and the recipe list; live cost, profit and margin vs selling price; switch "Giá vốn: Theo định lượng / Nhập tay".
3. **Setup checklist** — `/me/inventory/setup` ("Thiết lập định lượng"), the most important screen for rollout:
   progress bars and fix-it links for
   - stock items missing base unit / conversion / cost,
   - active products with no Định lượng,
   - recipes used by products but missing yield,
   - products whose cost is incomplete.
4. **Excel import/export of Định lượng** (optional, phase 2): one sheet `SKU món | SKU nguyên liệu / tên công thức | số lượng`, reusing `Xlsx_reader` / `Xlsx_writer`.
5. Stock history (`/me/stock/history`): SALE rows grouped per order, with a link to the order.

### 3.5 Reports (Báo cáo menu, `Report_model::REPORTS` + permissions)

1. **Hao hụt nguyên liệu (shrinkage)** — once sales deduct stock, the ADJUST delta written by each Kiểm kho
   *is* the shrinkage: counted − what the system expected. The report sums ADJUST deltas per item for a period
   × `base_unit_cost` → value lost, by item and category, worst first. Negative = missing (waste, over-pouring, theft);
   positive = over-counted or wrong Định lượng.
2. **Tiêu thụ nguyên liệu (usage)** — SALE quantities per item per day/week; average daily use;
   **days of stock left** = `qty_on_hand / avg daily use`; "Cần nhập" list sorted by days left. Export to Excel.
3. Existing **Báo cáo hàng hóa / danh mục** profit figures become accurate automatically; add a column flag
   "giá vốn chưa đủ" for lines whose cost was incomplete.

## 4. Rollout (safe, reversible)

1. Ship migration + screens with `stock_auto_deduct = off`. Nothing changes for staff.
2. Fill in setup data using the checklist (owner/admin, ~1–2 sessions): conversions + costs for the ~40 items
   actually used in drinks first; Định lượng for the best-selling products first.
3. Switch to `dry_run` for ~1 week: sales are logged as "would deduct", stock untouched.
   Compare the preview with a real count; fix Định lượng that look wrong.
4. Do a full **Kiểm kho** in the evening, switch to `on` the next morning. Past orders are **not** back-filled.
5. After 1–2 weeks: first Hao hụt report.
6. Off switch: setting back to `off` stops deductions immediately; SALE rows stay in history.

## 5. Decisions needed from you

1. **Manual "Xuất kho" to Bar/Bếp** — today staff move packs from the store room to the bar with OUT.
   If sales also deduct, those ingredients would be counted twice. Options:
   - **(Recommended)** for items used in Định lượng, "Xuất kho" only allows *reasons* like Hỏng/Hết hạn/Đồ uống nhân viên/Khác
     (real losses), not "to Bar" — consumption comes from sales only;
   - or track two locations (Kho / Quầy) — more accurate but doubles the counting work. Not recommended now.
2. **When to deduct** — at payment (**recommended**: cancelled/abandoned orders don't touch stock) vs when sent to the kitchen.
3. **Negative stock** — allow it and flag (**recommended**) vs block the sale (bad at a busy counter).
4. **Cost price** — when a product has Định lượng, use the calculated cost by default (**recommended**, with "Nhập tay" override).
5. **Non-food items** (cups, straws, lids) — include them in Định lượng? Recommended yes: cheap to add, and they're a real cost.

## 6. Work breakdown & estimate

| # | Piece | Estimate |
|---|---|---|
| 1 | Migration 020 (conversion, precision, `product_components`, cost mode, SALE source, setting) + backup/restore check | 0.5 day |
| 2 | Stock item form: conversion + purchase-price helper | 0.5 day |
| 3 | Product form: Định lượng editor + live cost/margin; `Product_model::compute_cost` + recalculation triggers | 1.5 days |
| 4 | `Stock_consumption` library: explode, consume, reverse, dry-run; hook into `Pos_service::pay`, `delete_order`, `Api_payment` | 1.5 days |
| 5 | Setup checklist screen | 0.5 day |
| 6 | Reports: Hao hụt, Tiêu thụ + days left; flag in existing reports | 1.5 days |
| 7 | Telegram alert after sale; stock history SALE grouping | 0.5 day |
| 8 | Testing (below) + fixes | 1 day |
|   | **Total** | **≈ 7.5 days** (+1 day for Excel import of Định lượng) |

Data entry (conversions, costs, Định lượng) is done by you/your staff and is the real long pole.

## 7. Test plan

- `explode()`: direct item; recipe; recipe inside recipe; missing yield; cycle (A uses B uses A) → no infinite loop.
- Pay an order with 2× Cà phê sữa + 1× Trà sữa → exact OUT quantities in stock units; one SALE batch; payment + stock in one transaction (force a DB error → neither saved).
- Pay twice / retry → deducted once. Delete the paid order → stock restored exactly, reversal rows present.
- Item without conversion → sale succeeds, item listed in Thiếu thiết lập.
- Stock goes negative → sale succeeds, shown in red.
- Cost: change an ingredient's cost → product cost updates → new order lines snapshot the new cost; old lines unchanged.
- `dry_run` → no `qty_on_hand` change, preview rows written. `off` → nothing written.
- Kiểm kho after sales → ADJUST delta = expected shrinkage; Hao hụt report totals match.
- POS web, POS app (`/api/v1/orders/{id}/pay`) and legacy `/api/payment` all deduct.
- Telegram low-stock fires once when crossing the threshold, not on every sale.

## 8. Risks

| Risk | Mitigation |
|---|---|
| Wrong Định lượng → stock drifts, reports mislead | Dry-run week; Hao hụt report exposes bad recipes quickly; setup checklist |
| Setup data never gets finished | Roll out by best-sellers first; checklist shows % done; deduction skips incomplete items instead of failing |
| Slower checkout | One explode per order (cached), a few UPDATEs — milliseconds at this volume |
| Double counting with manual Xuất kho | Decision #1 above |
| Rounding | 4-decimal storage; reports round for display only |

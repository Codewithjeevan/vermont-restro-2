# 07 · Promotions, combos, loyalty, multi-currency, partner prices

**Goal:** remove the "web only" limits listed in `PARITY.md`, so mobile can edit every order.

| Feature | Web source | Work |
|---|---|---|
| **Promotions** | `tbl_promotions` (type 1 = % or fixed discount; else buy X get Y), `checkPromotionWithinDatePOS` | Price promos on the server inside `libs/pricing`. Free lines use `is_free=1` + `parent_food_id` (in the kitchen copy, `is_free_item` = id of the previous row). After this, mobile can edit orders that have promos (`editable` true) |
| **Combos** | `tbl_combo_food_menus`, `menu_combo_items` text | Combo detail in the item sheet and the `menu_combo_items` string; stock usage is already written |
| **Loyalty points** | `getLoyaltyPointByFoodMenu`, payment id 5, `usage_point`, `minimum_point_to_redeem`, `loyalty_rate` | Customer balance in the picker, "Pay with points" tender, server validation |
| **Multi-currency cash** | `tbl_multiple_currencies`, `currency_type=1`, register `others_currency` | Cash tender in another currency with its rate; the register summary shows it |
| **Delivery partner prices** | `tbl_outlets.delivery_price` / `tbl_food_menus.delivery_price` JSON per partner | Price by partner when order type is Delivery and a partner is chosen |

## Tests
- Pricing parity: export web sales that use each feature (promo, combo, loyalty, currency) as new fixtures. Totals must match exactly, like the 25 we have.
- Row parity in e2e for one sale of each kind.

## Done when
Every web cart can be built, edited and settled on mobile with identical totals.

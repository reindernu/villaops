# Extractor receipt JSON vs VillaOps schema (29 Nov 2026)

Compared: the `POST /extract` response and receipt profile in the Laravel Extractor technical design, against `expenses`, `vendors`, `cost_items`, `media` in `villaops-database-schema.md` (29 Nov version). **Applied 29 Nov 2026** (Reinder chose "Apply all fixes"): schema `expenses` updated with a mapping table, and the extractor design updated (category_hint in v1, image_hash and extraction_id in meta, confidence flag dropped).

## Field mapping

| Extractor field | Type in JSON | Schema target | Fit | Fix, and which side |
|---|---|---|---|---|
| `data.total` | integer, nullable, whole rupiah | `expenses.amount_minor bigint NOT NULL` | **Mismatch**: null total, and the draft exists before extraction finishes | Schema: allow `amount_minor` null while `status = draft`, required on confirm (CHECK). Mapper: if total is null but items sum, use the sum with a warning |
| `data.date` | ISO string, nullable | `expenses.incurred_on date NOT NULL` | **Mismatch** on null | Mapper: fall back to upload date and add a warning. No schema change |
| `data.merchant` | free text, nullable | `expenses.vendor_id FK vendors?` | **Gap**: text vs foreign key | Mapper: match case-insensitively on `vendors.name`; no match leaves `vendor_id` null. Schema: add `expenses.merchant_name varchar(160)?` so the raw name survives and can create a vendor on confirm |
| (none) | | `expenses.category_id NOT NULL` | **Mismatch**: extractor returns no category | Schema: `category_id` nullable for drafts, required on confirm. Mapper: use the matched vendor's `default_category_id` (or its cost item's category) |
| `category_hint` (planned v1.1) | | `expenses.cost_item_id` | **Gap**: prefilled cost items are MVP but the hint is v1.1 | Extractor: move `category_hint` into v1, with VillaOps passing its cost-item names as the allowed list. The result maps to `cost_item_id` and so to the category |
| `data.currency` | ISO code, "IDR if not stated" | `currency char(3) FK` | Fits | Mapper: reject unknown codes to a warning |
| amounts as "whole rupiah" | integer | `*_minor` (IDR exponent 0) | Fits for IDR only | Extractor: say "minor units of the receipt's currency" in the field description, or VillaOps flags any non-IDR draft. Low priority |
| `data.items[]` (raw_text, description, quantity, unit_price, total) | array | no line table | Fits as data, not as columns | Keep in `expenses.extraction` jsonb. No `expense_lines` table in the MVP |
| `data.subtotal`, `data.tax` | integer, nullable | `tax_total_minor bigint` (informational) | Fits | Map `tax` to `tax_total_minor`, 0 when null. Typed tax lines stay later |
| `data.notes` | string, nullable | `expenses.description` | Fits | Mapper: merchant + notes into description if empty |
| `warnings[]` | array | `expenses.extraction` jsonb | Fits | Show as the warning chip in the Inbox |
| `meta.provider/model/cached/ms`, `profile_version` | object | `expenses.extraction` jsonb | Fits | Store the whole response |
| (none) | | `fx_rate`, `amount_base_minor` NOT NULL | Fits | Mapper: rate 1 and base = amount for IDR |
| (none) | | `paid_by`, `bearer`, `reimbursable` | Fits | Defaults from villa settings, not the extractor |
| confidence flag | promised in the design's scope, **missing** from the response example | schema comment says "output and confidence" | **Inconsistent** inside the extractor design | Extractor: add `confidence` (high / low) to the response, or drop it from scope and rely on warnings. Recommend: drop, warnings are enough |

## Receipt image reference

- The response carries no image hash, cache key or extraction id. VillaOps cannot link a draft to the cached result or rerun one receipt with `fresh=1` cleanly. **Extractor:** add `meta.image_hash` and `meta.extraction_id` to the response. **Schema:** keep them in `expenses.extraction`.
- VillaOps stores the original upload as a `media` row (collection `receipt`). iPhone photos are HEIC, which most browsers cannot show, and the owner view shows receipt photos. **VillaOps:** add a MediaLibrary JPEG conversion (Imagick with libheif, already needed on the server). The extractor's own prepared copy stays inside the extractor.

## Errors

`502 provider_failed` and `503 provider_busy` map to `extraction_status = failed`; the draft stays with what the manager types. `422 invalid_upload` should be caught before upload by the app. No schema change.

## Recommended changes

Schema (VillaOps side):
1. `expenses.amount_minor` and `category_id` nullable while draft, required on confirm.
2. `expenses.merchant_name varchar(160)?`.
3. Note that `extraction` stores the full response including `image_hash` and `extraction_id`.

Extractor design:
1. Move `category_hint` with a caller-supplied list into version 1.
2. Add `meta.image_hash` and `meta.extraction_id` to the response.
3. Resolve the confidence flag (recommend: drop from scope).
4. Optional: word amounts as minor units of the receipt's currency.

VillaOps code only (no doc change beyond the tech plan's mapper note): vendor matching by name, date fallback, sum fallback, JPEG conversion for receipt media.

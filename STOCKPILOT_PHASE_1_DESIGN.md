# StockPilot Phase 1 — Approved inventory design

## Scope and status

The Phase 1 business rules have been approved. This document records the design and migration plan. Application code, migrations and database records are unchanged. Implementation remains subject to the subsequent phase checkpoints.

## Schema design

Retain existing table names, identifiers, relationships and inventory balances.

| Table | Proposed addition or change | Existing data treatment |
|---|---|---|
| `categories` | `is_active` boolean, default true | Existing categories active |
| `suppliers` | `notes` nullable text | Leave null |
| `products` | `brand_name` nullable string(150), `barcode` nullable unique string(100), `strength` and `dosage_form` nullable string(100), `description` nullable text | Leave unknown values null |
| `products` | `track_expiry` boolean, default true | Existing products retain expiry tracking |
| `batches` | `manufacturing_date` nullable date; allow null `expiry_date` | Preserve existing dates and quantities |
| `batches` | Consider `unit_cost` decimal(12,2) in place of decimal(10,2) | Preserve existing amounts; widen only with coordinated validation |
| `stock_movements` | `reason` nullable string; nullable `user_id` relationship once the account design is available | Preserve unknown historical values |

Preserve SKU uniqueness, category and supplier relationships, the unique `(product_id, batch_number)` pair, and the existing batch lookup index. Barcode values are strings so leading zeros survive. Normalize surrounding whitespace and treat an empty barcode as null before uniqueness checks. Confirm database collation behavior when implementing uniqueness.

Manufacturer placement remains a decision to confirm before adding a field. Batch-level storage is recommended when manufacturers may differ across batches. Preserve existing cost-matching behavior until a different valuation rule is approved.

## Inventory rules

- Product totals are derived from batch balances. Physical stock includes all remaining units. Available stock includes units eligible for normal issue. Expired stock is physical stock whose expiry date is before today.
- A tracked product requires an expiry date on new receipts. An explicitly non-expiring product may omit it. Changing tracking must preserve existing dates and requires review when dated batches exist.
- Expiry is inclusive through the stated date. The default warning window is today through 90 days ahead. Depleted and non-expiring batches do not produce actionable expiry alerts. Use a consistent application date across views and calculations.
- Normal issuing uses eligible dated batches in earliest-expiry order, with batch ID as the tie-breaker, followed by eligible non-expiring batches. Expired stock is excluded.
- A matching receipt increases the existing batch balance. Conflicting expiry, cost or supplier information must be resolved before replenishment. Manufacturing-date conflicts need the same explicit handling.
- A stock change and its movement are recorded together. Balances cannot become negative. Corrections create new adjustments and preserve historical entries.
- Individual IN movements record receipt quantities. Avoid a second independently maintained received total.

## Movement metadata

Preserve IN, OUT and ADJUSTMENT semantics and confirm stored enum values before introducing constraints.

| OUT reason | Meaning |
|---|---|
| `sale` | Normal issue |
| `damage` | Damaged stock removal |
| `expiry` | Expired stock disposal |
| `internal_use` | Internal pharmacy use |
| `supplier_return` | Return to supplier |

Proposed adjustment reasons are `stock_count_correction`, `recording_error` and `other`. Require explanatory notes for `other`. Disposal selects the affected batch and quantity, permits expired stock, and records an OUT movement with before-and-after balances. New movements require a responsible user once Phase 2 account functionality is available. Historical unknown users and reasons stay null.

## Catalog lifecycle

Active categories are available for new product assignments. Deactivation preserves existing assignments, and reactivation restores availability. Categories with linked products remain protected from deletion. Supplier notes are optional and existing supplier status and batch relationships remain unchanged.

## Migration sequence

1. Add compatible catalog fields with safe defaults and nullable optional attributes.
2. Add batch metadata and prepare nullable expiry. Update all dependent calculations before allowing non-expiring receipts.
3. Add movement reason metadata. Introduce the user relationship after the account design is available.
4. Coordinate API and frontend changes before requiring new inputs. Preserve existing response fields and identifiers where possible.
5. In an approved test environment, compare pre-change and post-change batch balances, costs, dates, relationships and movement counts. Exercise receipt, issue, disposal and adjustment scenarios.

Do not invent historical attributes, users or reasons. Do not recalculate historical quantities as part of schema changes. Once null expiries or new metadata exist, reverting to the old schema may lose data. Plan data-preserving recovery before deployment.

## API and verification impacts

| Area | Future impact |
|---|---|
| Products | New attributes, barcode search and expiry preference |
| Categories and suppliers | Status controls and optional notes |
| Receiving | Conditional expiry and manufacturing date |
| Issuing and adjustments | Structured reasons, disposal and movement attribution |
| Batches, dashboard and alerts | Consistent date classification and 90-day default |
| Reports and history | Nullable historical metadata and complete filtered exports |

Acceptance scenarios include existing-record compatibility, duplicate barcode handling, category deactivation, non-expiring receipts, expiry boundaries, FEFO allocation, disposal, insufficient stock, transaction rollback and concurrent inventory operations. Verify that dashboard, alerts and reports agree on the same inventory.

## Remaining decisions

Confirm manufacturer placement and treatment of different purchase costs for the same batch before implementation. Confirm decimal widening is needed. Phase 2 account work precedes mandatory movement attribution. No runtime verification or database migration was performed in Phase 1.

# Shopping Streets Marketplace (Shaabyati / شعبياتي) — Technical Documentation

Pilot: Abdel Aziz Street & El Bustan Mall, Cairo, Egypt. **Architecture covers commercial district discovery, canonical shared catalog with merchant-specific offers, multi-store operations, and Open Delivery Operations (drivers, vehicle profiles, pricing & proximity matching)** alongside planned online checkout/payments and financial settlements.

> **Start here for actual project status:** Read [CURRENT_IMPLEMENTATION.md](CURRENT_IMPLEMENTATION.md) for the verified November 2026 audit (`220` passing tests, `342` routes, `35` migrations / `64` tables) and clear distinction between **implemented modules**, **index-only admin screens**, and **static storefront/checkout prototypes**.

## Reading Order & Architecture Reference

### Core Architecture & Systems
1. [SYSTEM_DESIGN.md](SYSTEM_DESIGN.md) — Product decisions and end-to-end system model.
2. [DATABASE.md](DATABASE.md) — Tables, keys, constraints, and migrations.
3. [ARCHITECTURE.md](ARCHITECTURE.md) — Laravel modules, DDD structure, and runtime.
4. [API.md](API.md) — Versioned REST contract.
5. [WORKFLOWS.md](WORKFLOWS.md) — State machines, checkout lifecycle, and failure recovery.
6. [SECURITY.md](SECURITY.md) — Access, tenant isolation, and financial security.
7. [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) — Phases and acceptance tests.
8. [STACK.md](STACK.md) — Technology stack and packages.

### Portal & Screen Specifications
9. [ADMIN.md](ADMIN.md) — Unified Admin Console (`/admin`): operations, queues, catalog/merchant moderation, taxonomy hub, commercial districts, and Open Delivery Ops (drivers, vehicles, pricing, proximity matching).
10. [MERCHANT.md](MERCHANT.md) — Merchant Workspace (`/merchant`): multi-store switcher, canonical claim & product CRUD, offer duplication, dynamic category attributes, orders + 6-digit OTP, and COD/Online ledger.
11. [MERCHANT_GUIDE.md](MERCHANT_GUIDE.md) — Merchant onboarding, listing, and REST API v1 operational guide.
12. [CUSTOMER.md](CUSTOMER.md) — Customer Storefront & Portal (`/`, `/markets`, `/customer/*`): discovery, prototype cart/checkout, orders, and streamlined security settings.
13. [PAGES.md](PAGES.md) — Master screen catalog and journey maps.
14. [ACCESS_CONTROL.md](ACCESS_CONTROL.md) — 3-tier identity model (Admin, Merchant, Customer), permission catalog, and security boundaries.
15. [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) — Active Shaabyati brand tokens (Midnight Navy `#0E1B2E`, Shaabi Orange `#E89725`), sliding auth UI, and interaction standards (supersedes [UI.md](UI.md) baseline palette).
16. [CURRENT_IMPLEMENTATION.md](CURRENT_IMPLEMENTATION.md) — Latest codebase audit (2026-11-11): implemented vs static/planned matrix, routes, DB schema, and test coverage (`220` tests).

**Implementation caution:** Payment provider capabilities, merchant-of-record obligations, commissions, tax/invoicing, and legal return policies remain launch dependencies. Do not treat example gateway behavior as confirmed provider support.

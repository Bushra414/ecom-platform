# Shopping Streets Marketplace (Shaabyati / شعبياتي) — Technical Documentation

Pilot: Abdel Aziz Street, Cairo, Egypt. **Launch includes online checkout and payment**, merchant self-registration with verification before payment activation, canonical shared catalog with merchant-specific offers, physical shopping street discovery, and product sellers first.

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
9. [ADMIN.md](ADMIN.md) — Unified Admin Console (`/admin`): operations, queues, catalog/merchant moderation, settlements, and governance (`ADM-01` to `ADM-20`).
10. [MERCHANT.md](MERCHANT.md) — Merchant Workspace (`/merchant`): stores, listings, inventory, orders, and finances (`M-01` to `M-24`).
11. [CUSTOMER.md](CUSTOMER.md) — Customer Storefront: discovery, offer comparison, cart, checkout, and account (`C-01` to `C-27`).
12. [PAGES.md](PAGES.md) — Master screen catalog and journey maps.
13. [ACCESS_CONTROL.md](ACCESS_CONTROL.md) — 3-tier identity model (Admin, Merchant, Customer), permission catalog, and security boundaries.
14. [DESIGN_SYSTEM.md](DESIGN_SYSTEM.md) — Shaabyati brand tokens (Midnight Navy `#0E1B2E`, Shaabi Orange `#E89725`), animated SVG loader, and interaction standards.
15. [CURRENT_IMPLEMENTATION.md](CURRENT_IMPLEMENTATION.md) — Codebase audit and complete implementation status: delivered screens, routes, database tables, and test coverage.

**Implementation caution:** Payment provider capabilities, merchant-of-record obligations, commissions, tax/invoicing, and legal return policies remain launch dependencies. Do not treat example gateway behavior as confirmed provider support.

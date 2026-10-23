# Shopping Streets Marketplace — Technical Documentation

Pilot: Abdel Aziz Street, Cairo. **Launch includes online checkout and payment**, merchant self-registration with verification before payment activation, canonical shared catalog with merchant-specific offers, and product sellers first.

## Reading order

1. [SYSTEM_DESIGN.md](SYSTEM_DESIGN.md) — product decisions and end-to-end system model.
2. [DATABASE.md](DATABASE.md) — tables, keys, constraints and migrations.
3. [ARCHITECTURE.md](ARCHITECTURE.md) — Laravel modules and runtime.
4. [API.md](API.md) — versioned REST contract.
5. [WORKFLOWS.md](WORKFLOWS.md) — state machines and failure recovery.
6. [SECURITY.md](SECURITY.md) — access, trust and financial security.
7. [IMPLEMENTATION_PLAN.md](IMPLEMENTATION_PLAN.md) — phases and acceptance tests.
8. [STACK.md](STACK.md) — technology choices.
9. [UI.md](UI.md) — design system and interfaces.

**Implementation caution:** Payment provider capabilities, merchant-of-record obligations, commissions, tax/invoicing, and legal return policies remain launch dependencies. Do not treat example gateway behavior as confirmed provider support.

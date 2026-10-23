# Security, Privacy and Trust — Shopping Streets Marketplace

**Status:** Baseline controls and launch acceptance requirements.  
**Threat model:** Public search, merchant self-onboarding, cross-merchant data access, checkout/payment, fraud, uploads, privileged admin actions.

## 1. Authentication

- Web: Laravel session authentication, secure HttpOnly SameSite cookies, CSRF protection, HTTPS-only.
- Mobile: Sanctum per-device revocable tokens stored in platform secure storage; token rotation/revocation strategy and lost-device logout.
- Account verification: phone/email ownership as appropriate, throttled OTP and login endpoints, secure password reset.
- Privileged admins and financial operators: MFA requirement, short session lifetime, reauthentication for high-risk actions.
- Avoid credential/token exposure in query strings, logs or analytics events.

## 2. Authorization and tenant isolation

**Merchant is the tenant security boundary.** Store is an optional subordinate scope. Roles include customer, merchant owner, merchant manager, merchant staff, market moderator, admin and super admin. A user may have several memberships.

| Operation | Customer | Merchant staff | Merchant owner | Admin/Finance |
|---|---|---|---|---|
| Browse public listings | Yes | Yes | Yes | Yes |
| Modify own cart/order request | Own only | Own only | Own only | Not by default |
| Create/edit store listing | No | Assigned stores | Owned stores | Moderation-specific |
| Read merchant order | Own customer view | Assigned merchant/store | Owned merchant | Scoped operational permission |
| View merchant payout | No | No by default | Owned merchant | Finance permission |
| Approve verification | No | No | No | Verified reviewer permission |
| Issue refunds | Customer request only | No by default | Request/approve within policy | Financial permission + audit |
| Change commission rules | No | No | No | Restricted platform permission |
| View verification documents | No | No | Own submissions | Verification reviewer |

Never rely on UI visibility for authorization. Resolve merchant ownership from persisted relationships; do not trust `merchant_id` in payloads. Automated IDOR tests must attempt cross-tenant listing, order, payout, documents and staff membership access.

## 3. Payment security

- Prefer hosted/tokenized gateway UI; **do not store card PAN or CVV**.
- Verify webhook signatures over raw body, enforce provider replay/timestamp rules, unique provider event IDs and idempotent processing.
- Browser/app payment redirect never sets `paid` state.
- Gateway keys in secret manager/environment; least privilege; rotation and incident procedure.
- Capture/refund/payout actions have idempotency keys, provider reference reconciliation and audit trails.
- Immutable double-entry financial ledger; no manual balance edits.
- Restrict finance exports, settlement approvals and refund overrides; dual approval for thresholds as business requires.

## 4. Merchant verification and trust

- Self-registration does not equal verification or payment activation.
- Store legal identity and verification status; document files in private storage with short-lived signed access.
- Track reviewer, decision, reason and time. Limit access to sensitive business identifiers.
- Suspicious merchant/listing reports and fraud signals can restrict checkout without deleting catalog evidence.
- Public badges should clearly distinguish verified business from platform-managed payment eligibility and authorized brand dealership.

## 5. Upload and application security

- Allowlist image/document MIME types and extensions; inspect file signatures; virus scan high-risk uploads where feasible.
- Enforce size/pixel limits, strip unsafe metadata, generate safe derivatives, randomized object keys, no executable uploads.
- Validate/escape merchant-generated content to prevent stored XSS; sanitize rich text if allowed.
- Use parameterized queries, server-side validation, output encoding, secure headers and Content Security Policy.
- Rate-limit auth, search scraping, merchant listing imports, coupon guessing, reviews and checkout.
- Guard SSRF in external image/import URLs; do not fetch arbitrary private-network URLs.
- Set strict CORS origins for APIs; no wildcard credentials.

## 6. Data protection

- Collect only needed customer address/contact and merchant verification data; define retention/deletion policy with legal hold exceptions.
- Encrypt sensitive fields at rest where appropriate, protect database backups, restrict admin export.
- Redact phone, addresses, tokens, documents and payment payloads in logs.
- Customer/merchant data export and deletion workflows must preserve legally required financial records without exposing others' data.
- Verify Egyptian legal and privacy requirements with qualified local counsel before launch; this document is not legal advice.

## 7. Audit and observability

Audit merchant verification, account suspension, listing moderation, stock adjustments, price edits, refunds, commission rule changes, payout approval and admin impersonation (if ever allowed). Record actor, merchant scope, request/correlation ID, timestamp, before/after redacted fields, reason. Make audit log append-only to application users.

Alert on repeated failed webhook verification, payment/ledger mismatch, abnormal refund volume, negative stock invariant attempts, suspicious login, queue backlog and settlement discrepancy.

## 8. Secure delivery checklist

- [ ] Threat model reviewed and ownership documented.
- [ ] All merchant APIs covered by policy and cross-tenant tests.
- [ ] Admin MFA and financial permission segregation enabled.
- [ ] Payment provider integration pen-tested in sandbox; replay/duplicate callbacks tested.
- [ ] Secrets stored securely; production and staging isolated.
- [ ] Private verification documents inaccessible without authorization.
- [ ] Dependency scanning, SAST and critical security patches in CI.
- [ ] Backups encrypted and restore tested; incident contacts documented.
- [ ] Fraud, refund, dispute and payout escalation procedures defined.
- [ ] Privacy policy, terms, merchant agreement and consumer-facing refund terms approved.

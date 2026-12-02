# Cross-Repo Contracts — Auto-synced from registry@dcaae65
# DO NOT EDIT — this file is overwritten on every registry change

<!-- source: contracts/3iatlas-node-standard.md -->
# 3iAtlas Node Standard v1.0

**Status:** Owner standard, 2026-11-29. Governance writing is parked, so there is no ratifying ADR yet. That is recorded as one line in [GOVERNANCE-BACKLOG.md](../GOVERNANCE-BACKLOG.md).
**Version:** v1.0. A change to any rule bumps this version.
**Home:** The [Product Specification Registry](https://github.com/Starisian-Technologies/sparxstar-product-specification-registry/blob/main/specs/3iAtlas/3iatlas-suite/3iatlas-node-standard.md) owns the Node Standard. This path is retained for governance snapshots and existing references.
**Applies to:** every `sparxstar-3iatlas-*` repository, and every other repository serving 3iAtlas users (Starmus, the files node, Shine).
**Builds on:** the documents linked in each section. This standard links them and does not restate them. Where a linked document and this file disagree, the linked document wins and this file is corrected.
**Infrastructure authority:** the [Starisian Infrastructure Contract Specification (SICS)](https://github.com/Starisian-Technologies/sparxstar-infrastructure-contract-specification/blob/main/starisian-infrastructure-contract-specification.md) is the highest authority for infrastructure invariants (SICS §2.1). §4 cites SICS where SICS already covers a rule. The rules SICS does not yet contain are listed in §6. They are not added to SICS from this repository (SICS §2.7).

A repository is **done** only when every item below is met and its conformance tests pass in CI.

---

## 1. Process

- Releases, pinning, review, CI cost and Dependabot work as written in `sparxstar-code-conformance`:
  - Releases: [REUSABLE-WORKFLOWS.md, Releases (ADR-053)](https://github.com/Starisian-Technologies/sparxstar-code-conformance/blob/main/REUSABLE-WORKFLOWS.md#releases-adr-053), including [When to release](https://github.com/Starisian-Technologies/sparxstar-code-conformance/blob/main/REUSABLE-WORKFLOWS.md#when-to-release). The decisions behind it are [ADR-053](../standards/decisions/ADR-053-one-release-convention.md), [ADR-054](../standards/decisions/ADR-054-contract-sync-opens-release-pull-requests.md) and [ADR-055](../standards/decisions/ADR-055-release-images-go-to-ghcr.md).
  - Pinning: [Pin strategy](https://github.com/Starisian-Technologies/sparxstar-code-conformance/blob/main/REUSABLE-WORKFLOWS.md#pin-strategy) and [Pin an exact release tag](https://github.com/Starisian-Technologies/sparxstar-code-conformance/blob/main/REUSABLE-WORKFLOWS.md#pin-an-exact-release-tag).
  - Review: [Central review migration](https://github.com/Starisian-Technologies/sparxstar-code-conformance/blob/main/cross-repo/cross-repo-access-and-installation.md#central-review-migration-owner-instruction-2026-11-21) in `cross-repo/cross-repo-access-and-installation.md`. The decisions behind it are [ADR-048](../standards/decisions/ADR-048-centralize-provider-review-execution.md) and the merge gate in [ADR-037](../standards/decisions/ADR-037-merge-gate-green-ci-and-zero-open-review-threads.md).
  - CI cost and Dependabot: [CI cost rules](https://github.com/Starisian-Technologies/sparxstar-code-conformance/blob/main/REUSABLE-WORKFLOWS.md#ci-cost-rules), with [ADR-061](../standards/decisions/ADR-061-hybrid-dependabot-verification.md).
  - Cross-repo access and credential names: [cross-repo/cross-repo-access-and-installation.md](https://github.com/Starisian-Technologies/sparxstar-code-conformance/blob/main/cross-repo/cross-repo-access-and-installation.md), with [ADR-056](../standards/decisions/ADR-056-workflow-credential-allowlist.md).
- `.github/instructions/invariants.md` and `docs/data-inventory.md` exist and are current.

## 2. Platform services: what every app must do

Each app builds only from the service's contract and conformance kit in [`sparxstar-contracts-registry`](https://github.com/Starisian-Technologies/sparxstar-contracts-registry/tree/main/Contracts) (`Contracts/sparxstar-3iatlas-<service>-node/`), pinned to a kit version.

- **Identity.**
  - Sign-in goes only through Identity's hosted pages, using authorization code with PKCE.
  - Tokens are held in memory only.
  - The app has no sign-in or sign-up screens of its own.
  - Server-side callers use their own service client.
  - Sources:
    - Credential classes and audiences: [ADR-020](../standards/decisions/ADR-020-token-class-audiences.md) and [INV-015](../standards/invariants.md#inv-015--a-credential-is-valid-for-exactly-one-resource-in-exactly-one-class).
    - Token exchange for delegated calls: [ADR-044](../standards/decisions/ADR-044-delegated-tokens-by-token-exchange.md).
    - Machine-client registration: [ADR-050](../standards/decisions/ADR-050-machine-client-registrations-are-reviewed-migrations.md).
    - Hosted authorization code + PKCE: [ADR-045](../standards/decisions/ADR-045-identity-device-trust-boundary-for-3iatlas-sso.md), still Proposed.
- **Consent.**
  - Service consent is asked at first use.
  - A live Consent evaluation runs before every protected action and before every queued job starts.
  - Stop signals are honoured idempotently, and the app resumes from "changes since".
  - Apps that create works ask for per-work Publication and Social-sharing consent.
  - Service-level consent is specified in [Consent Node ↔ Consuming Services: Service-Level Consent](consent-node-service-consent.md), with [ADR-047](../standards/decisions/ADR-047-3iatlas-runs-without-helios-or-sirus.md) and [ADR-049](../standards/decisions/ADR-049-service-level-consent-checks-and-withdrawal-signals.md). Follow that contract; this standard does not restate it.
- **Error Intake.**
  - Server errors are reported as a registered service client. The audience is in [ADR-051](../standards/decisions/ADR-051-error-intake-service-audience.md).
  - Browser errors go through the Error Intake browser SDK once it is released. The SDK is loaded only when an error occurs.
- **Device Trust.**
  - Device checks are done exactly as its contract requires.
  - Sources: [ADR-042](../standards/decisions/ADR-042-device-key-proof-at-refresh-is-nonce-bound.md), [ADR-043](../standards/decisions/ADR-043-device-trust-contract-v1-v2-migration-window.md) and the kit at `Contracts/sparxstar-3iatlas-device-trust-node/`.

Each app runs all four services' shared test suites against their mocks in CI.

## 3. Platform services: what each service must publish

Identity, Consent, Error Intake and Device Trust each publish a conformance kit in `sparxstar-contracts-registry`. A kit contains:

- the versioned contract;
- a mock that runs in an app's CI with no secrets;
- a shared test suite that covers every app obligation;
- a one-page integration guide.

Each service passes its own suite.

**State of the kits at `sparxstar-contracts-registry@7a689c0`.** All four service directories exist and each has a `conformance/` folder with `check-vectors.mjs` and a README. Identity, Consent and Error Intake keep `conformance/vectors.json`. Device Trust keeps its vectors under `v1/vectors/` and `v2/vectors/`. No kit yet contains a mock or an integration guide, so this section is not met for any service. If the code changes, this paragraph is corrected.

## 4. Runtime and deploy

**Process and container:**

- The service runs in a container behind the host's nginx, published on 127.0.0.1 only.
  - SICS [§3.6.3](https://github.com/Starisian-Technologies/sparxstar-infrastructure-contract-specification/blob/main/starisian-infrastructure-contract-specification.md#36-application-reachability) requires that the application be reachable only through the compliant stack, and the 127.0.0.1 binding is how this standard meets it.
  - SICS [§3.5.6](https://github.com/Starisian-Technologies/sparxstar-infrastructure-contract-specification/blob/main/starisian-infrastructure-contract-specification.md#35-recording-pipeline-route) requires the same for an upload (TUS) backend.
  - nginx is this standard's choice. SICS prescribes behaviour, not technology (SICS §1.1).
  - The perimeter behaviour SICS §3.1–§3.4 and §3.6.1, §3.6.2 and §3.6.4 require applies in full.
- A deploy doc covers build, run, verify and rollback.
- Production deploys only tagged releases (ADR-053, ADR-055).

**Secrets:**

- Secrets load through one module.
- Until the key vault exists, secrets sit in a root-only (0600) env file.
- No secret is ever logged.
- [ADR-056](../standards/decisions/ADR-056-workflow-credential-allowlist.md) governs CI credentials. Runtime secret handling is the subject of [ADR-057](../standards/decisions/ADR-057-secrets-management-credential-isolation-disclosure-prevention.md), still Proposed.

**Databases:**

- `sslmode=verify-full` with a CA file.
- Separate migration and least-privilege runtime roles.
- Migrations run from the release image.
- A configurable pool cap.
- No provider-specific assumptions.
- Encrypted backups held outside the database provider.

## 5. Status

Each repository keeps a short **Standard status** section in its README. It lists each item above as met, partial or missing, and names the kit versions in use.

## 6. Infrastructure invariants this standard needs that SICS does not yet contain

SICS v0.2 holds only sections 1–3. Sections 4–10 are pending. None of these is in SICS today. Adding them is a SICS amendment, made in that repository only (SICS §2.7).

1. A deploy document covering build, run, verify and rollback.
2. Production runs only tagged, immutable release artifacts.
3. Secrets load through one path, are protected at rest (0600, root-only until the key vault exists), and are never written to logs. SICS §3.3.3 governs what logs must contain, not what they must exclude.
4. Database connections use TLS with full server verification (`verify-full` against a pinned CA).
5. Separate database roles for migration and for least-privilege runtime.
6. Migrations run from the release artifact being deployed.
7. A configurable cap on the database connection pool.
8. No provider-specific assumptions in the database layer. SICS §1.2 places storage providers outside its scope, so this needs a scope change as well as an invariant.
9. Encrypted backups held outside the database provider. The same SICS §1.2 scope note applies.

<!-- source: sparxstar-contracts-registry@ce140d2aabcfa0c9677603d85d562286cf46ea70 -->
# Cross-Repo Contract — Consent Node ↔ Consuming Services: Service-Level Consent

**Status:** Accepted with [ADR-049](https://github.com/Starisian-Technologies/sparxstar-architecture-governance-registry/blob/main/standards/decisions/ADR-049-service-level-consent-checks-and-withdrawal-signals.md) (owner rulings, 2026-11-22; text drafted by Claude). The parts marked **NEW** are not built yet. Each one names the repository that builds it.
**Home:** Contracts Registry. Consent Node publishes this contract under
ADR-049. Bound consumers run the shared conformance suite.

**Executable conformance:** `sparxstar-contracts-registry`, `Contracts/sparxstar-3iatlas-consent-node/conformance/vectors.json`. Both sides run that one suite (§9). The suite is derived from this file. If the two disagree, this file wins and the suite is corrected.
**Parties:** Consent Node (`sparxstar-3iatlas-consent-node`) is the producer. Every 3iAtlas service that acts for a person under that person's consent is a consumer. The first consumer is Shine (`sparxstar-shine`).
**Builds on:** [ADR-047](https://github.com/Starisian-Technologies/sparxstar-architecture-governance-registry/blob/main/standards/decisions/ADR-047-3iatlas-runs-without-helios-or-sirus.md) decisions 2–4 (Consent Node owns consent; consent is per person, per whole service; checked at the moment of the action); [ADR-020](https://github.com/Starisian-Technologies/sparxstar-architecture-governance-registry/blob/main/standards/decisions/ADR-020-token-class-audiences.md) and [ADR-044](https://github.com/Starisian-Technologies/sparxstar-architecture-governance-registry/blob/main/standards/decisions/ADR-044-delegated-tokens-by-token-exchange.md) (credential classes and audiences); [INV-015](https://github.com/Starisian-Technologies/sparxstar-architecture-governance-registry/blob/main/standards/invariants.md#inv-015--a-credential-is-valid-for-exactly-one-resource-in-exactly-one-class).
**Facts read at:** `sparxstar-3iatlas-consent-node@00881c5` and `sparxstar-shine@2f64cd2`. Where this file cites code, the code is the truth. If the code changes, this file is corrected.

---

## 1. Scope

This contract covers one layer of the layered consent model: **consent to a whole service**. It defines:

- how a consumer asks Consent Node whether a person has consented to the consumer's service;
- when the consumer must ask;
- how Consent Node tells the consumer that consent was withdrawn;
- what the consumer keeps and does when it learns of a withdrawal;
- how each side authenticates the other.

It does **not** cover the other layers: site, account, platform, linked services, account controls, contribution and third party (`src/domain/packages/ConsentPackage.ts`). Nothing here may be read as blocking, replacing or pre-deciding them. A layer above the service layer still gates it, because Consent Node resolves parent layers before it reports a service as effective (§4.3). A layer beside or above it, such as AIWA contribution (ADR-047 decision 3), keeps its own check and its own contract. A consumer may take part in more than one layer. Each layer is checked under its own rules.

It also does not cover consent wording, purposes, policy or retention. Those belong to Consent Node and to AIWA, which holds authority over content (§8).

## 2. Terms

| Term | Meaning |
| --- | --- |
| **Person** | The human the work is done for, identified by their Identity Node `sub`. Consent Node's routes call this `identityId`. |
| **Service** | One consuming service as a whole, such as Shine. Consent is never given per feature, per purpose subset or per device (ADR-047 decision 3). |
| **Service package** | The one published consent package with layer `service` that governs a consumer. Consent Node authors and publishes it. The consumer holds only its id, in configuration. |
| **Service consent** | Whether the service package is `effective` for the person. Consent Node computes this (§4.3). |
| **Marker** | The one consent-state record a consumer keeps per person for its service (§6). |
| **Signal** | A signed consent change statement that Consent Node pushes to a consumer (§5). |
| **Accept** | The moment a consumer takes on work for a person and persists or enqueues it. |
| **Dispatch** | The moment immediately before the consumer executes that work, for example a queue worker about to publish. |

## 3. Authentication, in both directions

Both directions use Identity Node **machine/service** credentials (ADR-020 decision 3). Consent is **never** read from a human session token, and a token never carries consent (ADR-044 decision 3). A consumer that finds a consent-like claim in any token ignores it. Shine already enforces this: `src/auth/identity.js:163-167` ignores `tenant_id` and `consent_scopes`, with tests in `tests/auth/identityContract.test.js`.

### 3.1 Consumer → Consent Node (checks, markers, feed)

- **Audience: `consent`**, a scalar. ADR-049 records this value under ADR-020 decision 8. Consent Node reads it from `CONSENT_SERVICE_AUDIENCE`. Production refuses to start if that value is a list or equals the session audience (`src/config/config.ts:358-366`).
- **Class:** `token_use: 'service'`. RS256 from Identity's JWKS. The lifetime is at most 300 s, and the token carries none of the session claims `account_id`, `tier`, `school_id`, `class_id` or `sv` (`src/infrastructure/identity/IdentityServiceTokenVerifier.ts`). A session token, a delegated token or an array audience is refused (INV-015).
- **Caller registry:** Consent Node maps the token's `sub` to the packages the caller may check and the signal feed it may read (`CONSENT_SERVICE_CALLERS_FILE`; `src/domain/service/ServiceCallers.ts`). The registry decides what a caller may do. The token carries no permission. An unknown subject is refused with `FORBIDDEN`.
- **NEW — `sparxstar-3iatlas-identity-node`:** a machine-client registration for each consumer, with `consent` in its `allowed_audiences`. Identity assigns the `client_id` and `subject` at provisioning (OQ-016). This contract does not name them.
- **NEW — each consumer** (first `sparxstar-shine`): the client credential and the token minting. Shine has no outbound service credential today. Its only outbound credentials are social-platform keys (`src/config.js:200-244`). Shine chooses its configuration names when it builds this.

### 3.2 Consent Node → consumer (signal delivery)

- **Audience: the consumer's own audience.** For Shine that is `shine` (ADR-044 decision 8). The class is `token_use: 'service'` and the same verification rules as §3.1 apply. The consumer refuses the call unless the token's `sub` is the Consent Node subject it has registered as its signal sender.
- **Signal authenticity is checked separately.** The JWS signature (§5.2) proves that Consent Node said it. The bearer token proves that Consent Node is the party delivering it. A consumer requires both. A valid JWS that arrives without a valid token, or the reverse, is refused.
- **NEW — `sparxstar-3iatlas-consent-node`:** today a signal is a bare `POST {"signal": jws}` with no `Authorization` header (`src/infrastructure/HttpConsentSignalTransport.ts:37-43`), and the node has no Identity client configuration. It must obtain a service token for each subscriber's audience and send it as `Authorization: Bearer`.
- **NEW — `sparxstar-3iatlas-identity-node`:** a machine-client registration for Consent Node, with each consumer's audience (first `shine`) in its `allowed_audiences`.
- **Divergence to close in Shine:** Shine's configured audience is `sparxstar-shine` (`.env.example:53`), but ADR-044 rules `shine`. This contract uses `shine`. Correcting the configuration is Shine's existing ADR-014 work and is not reopened here.

## 4. The consent check

### 4.1 When a consumer checks

A consumer checks service consent **synchronously, with Consent Node, at both of these moments**:

1. **At accept**, before anything for that work is persisted or enqueued.
2. **At dispatch**, immediately before the work executes. This includes every retry, every re-queue and every reconciler recovery of the same work.

A check made at accept never authorizes dispatch. A stored marker never replaces either check: it records what the consumer last learned, and the live answer comes from Consent Node at the moment of the action (ADR-047 decision 4).

For Shine:

- **NEW — `sparxstar-shine`:** check at accept in `POST /v1/distributions` (`src/routes/distributions.js:86`), before `insertExecutionRecord`. Do the same on the other governed routes that spec line 248 lists.
- **NEW — `sparxstar-shine`:** check at dispatch in `processDispatchJob` (`src/queue/dispatch-worker.js:161`) after the record loads and before the per-target loop, for `record.actorSubject`. Re-queued jobs from `src/queue/reconciler.js` run through the same function, so they are covered.

### 4.2 The call

`POST /v1/service/markers` with body `{ "identityId": "<sub>" }` and the §3.1 token (`src/http/server.ts:630`; `src/domain/service/ServiceCheckService.ts`). The response is `{ marker, sequence }`. `marker` is a compact JWS with `typ: consent-marker+jws` and `alg: EdDSA`, signed with the receipt key ring and verified against `/.well-known/consent-receipt-keys.json`.

The service-level check uses this route and not `POST /v1/service/checks`. That route evaluates one `actionId`, and actions are finer than a whole service. It remains available to other layers.

### 4.3 The decision

The consumer **allows** the work only if **every** one of these holds. In every other case it **refuses**:

1. Consent Node answered `200` within the consumer's timeout.
2. The marker's JWS verifies against a key in the published key set, with `alg: EdDSA` and `typ: consent-marker+jws`.
3. `iss` equals the Consent Node issuer the consumer is configured with.
4. `sub` equals the person the consumer asked about.
5. `service` equals the consumer's own registered Identity subject.
6. `sequence` is a number, not `null`. A `null` means the caller has no signal feed, which is a misconfiguration under this contract.
7. `packages` contains exactly one entry whose `package_id` is the consumer's service package, and its `package_version` is not `null`.
8. That entry's `effective` is `true`.

Consent Node computes `effective` as: every purpose of the current published version is granted and unexpired, and every parent layer (`service` requires `platform`, which requires `account`) is met (`ServiceCheckService.ts`, `marker()`). The consumer reads the package-level `effective` only. It never combines purpose-level values into its own answer, because that would amount to consent per feature.

### 4.4 Fail closed

If Consent Node cannot be reached, times out, answers with anything other than `200`, or returns an answer that fails any rule in §4.3, the consumer **refuses**. "No clear answer" means refuse. There is no grace period, no last-known-good fallback and no default allow.

- **Refused at accept:** nothing is persisted, nothing is enqueued, and no side effect occurs. The caller gets an error that names consent as the reason and contains no consent wording (§8).
- **Refused at dispatch:** nothing is sent to any target, and the work does not execute. The consumer may hold the work for a later dispatch attempt, which checks again, or end it. It never executes it.

### 4.5 Configuration

**NEW — each consumer:** the consumer needs configuration for the Consent Node base URL, its issuer, its service package id, and its signal-sender subject (§3.2). The consumer names these settings when it builds them. Shine has no consent configuration today (`docs/internal-deployment.md:31-33`), and until it does it must not set up any endpoint.

## 5. Withdrawal signals

### 5.1 Producer duties (Consent Node) — built, except where marked

- **Transactional outbox.** Each consent event on a registered package enqueues one signal per registered service, in the same database transaction as the event. That includes withdrawals made by the parent-layer cascade (`migrations/0003_consent_signals.up.sql`; `src/domain/consent/ConsentLedger.ts`).
- **Monotonic version.** `sequence` starts at 1 and increases by exactly one per signal for each service (`UNIQUE(service_id, sequence)`). Signals are ordered by `sequence`, and it is the version a consumer compares against.
- **At-least-once delivery.** Consent Node pushes the signal and retries with exponential backoff (`src/domain/signals/SignalDispatcher.ts`: 3 attempts, 30 s base, doubling). A signal that is never confirmed is dead-lettered, never dropped. Every signal, delivered or not, stays in the service's "changes since" feed, `GET /v1/service/signals?after=<sequence>`. Push plus the feed together make delivery at-least-once.
- **Stop.** `stop: true` exactly when `event_type` is `withdrawn` or `refused` (`src/domain/signals/ConsentSignals.ts`, `STOP_EVENTS`).
- **Registration.** `CONSENT_SIGNAL_SUBSCRIBERS_FILE` lists each consumer's `serviceId`, its https `endpoint` and its `packageIds`. **Rule:** a consumer's `serviceId` is its ADR-020 audience, so for Shine it is `shine`. That gives each service one name, so the consumer can check `service_id` against its own audience.
- **NEW — `sparxstar-3iatlas-consent-node`:** the bearer token on delivery (§3.2).

### 5.2 What a consumer verifies on receipt

A consumer verifies all of the following. It answers **2xx only after** it has durably recorded the outcome:

1. The bearer token, per §3.2.
2. The JWS verifies against `/.well-known/consent-receipt-keys.json`, with `alg: EdDSA` and `typ: consent-signal+jws`.
3. `iss` is the configured Consent Node issuer.
4. `service_id` is the consumer's own `serviceId`.

If any of these fails, the consumer answers non-2xx and changes nothing.

### 5.3 What a consumer does

These rules assume the signal has passed §5.2. Let `M` be the person's marker, if there is one, and `C` the consumer's feed cursor, which is the highest `sequence` it has processed with no gap below it.

| Signal | Outcome | Answer |
| --- | --- | --- |
| `package_id` is not the service package | **Out of scope** for this contract. This marker is not changed, and the layer that owns that package handles it. | 2xx |
| `identity_id` is `null` | **Unmatched.** The consumer cannot identify the person, so it records the signal and changes no marker. The dispatch check (§4.1) still stops that person's work. See §10 for the open owner question. | 2xx |
| `sequence` ≤ `M.sequence` | **Stale or duplicate.** Ignored and idempotent. | 2xx |
| `stop: true` | **Withdrawn.** Mark `M` not effective at this `sequence`, then cancel every queued or scheduled unit of that person's work for this service. | 2xx |
| `stop: false` | **Granted or renewed.** Record `sequence` on `M`. Never resume cancelled work. New work needs a new accept, which checks again. | 2xx |

In every case, if `sequence` > `C + 1`, the consumer has missed signals. It reads the feed from `C` and processes what is missing, in order. The feed read uses the §3.1 token.

**Cancel** means the work will not execute. For Shine, that means the queued `shine-dispatch` jobs and the matching `execution_records` rows for that `actor_subject` are cancelled (`markCancelled`, `src/distributions/executionRecords.js:187`).

- **NEW — `sparxstar-shine`:** the inbound signal route, the marker table, cancellation by subject and the feed catch-up. Shine has no inbound consent route today. It chooses the route path and registers it as its `endpoint`.

### 5.4 Why a lost signal is safe

Every execution passes a live dispatch check (§4.1), and every unclear answer refuses (§4.4). A signal that is lost, delayed, reordered, duplicated or dead-lettered can therefore delay cancellation, but it can never let work run without consent. Signals exist so that work stops early and queues are cleaned up. Safety comes from the dispatch check.

## 6. The marker

A consumer keeps **one marker per person per service**: the person's `sub`, `effective` (true or false), the `sequence` it reflects, and when it was last updated. Each successful check (§4.2) and each applied signal (§5.3) refreshes it. A marker:

- is keyed on the Identity `sub` and nothing else. ADR-047 decision 5 forbids linking identities across platforms;
- is never per device and never per feature;
- holds no consent wording, purpose text or policy;
- never authorizes an action by itself (§4.1).

## 7. Withdrawal is the person's act, in Consent Node

The person grants and withdraws consent in Consent Node's privacy panel (`GET /panel` and `GET /v1/panel`; the routes under `/v1/consent/*`). A consumer may link to the panel. It does not withdraw consent for the person, it does not keep its own consent switch, and it does not treat its own local "disconnect" or "delete" as a consent event.

## 8. Consumers hold no consent wording or policy

Wording, purposes, retention and the policy behind them live in Consent Node's packages, which are published, versioned and approved there. AIWA holds authority over that content. A consumer stores a package id and a boolean. It does not render or paraphrase consent text, and it does not decide what consent means. `sparxstar-shine-ui` already forbids consent wording (`.github/copilot-instructions.md:15-16`).

## 9. Conformance

The single suite is `sparxstar-contracts-registry` `Contracts/sparxstar-3iatlas-consent-node/conformance/vectors.json`. Each case names the side or sides that must run it:

- **`consent_node`** runs it against service-token verification on its service routes, signal production and marker issuance.
- **`consumer`** runs it against service-token verification on its signal route, the §4.3 decision and the §5.3 outcomes. Shine is the first consumer to run it.

`conformance/check-vectors.mjs` checks the suite against this file's rules, so the suite cannot ship contradicting itself. The contracts registry's `contract-conformance.yml` gate runs that self-check. It also asserts that each bound repository's code holds a harness that loads the suite. The harness itself runs in each repository's own test job, because the gate never executes the consumer's code.

- **NEW — `sparxstar-3iatlas-consent-node` and `sparxstar-shine`:** each builds its harness and calls the gate. The README next to the suite gives the steps.

## 10. Open items (not decided here)

- **Representative actions.** A signal's `identity_id` is `null` when someone else acted for the person. This is Consent Node's open owner question (`CONSENT-NODE-CONTRACT-v1.md` §11, now in `sparxstar-contracts-registry` `Contracts/sparxstar-3iatlas-consent-node/`). Until the owner rules, a consumer applies the "unmatched" row in §5.3, and the dispatch check keeps it safe.
- **Dead-letter redrive.** After three attempts Consent Node stops pushing a signal, and the consumer catches up from the feed when it sees a gap. Whether Consent Node should also re-push dead-lettered signals is Consent Node's decision to make.
- **Rate limits.** Consent Node limits checks per calling service and per person checked (`CONSENT-NODE-CONTRACT-v1.md` §12, `sparxstar-contracts-registry`). A rate-limited check is refused (§4.4). How a consumer schedules its dispatch to stay under those limits is the consumer's concern.

<!-- source: contracts/cross-repo-lineage-node-contract.md -->
# Cross-Repo Lineage-Node Contract

> **Disclosure:** Internal. Adjacent to Patent Family A (community-weighted intelligence / extraction layers) and Family C (provenance + governed-record mechanism). Do not route externally; clear with patent strategy before any public posting. Reference by registry ID only once assigned.

**Status:** Accepted (2026-06-16, platform-standards owner). **Invariant 7 is normative.** Registry ID assignment remains an operational follow-up — not self-minted; assigned by the registry owner.
**Home:** The Contracts Registry owns [shared lineage serialization](https://github.com/Starisian-Technologies/sparxstar-contracts-registry/blob/main/Contracts/sparxstar-contracts-registry/cross-repo-lineage-node-contract.md) and assigns reserved IDs. Governance retains invariant enforcement. This path is retained for existing consumers.
**Concretizes:** GAL clauses 4–5 (the "one shared model, serialization specified elsewhere" that GAL deliberately deferred) and the language-event fields the LRPL-IC will carry.
**Dependency status:** the ADR-012 amendment (ADR-017, identity vocabulary) is **Accepted** as of 2026-06-16. LRPL-IC remains open and continues to apply as a sovereignty decision (Muhammed) — the language-event fields below are reserved by name; their canonicity semantics finalize when LRPL-IC is Accepted.
**Consumers (project into this shape; none mints a local variant):** WordPad, Prosody Reader, DVE, ESU/Yahura, Helios, Dictionary, Mḗh₁n̥s, the Librarian (ADR-009), Anansi (ADR-010), and any future capture, extraction, or governance surface.

---

## Purpose

One serialized node shape that every repo projects into. GAL says "use one shared model"; LRPL-IC adds required language-event fields; this contract is the concrete shape both refer to. Without it, "don't mint a local lineage model" has no target to conform to.

## The node shape

Fields are required on every node unless marked **conditional** (present only on the node kinds noted). `artifact_purpose` (`language-evidence` | `original-authored` | `both` | `administrative` | `removal-event` | `publication-event`) lives on the **artifact aggregate** that `artifact_ref` points to — not on every node; `node_kind` lives on the node.

### Core identity & lineage (GAL clauses 3–4, 7, ADR-012 as amended by ADR-017)

- `node_id`
- `artifact_ref` — binds this node to the governed artifact aggregate it belongs to (GAL clause 7, one aggregate → many projections). `node_id` identifies the node; `source_node_refs` its DAG parents; `artifact_ref` its aggregate.
- `source_node_refs` — DAG parent(s); append-only, never rewritten
- `node_kind` — captured-contribution vs candidate/proposal node (see extraction seam)
- `actor_ref` — resolves through Helios to `contributor_ref` / `tutor_ref` / `reviewer_ref` / `system_ref`; **`contributor_id` never appears in a node**. `contributor_ref` is a **distinct Helios-issued value, not an alias of `contributor_id`** — Helios mints it and holds the `ref → id` map; the durable id's *value* never appears in any ref field (see Invariant 7).
- `actor_role` — the actor's role on this node (`author` | `suggester` | `reviewer` | `promoter` | `system`), per GAL clause 4
- `authority_axis` — `provenance` | `canonicity` | `publication`, carried as **distinct** values; the three never collapse into one field. Additional operational scopes (pedagogy, extraction, transcription, translation, safety) may be carried in policy/review metadata but do **not** replace or extend the three GAL authority axes unless separately ratified.
- `captured_at` — the as-of-capture timestamp; immutable

### Governance (GAL clauses 1, 4, 13)

- `consent_stage` — NOT NULL at capture
- `retention_class`
- `review_state`
- `rights_ref`
- `removal` — **conditional; present only on removal / tombstone / destruction nodes.** Typed (`privacy-erasure` | `takedown` | `illegal-content` | `retention-expiry`); capability, not policy. Producers (e.g. WordPad) purge local copies and emit a deletion intent; the **destruction receipt is Dheghom's**, not the producer's.

### Public projection (GAL clause 8) — conditional

- `release_author_ref` — **present only on public-projection / release records, not on private lineage nodes.** When present, it is the *only* identity reference the projection may carry: no `contributor_id`, no `contributor_ref`, no relationship/SLC, and no indirect identifiers (school, cohort, precise timestamps, dialect).

### Language event (LRPL-IC) — conditional by node kind

*Required on captured-contribution and language-evidence candidate nodes; conditional (omitted, not faked) on administrative, removal, and publication nodes — never `target_language = unknown` on a tombstone or release record.*

- `target_language`
- `relationship_to_target_language` — incl. `unknown / undeclared` (distinct from *none*)
- `relationship_claim_source` — `user-declared` | `institution-declared` | `reviewer-supplied` | `system-inferred` | `unknown`
- `source_language_context` — may be partial
- `slc_claim_source` — same enumeration as above
- `context_profile_ref` — **reserved, not typed.** Points to the future Contributor Context Profile used to derive Confidence / Authority / Experience as-of-capture. Field name reserved here so repos leave room for it; its internal fields wait on the Contributor Context Instrument (Muhammed).
- (all language-event fields recorded **as-of-capture**, never back-resolved from later status)

### Derived references (downstream, non-canonical — GAL clause 11)

- `derived_influence_signal_refs` — references only. The node does **not** compute these; the cross-corpus analysis layer produces them, and they are lowest-authority inferences, never auto-canonical.

### Candidate / extraction seam (Librarian ADR-009, Anansi ADR-010)

- `node_kind` — distinguishes a captured contribution from a **candidate/proposal node** (candidate entity / relation / resolution / influence-signal) produced by an extraction layer.
- Candidate nodes are **non-canonical, reviewable, never auto-accepted**. Person-entity resolution is **always proposal + review** regardless of confidence, and respects pseudonymization, minor-protection, and Helios authority.
- The extraction layers' internal schemas (entity tables, weaving mechanism) are **out of scope here** — Patent Family A; their own future deltas. This contract reserves only the candidate-node *category* at the seam.

## Invariants

1. **One shape, no local variants.** This is the concrete form of GAL clause 5.
2. **Authority axes never collapse** inside the node (GAL clause 3).
3. **As-of-capture is immutable**; never re-resolved from later status (GAL append-only + LRPL-IC clause 1).
4. **Public projection carries `release_author_ref` only** — never `contributor_id`/`contributor_ref`, relationship, SLC, or indirect identifiers (GAL clause 8 + LRPL-IC clause 6).
5. **Candidate and derived nodes are non-canonical** and never auto-promoted; promotion is Mḗh₁n̥s through the policy gate (GAL clauses 11, 13).
6. **Deletion semantics are split** — local purge + intent at the producer; tombstone/destruction receipt at Dheghom.
7. **`contributor_ref` is not an alias for `contributor_id`.** It is a distinct Helios-issued governed-lineage reference. Helios mints `contributor_ref` and holds the `contributor_ref → contributor_id` map internally; the durable `contributor_id` value never leaves Helios under any name. Draft implementations that currently pass `contributor_id` as `contributor_ref` are **bridge implementations only and are not conformant for merge, acceptance, deployment, or Phase-3 lock.**

## Out of scope (named)

- Anansi / Librarian internal extraction schemas (Family A; their own deltas).
- Canonicity **weights** (LRPL-IC defers these to the policy gate / designated language authority).
- Policy-registry **content** (the Legal & Compliance sibling owns it).

## Open ratifications

- Registry ID — operational follow-up; assigned by the registry owner, not self-minted.
- Final field names — confirmed with each consuming repo before lock.
- Candidate-node category — confirm shape with Librarian (ADR-009) and Anansi (ADR-010) owners.
- **LRPL-IC language-relationship invariant** — remains open as a sovereignty decision (Muhammed). The language-event fields above are reserved by name; canonicity semantics finalize when LRPL-IC is Accepted.
- **Contributor Context Profile (`context_profile_ref`)** — the field name is reserved above; its internal field set (Confidence / Authority / Experience inputs, survey anchors) waits on the Contributor Context Instrument, a sovereignty decision (Muhammed). Reserve room; do not type locally.

## Provenance

Drafted in the WordPad ↔ corpus governance session as GAL's deferred sibling (c), after WordPad surfaced that "one shared model" had no concrete home. Ratified 2026-06-16 by the platform-standards owner; ratification consciously scoped — LRPL-IC and tutor identity remain open, and the T&S/CSAM and Legal/Compliance standards are unaffected.

<!-- source: contracts/elicitation-pacing-sync.md -->
# Contract: Elicitation Pacing ↔ Recorder

**Status:** Its **division of responsibility and its prohibitions bind** — [ADR-036](../standards/decisions/ADR-036-elicitation-pacing-is-not-acoustic-prosody.md) was Accepted on 2026-09-12. The items under *Still owed* are unsettled and neither side implements a guess at them.
**Home:** Prosody Reader publishes the [pacing contract](https://github.com/Starisian-Technologies/sparxstar-contracts-registry/blob/main/Contracts/sparxstar-3iatlas-prosody-reader/elicitation-pacing-sync.md) in the Contracts Registry. This path is retained for compatibility.
**Sides:** the **elicitation pacing package** (emitter) and any **host that records or plays audio** alongside it — today the capture UI package, embedded by a product.
**Concretizes:** ADR-036's rule that the reader synchronizes through injected adapters and typed events, never shared globals.

---

## Why this contract exists

The legacy implementation coupled the paced reader to its recorder through
page globals and a direct CMS write. That made two readers on one page
impossible, made the reader untestable without a CMS, and put the reader's
pace-save on the critical path of a speaker's session. This states the
replacement precisely enough that a host can build against it.

## The line

The reader owns **what the speaker sees and when**. The host owns **the
microphone, the recording, and the upload**. The reader is told nothing about
audio and asks for nothing about audio.

**The reader performs no acoustic analysis and makes no network call of its
own.** Acoustic measurement is the Spoken Audio Node's; interpretation is
ESU's. Nothing the reader emits is a measurement of a speaker's voice — it is a
statement about the script's position and timing.

## Terms fixed by existing code

Read from the package's `src/types.ts`, not proposed.

- **Synchronization is an injected adapter.** The host supplies
  `syncAdapter`, an object with `handleEvent(event)` and an optional
  `destroy()`. The reader calls it; the adapter reaches whatever the host
  needs. The reader imports no product's code.
- **Every event carries the emitting instance's id and a monotonic sequence
  number.** Ordering is by that sequence. **Client wall-clock timestamps are
  never used for ordering** — the platform rule against client-supplied
  timestamps applies here directly.
- **The event set is closed:** `ready`, `started`, `paused`, `resumed`,
  `unit-changed`, `pace-changed`, `seeked`, `completed`, `stopped`, `error`,
  `destroyed`. A host binds to these names. Adding one is a change to this
  contract and a minor version of the package.
- **Instances are independent.** Two readers may exist in one container; each
  has its own id and sequence, and destroying one leaves the other running.
  The reader appends its own DOM subtree and removes only that subtree, so the
  host's markup in the same container survives both mount and destroy.

## Rules

1. **The host correlates, the reader does not.** If a product needs a reader
   event tied to a recording, the host's adapter holds that mapping. The reader
   is never given a recording id, an asset id, or an upload handle.
2. **No shared mutable global across the seam.** Not for the script, not for
   the pace store, not for the recorder handle. A host that needs to reach the
   reader holds the controller the factory returned.
3. **Persistence is an injected storage adapter**, and it carries **only**
   reader preferences and a resumable position. Never audio, transcripts,
   speaker identity, or consent records.
4. **The reader's pace is not a linguistic claim.** A speaker's chosen or
   calibrated pace describes how they wanted the script presented. It is not
   evidence about their speech, and no consumer may read it as one.
5. **The host may ignore every event.** The reader must function with no
   adapter supplied at all — synchronization is optional, and a product that
   only wants a paced script gets one.

## Forbidden on this seam

- The reader writing to any endpoint, CMS or otherwise. The legacy
  `starmus_save_pace` POST to a CMS admin endpoint is removed, not relocated.
- The host driving the reader by mutating its DOM. Transport is the returned
  controller's methods.
- Any symbol, event, field or emitted record inside the reader naming or
  implying a measured prosodic value.

## Still owed

1. **Whether the host needs an event the closed set does not carry** —
   specifically for tap calibration, which is specified but not implemented.
   Owed by the capture UI package's builder, before calibration ships, so the
   event is added once rather than bolted on per product.
2. **Whether a reader session position should survive a device change**, which
   would make it a platform record rather than a local preference. Owed by the
   owner; until then rule 3 stands and it stays local.

## Enforcement

The elicitation pacing package's own contract test suite — `tests/contract/`
**in that package's repository**, not in this registry — pins the public API
and the event names. A host binding to a name not in that suite is binding to
something this contract does not promise.

<!-- source: contracts/governed-artifact-lineage.md -->
# Platform Invariant — Governed Artifact Lineage (GAL)

> **Publication control:** this draft may contain disclosure-sensitive material adjacent to patent strategy. Do NOT publish externally — including into a public standards repo — until patent counsel approves.

**Status:** Proposed — **approved for internal standards routing**; do NOT publish externally; legal, sovereignty, retention, and patent-publication clauses pending ratification. **Not Accepted.**
**Home:** `sparxstar-architecture-governance-registry` (cross-repo source of truth, this repo). Repos reference this invariant by ID; they do not copy it.
**Invariant ID:** `INV-012` (stable working reference — append-only registry; this number does not change).
**Ratifying ADR:** assigned on acceptance — *not* self-minted (collision discipline).
**Applies to:** every repo that creates, edits, suggests on, reviews, promotes, publishes, stores, exports, or **trains on** a governed artifact — WordPad, DVE, ESU, Helios, Mḗh₁n̥s, Dictionary, model-training pipelines, and any future authoring surface.
**Scope boundary:** GAL is an architecture/governance standard. It does **not** determine legal rights, ownership, or governing law. Legal, sovereignty, and safety *policy* lives in the referenced siblings and the policy registry, ratified by their owners.
**Referenced siblings:**

- **Trust & Safety / legal-pipeline standard** *(to be created + ratified)* — illegal-content operations.
- **Legal & Compliance standard + versioned policy registry** *(to be created + ratified)* — jurisdiction, rights instruments, consent/capacity, folklore, retention schedule, cross-border transfer, controller/processor roles.
- **Cross-Repo Lineage-Node Contract** — the shared, serialized node shape every repo projects into (the concrete form of clauses 4–5). [Accepted 2026-06-16](./cross-repo-lineage-node-contract.md). WordPad, DVE, ESU, and Helios consume it and mint no local variant.

## Why this exists

WordPad is a writing-and-suggestion surface where minor students — and, later, adult authors — produce language evidence and original works. The same artifact then travels downstream into DVE for review, promotion, publication, and potentially model training. Without one shared lineage model spanning those repos, a later edit, a reviewer, an AI process, or a training pipeline can silently overwrite or absorb the original author's work — collapsing authorship, copyright, linguistic sovereignty, minor protection, and the audit trail in a single step. This invariant fixes the *shape* of a governed artifact so that cannot happen on either side of any boundary.

## Definitions (structural only)

*Governed artifact* — the logical aggregate (whole lineage) for one work. *Node* — one immutable governance event in that lineage. *Provenance root* — the original contributor-authored node. *Tombstone / destruction-receipt* — a node recording a lawful removal, holding only non-personal audit metadata. *Public projection* — an export intended for audiences outside the governed boundary. *Private provenance packet* — the governed-internal full record. *Policy gate* — a decision point that resolves a pending policy by reading the policy registry at runtime. *Policy registry* — versioned, counsel/owner-ratified policy records referenced by ID. *Identity references* — `contributor_id` (Helios-internal durable identity), `contributor_ref` (the Helios-issued reference used for governed-lineage attribution), and `release_author_ref` (the non-correlating per-release public reference); the scheme is owned by the Helios identity contract / ADR-012 (as amended by ADR-017), and GAL uses it per that scheme. (Legal terms — *minor contributor*, *lawful representative*, *consent basis*, *expression of folklore* — are defined in the Legal & Compliance standard, not here.)

## The invariant (normative)

1. **Append-only as to audit; policy-controlled as to content.** A governed artifact's lineage of *lawful governance events* is append-only — no node is ever silently mutated or overwritten. *Content availability* is policy-controlled: where privacy law, child-protection law, copyright takedown, retention expiry, court/regulator order, or safety process requires it, content/identifiers/decryptability/access may be redacted, cryptographically erased, quarantined, or destroyed, while a **non-personal** governance event (removal type, removed-node reference, when, under what authority) remains. **Destruction removes content or decryptability, not the existence of a lawful audit event.** *[The architecture MUST support erasure, redaction, tombstone, destruction-receipt, and cryptographic-erasure paths. Whether any delete is legally required — and its scope, deadline, exemptions, and artifact categories — is PENDING counsel; GAL does not settle the legal interpretation. This capability amends the prior "no deletion anywhere" invariant platform-wide.]*

2. **Provenance is inviolable — and is not ownership.** The provenance root records the contributor-authored *source* and must never be overwritten by any tutor, reviewer, AI process, or DVE step. Provenance answers "whose work is this." Legal ownership, licensing, moral rights, folklore interests, and canonicity are **separate determinations recorded on separate axes** — provenance does not by itself establish any of them.

3. **Three distinct authorities — never collapsed.** A node carrying one authority never confers another. Canonical ≠ publishable; publishable ≠ owned; owned ≠ re-authored.
   - **Provenance authority** — whose work this is. Held by the contributor, resolved through a Helios-minted `contributor_ref`; the underlying durable `contributor_id` remains inside Helios unless a ratified private-identity contract permits otherwise. Within GAL, `contributor_ref` always means governed attribution resolved through Helios — downstream and public projections receive only the references the Helios identity-field scheme (ADR-012 as amended by ADR-017) allows. Inviolable.
   - **Canonicity authority** — whether content is accepted community language evidence (e.g. accepted Mandinka). Held by the designated sovereignty/linguistic authority. *[holders/process PENDING ratification by the designated sovereignty authority]*
   - **Publication / release authority** — whether AIWA permits release through its platform. This is an **internal governance gate; it does not by itself create copyright ownership or the legal right to publish.** Legal release additionally requires a valid rights basis (contributor license/assignment, guardian/lawful-representative consent where required, institutional authorization, folklore authorization or exception) under counsel-ratified policy. *[rights basis, minor capacity, folklore/state-trust interaction PENDING counsel + sovereignty authority]*

4. **Every node carries its own governance; minimum data only.** Each governed (private) node MUST carry, at minimum: `actor_ref` (a Helios-resolved reference that may map internally to `contributor_id`, `tutor_ref`, `reviewer_ref`, or a system-process ref), the actor's role, the authority axis asserted, timestamp, source-node reference, change type, consent state at creation, retention class, and review state. Each node stores the **minimum personal data necessary** for governance, safety, consent, and legal defensibility; durable identity stays inside the identity boundary unless a ratified policy permits otherwise. *(Exact field names/serialization are a cross-repo contract / repo-interior, not fixed here — see the [Cross-Repo Lineage-Node Contract](./cross-repo-lineage-node-contract.md).)*

5. **One model AND one governance state across the seam.** Every authoring, review, publication, export, or training surface uses ONE shared lineage model and ONE vocabulary. A repo MUST NOT mint a local model that another re-interprets. **No downstream system may consume, review, publish, export, or train on a node unless it evaluates the same governance state and policy gates as the source** — so material blocked from publication cannot leak into review or training.

6. **The published version is itself append-only.** "Which node is the published/current version at time T" is recorded as its own append-only history (preserving release audience, license code, takedown status, supersession state, and external-anchor proof) — so the system can answer "what was the official version on date X" in a dispute.

7. **One aggregate, many projections.** There is ONE governed artifact aggregate per artifact. All exports — human-readable (PDF/DOCX/HTML), public JSON, private provenance packet, Release Receipt, ArtifactGovernanceDeclaration — are **projections** of it, never independent sources of truth. A projection is *public* only after a re-identification-risk review; removing names or identity references is not sufficient on its own.

8. **Identity split (safeguarding + privacy).** Public projections MUST NOT expose real-world identity, the durable `contributor_id`, or the stable governed `contributor_ref` (any durable or stable handle is a cross-release tracking vector — for a minor, a safety failure). They carry only a non-correlating per-release `release_author_ref` plus artifact id, release id, version hash, and rights code. Public projections MUST also exclude **indirect identifiers** that could reasonably re-identify a minor — school, classroom, cohort, precise location/timestamps, rare dialect/community metadata, reviewer identity, stable cross-release handles — unless safeguarding + counsel approve the field. Both `contributor_id` and `contributor_ref` must be treated as **personal data wherever linkable** to a contributor, directly or indirectly, and stay inside the Helios identity+consent boundary.

9. **Adult-helper access is a safeguarding boundary.** Only known, vetted, AIWA-approved adults may touch a minor's work, resolved through Helios; no anonymous adult-to-minor artifact interaction. Enforceable access control (identity verification, RBAC, least-privilege, vetting status, access logs, safeguarding escalation, abuse-report/lockout) is specified in the Trust & Safety standard, which GAL references.

10. **Release Receipts are externally anchored.** A Release Receipt (and any publication/release node) MUST anchor the artifact hash to an external, independent source (RFC 3161 timestamp authority or equivalent immutable anchor), proof stored in the private provenance packet. External anchoring proves a hash **existed at a time** — not that the content is lawful, licensed, consented, canonical, non-infringing, or publishable. On anchor failure, the gate MUST block publication or hold an unreleased pending-anchor state. Ordinary draft nodes need not be anchored individually; they MAY be batched into periodically anchored checkpoints (Merkle root).

11. **Suggestion layers, no merged-edit ambiguity.** Original text, suggestions, accepted revisions, reviews, and published outputs are preserved as **distinct nodes**; collaboration MUST NOT collapse edits into one document with unclear authority. **AI-generated suggestions are non-provenance nodes unless and until accepted by a human actor**; acceptance creates a new human-action node referencing the AI suggestion (recording accepting actor, authority axis, consent state, review state). AI suggestions never alter authorship or provenance, and AI-assisted output is labeled as such.

12. **Canonical vocabulary (locked).** `GovernanceToken`, `Release Receipt`, `ArtifactGovernanceDeclaration`, `contributor_ref`, `consent_stage`. Specs and code MUST use these; loose terms ("DVE token", "evidence receipt", "public certificate") are conversational only. `contributor_ref` is the governed-lineage attribution reference; the durable `contributor_id` is **Helios-internal** (per ADR-012 as amended by ADR-017) and MUST NOT propagate into lineage nodes or specs except where that contract explicitly requires it; public projections carry only a non-correlating per-release `release_author_ref` and MUST NOT carry `contributor_id` or `contributor_ref`. Canonical vocabulary is an internal platform contract — these terms do not replace statutory registration, government authorization, court records, consent instruments, or legally required notices.

13. **Policy gates consume the registry — not hardcoded law.** Unresolved legal or sovereignty choices resolve through **versioned policy records referenced by ID**. Code depends on policy IDs and gate outcomes, never on hardcoded legal assumptions. (Build the seam, not the policy.)

14. **Conflict-of-law default.** Where multiple legal regimes may apply, the release/retention gate applies the **most restrictive applicable rule** until counsel ratifies a jurisdiction-specific policy.

## Artifact type determines which authorities attach

Each artifact MUST declare its purpose so the correct authorities attach; an artifact may be more than one. *Language-evidence* (e.g. a spelling attempt, contributed Mandinka) — canonicity applies; the Gambian folklore/state-trust regime *may* apply. *Original-authored work* (e.g. an adult poet's poem) — the author's copyright governs; canonicity may not apply unless contributed to the corpus. *Both at once* (e.g. an adult's original retelling of folklore) — author copyright *and* the folklore regime can attach. Folklore classification (non-folklore / language-evidence / identifiable expression of folklore / adaptation / mixed / needs-review) and its release constraints live in the Legal & Compliance standard.

## What team WordPad can plan against NOW vs. what is PENDING

**Plan now — approved structural direction:** append-only audit lineage with policy-controlled content; provenance inviolability; three separate authority axes; per-node governance with data minimization; one shared model + governance state at every seam (incl. training); published-head history; one-aggregate-many-projections with re-ID review; identity split incl. indirect identifiers; safeguarding gate; externally-anchored Release Receipts; AI-suggestions-are-non-provenance; policy-registry gates; conflict-of-law default; canonical vocabulary.

**Do NOT hardcode — resolve at the gate via the policy registry:** canonicity holders/process; rights basis, minor capacity, guardian consent, folklore/state-trust; retention schedule; erasure/takedown scope; jurisdiction (Gambian + California/US) applicability; cross-border transfer; controller/processor roles; AI-training eligibility.

## Open ratifications (route — do not assume)

- **Designated sovereignty authority:** who holds canonicity and by what process; rights defaults; how community-ownership intent sits against the Gambian Copyright Act 2004 folklore provision (expression-of-folklore vested in the Secretary of State, in trust for the people, in perpetuity).
- **Gambian counsel:** minor capacity for the Rights Agreement and guardian-consent mechanics; whether NCAC registration/deposit is required before publication (treat as evidentiary/administrative unless counsel says otherwise — registration does not create the copyright); folklore classification and exceptions.
- **Potential right-to-erasure obligations under Gambian data-protection law — urgent counsel review:** the Personal Data Protection and Privacy Act 2025 (Act No. 11 of 2025, assented 7 Nov 2025) *may* require erasure/restricted-processing for the students AIWA processes. Architecture must support it; exact scope, deadline, exemptions, and artifact categories are PENDING counsel. Sub-issues: corpus/weights tail (de-identification is a *mitigation, not a legal conclusion* — counsel confirms whether inputs/embeddings/weights remain linkable); statute conflict with folklore-in-perpetuity; exemption mapping.
- **California / US entity overlay (operator is a California corporation):** counsel determines whether CCPA/CPRA, COPPA (avoid US under-13 access without controls), California children's-privacy/design rules, FTC rules, education-privacy rules, nonprofit exemptions, service-provider/vendor contracts, and cross-border transfer apply — separately from Gambian obligations. Do not hardcode "CCPA applies."
- **Copyright notice-and-takedown — counsel-routed:** DMCA is US law and *may* become relevant because the operator is a California corporation that hosts/serves user content with a US nexus — not merely because something "touches the US." Maintain a notice/takedown/counter-notice/repeat-infringer workflow if seeking US safe harbor; map non-US regimes separately. (Responding to a notice is not legally mandatory; it preserves safe-harbor benefits where US law applies.)
- **Illegal content / CSAM — specially routed:** detected/reported illegal material bypasses the normal canonicity/rights gate, is quarantined and inaccessible to tutors/reviewers (vetted T&S/legal role only), and "removal" means removed-from-access with a restricted copy preserved for the legally required window, destroyed only on legal clearance — never immediate erasure. Operations (detection, mandatory reporting, preservation windows, destruction) live in the Trust & Safety standard; that pipeline MUST be in place before user image upload is enabled. Repos MUST NOT home-roll it.
- **Identity-field scheme — Accepted 2026-06-16:** the three-layer scheme — `contributor_id` (Helios-internal durable) → `contributor_ref` (governed-lineage attribution) → `release_author_ref` (non-correlating public) — is ratified as [ADR-017](../standards/decisions/ADR-017-three-layer-identity-reference-scheme.md), amending ADR-012. Helios still solely mints the durable identity; the change only stops the raw primitive propagating downstream, which strengthens the single-source-of-truth intent. GAL adopts this vocabulary; the identity vocabulary is locked.
- **Cross-repo lineage-node contract — Accepted 2026-06-16:** the concrete shape for clauses 4–5 lives at [contracts/cross-repo-lineage-node-contract.md](./cross-repo-lineage-node-contract.md). Consuming repos project into it; none mints a local variant.
- **Patent strategy:** see the Publication-control banner at the top. Disclosure-sensitive; clear external posting with patent strategy first.

## Provenance

Developed across the WordPad ↔ DVE governance review session and hardened against California, US, and Gambian legal-accuracy reviews. On acceptance, a ratifying ADR records the decision and the *structure* moves to **Accepted**; the legal, sovereignty, retention, and patent clauses remain individually pending until their owners ratify.

<!-- source: contracts/language-relationship-and-influence-context.md -->
# Platform Invariant — Language Relationship & Influence Context (LRPL-IC)

**Status:** Proposed — approved for internal standards routing. **Not Accepted.** Registry ID assigned on acceptance — *not* self-minted.
**Home:** `sparxstar-architecture-governance-registry` (this repo).
**Extends:** [Governed Artifact Lineage (GAL)](./governed-artifact-lineage.md) — adds required fields to the governed node (clause 4 capture floor) and conditions the canonicity axis (clause 3). Subject to GAL's identity split (clause 8), suggestion-layer rule (clause 11), and policy gate (clause 13).
**Applies to:** every repo that captures, stores, analyzes, governs, or projects a language event — WordPad, Prosody Reader, RLC, Dictionary, ESU/Yahura, Helios, Mḗh₁n̥s, and any future authoring or capture surface.

## Principle

The corpus captures the language people actually speak and write — not dictionary-correct forms. Every language event is descriptive evidence. Dictionary and spellcheck outputs are *curated projections* produced later, through review and governed promotion under the designated language authority. The system must not collapse "what was written" into "right / wrong" at the moment of capture.

## Clauses

1. **Relationship is per-contributor, per-language, per-event.** A contributor's relationship to a language is not a global identity label. It is captured for each language event, *as of that event*: native/community speaker, family-language speaker, oral-fluent emerging writer, second-language learner, teacher, reviewer, or system. A contributor may hold different relationships to different languages, and a relationship may change over time. The relationship recorded on a node is the one true at capture; it is **never** back-resolved from the contributor's later status. (Helios may hold the contributor's current per-language profile; the node carries the as-of-capture snapshot.) **Unknown / undeclared is a valid state, distinct from *none*** — the system records uncertainty rather than forcing a false label at capture.

2. **Source-Language Context (SLC) travels with the event where known.** Beyond the target-language relationship, each event SHOULD preserve the contributor's relevant other languages — native, family, schooling, community/market — that may shape the event. This is *captured context*, not inference. The **source of each relationship and SLC claim** MUST be recorded — user-declared, institution-declared, reviewer-supplied, system-inferred, or unknown — so the metadata's own provenance is never mistaken for established fact. (Carried on the node as `relationship_to_target_language` with `relationship_claim_source`, and `source_language_context` with `slc_claim_source`.)

3. **Descriptive capture — influenced forms are evidence, not errors.** The capture layer MUST NOT classify variation as error. Influenced spellings, code-switching, loanwords, translated structures, pronunciation-shaped spelling, and learner attempts are typed evidence. The raw contribution records what the contributor actually wrote, said, read, spelled, translated, or attempted.

4. **Influence Signal is derived, downstream, and non-canonical.** "This event shows Wolof phonology" is an inference, not a captured fact. The linguistic/analysis engine (ESU / Yahura, or the designated linguistic-analysis service) derives Influence Signals from the contribution + `relationship_to_target_language` + `source_language_context`; the capture layer does not. A derived Influence Signal is a system inference — lowest authority, never automatically canonical (GAL clause 11). It may support guided help, teaching diagnostics, corpus analysis, and sovereignty dashboards; it does not by itself decide canonicity.

5. **Canonicity weighting is policy-gated and sovereign.** How a relationship-type or influence pattern affects canonical weight is set by the designated language authority (Muhammed / AIWA) and resolved through the policy gate (GAL clause 13). The architecture carries the metadata and enforces whatever policy is set; it does **not** hardcode weights. The system *distinguishes* — native/community language evolution, learner interference, multilingual code-switching, borrowed/regional usage, school- and family-language influence — but does not *adjudicate* them at capture.

6. **Relationship and SLC are internal governed metadata.** `relationship_to_target_language` and `source_language_context` are personal and potentially identifying — especially for minors, where a detailed language profile (native + family + school language + cohort) can re-identify. They are internal evidence metadata, subject to GAL's identity split (clause 8): excluded from public projections, data-minimized, never a public handle.

## Separation of concerns

- **Capture layer (editor / Helios identity):** records the contribution + `relationship_to_target_language` + `source_language_context`, as-of-capture. Asserts nothing about correctness.
- **Linguistic / analysis engine (ESU / Yahura, or the designated analysis service):** derives Influence Signals and patterns — interference, code-switching, evolution. Inference, non-canonical. *(This is a linguistic function. It is **not** Mḗh₁n̥s, which is governance/enforcement — see the next bullet.)*
- **Sovereignty / governance (Muhammed sets policy; Mḗh₁n̥s + policy registry enforce):** sets and enforces how relationships and signals affect canonicity.
- **Dictionary:** the curated, prescriptive projection — produced later from the descriptive mass through sifting, review, and governed promotion.

## Consequence

- The corpus is fully **descriptive**; the Dictionary export is **prescriptive**. The same repo serves both without contradiction — the descriptive-capture / curated-projection split resolves the prescriptive-vs-descriptive tension that kills most language projects.
- Source-language context not captured *at the event* is lost forever. Capture is the only chance — which is why this is an invariant, not a later feature.
- Adds required fields — `relationship_to_target_language`, `relationship_claim_source`, `source_language_context`, `slc_claim_source` — to the [Cross-Repo Lineage-Node Contract](./cross-repo-lineage-node-contract.md) (already reserved by name; canonicity semantics finalize on LRPL-IC acceptance) and to the **ESU capture floor** (now `contributor_ref` + rights + `consent_stage` + `relationship_to_target_language` + `relationship_claim_source` + `source_language_context`-where-known + `slc_claim_source`-where-known).

## Referenced siblings / dependencies

- **[GAL](./governed-artifact-lineage.md)** — extends.
- **[Cross-Repo Lineage-Node Contract](./cross-repo-lineage-node-contract.md)** — carries the `relationship_to_target_language` + `relationship_claim_source` + `source_language_context` + `slc_claim_source` fields fixed here. Accepted 2026-06-16; language-event fields reserved by name, canonicity semantics finalize on LRPL-IC acceptance.
- **Canonicity weighting policy** (designated authority, via the policy registry) — the weights themselves, ratified *later*, after real data exists. NOT part of this invariant.

## Open ratifications

- Registry ID — on acceptance.
- **Analysis-engine repo confirmation** — this invariant assigns Influence-Signal derivation to the linguistic engine (ESU/Yahura) and explicitly *not* to Mḗh₁n̥s (governance). Confirm the exact owning repo if a dedicated linguistic-analysis service exists.
- **Canonicity weighting policy** — Muhammed / AIWA, later, data-informed. This invariant deliberately sets no weights.

## Provenance

Developed in the WordPad ↔ corpus governance session from the multilingual-user reality: the same classroom holds native writers, first-time-mother-tongue writers, and L2 learners; users move across Mandinka, Wolof, Fula, and family languages over time. Ratifying authority: platform-standards owner. Canonicity weighting reserved to the designated language authority.

<!-- source: contracts/spoken-audio-asset-to-records.md -->
# Contract: Asset → Records

**Status:** Its **ownership split and its prohibitions bind** — [ADR-034](../standards/decisions/ADR-034-capture-experience-vs-audio-lifecycle-split.md) and [ADR-036](../standards/decisions/ADR-036-elicitation-pacing-is-not-acoustic-prosody.md) were Accepted on 2026-09-12. Its **record shapes do not exist yet**: the items under *Still owed* are unsettled and neither side implements a guess at them.
**Amended by:** [ADR-038](../standards/decisions/ADR-038-spoken-audio-node-is-a-node-service.md), which settled the delivery direction (owed item 3 below). The registry home has since been settled under OQ-022.
**Home:** Spoken Audio Node publishes the [asset-to-records contract](https://github.com/Starisian-Technologies/sparxstar-contracts-registry/blob/main/Contracts/starmus-audio-recorder/spoken-audio-asset-to-records.md) in the Contracts Registry. ESU runs consumer conformance. This path is retained for compatibility.
**Sides:** the **Spoken Audio Node** (producer of assets and measurements) and **ESU** (holder of the reviewed linguistic record).
**Concretizes:** ADR-034's assignment of transcript and translation records to ESU, and ADR-036's separation of measurement from interpretation.

---

## Why this contract exists

The Node and ESU both hold things that look like "what was said". Without a
stated boundary the reviewed transcript ends up in two places, and the copy
that propagates is whichever one a consumer happened to query. One home per
fact needs a stated home.

## The line

| Thing | Owner |
| --- | --- |
| The stored audio asset and its immutable received bytes | Spoken Audio Node |
| Derivatives, waveforms, and other generated objects | Spoken Audio Node |
| **Acoustic measurements** — pitch, formant, intensity, duration | Spoken Audio Node |
| A machine transcript, as a processing artifact of an asset | Spoken Audio Node |
| **The reviewed transcript of record** | ESU |
| Translation | ESU |
| **Linguistic interpretation** of a measurement — tone, phrasing, what a contour means | ESU |
| Human correction and review state | ESU |

**The Node measures. ESU interprets.** A number is the Node's; what the number
means is ESU's. Neither statement is a courtesy: a measurement re-derived by
ESU, or a meaning asserted by the Node, is a defect in this seam.

## Rules

1. **The Node never holds the transcript of record.** It may carry a machine
   transcript as an artifact *of an asset*, clearly marked as unreviewed. A
   consumer that wants the transcript reads ESU, never the Node.
2. **ESU never stores audio.** It references the asset by the Node's
   identifier. Two copies of a recording is the drift ADR-034 exists to end,
   and duplicating a contributor's voice across services widens the
   sovereignty surface for no gain.
3. **A measurement carries the capture profile of the asset it came from**
   (per the sibling capture contract and ADR-035), so ESU can tell whether the
   material was admissible for the claim being made from it. A measurement
   taken from an asset with no recorded profile is not admissible evidence for
   an interpretation.
4. **Attribution travels.** Author attribution accompanies every token that
   reaches ESU; the Node strips nothing that ESU needs to attribute a
   contribution, and adds no identity ESU should not hold. Existing identity
   invariants govern which reference form is carried — this contract does not
   restate them and does not create a new one.
5. **Interpretation never flows backwards into the asset.** ESU's review state
   does not mutate the Node's stored object or its measurements. The asset is
   immutable; a correction is a new ESU record, not an edit to the recording.

## Forbidden on this seam

- The Node exposing a "transcript" endpoint that a consumer could mistake for
  the reviewed record.
- ESU re-running acoustic analysis rather than reading the Node's measurement.
- Either side minting an identifier for the other's object.
- A third service reading the machine transcript and publishing it as though
  it were reviewed.

## Still owed

**Read [ADR-038](../standards/decisions/ADR-038-spoken-audio-node-is-a-node-service.md)
before adding anything here.** It is Accepted, and it settles far more of this
seam in substance than the items below once implied. What remains owed is
largely **shape**: how already-decided facts are serialized. OQ-022 settled the
home for that shape, as recorded above. The remaining questions below track
wire details and conformance.

Each item names what is genuinely undecided and who owes it. **No answer is
proposed here.**

1. **Where the asset identifier is minted, and its format.** The capture
   contract has the client minting a UUID at capture; whether that value is the
   durable asset id, or the Node mints its own and maps to it, is not decided.
   Owed by the Spoken Audio Node's builder — and it must be decided before ESU
   stores a reference, or ESU will store the wrong one.

   **The identifier is ratified; its wire key is not.** ADR-038 establishes
   `audio_asset_id` as the immutable reference and derivative identifiers
   alongside it: *"assets are referenced everywhere by an immutable
   `audio_asset_id` and derivative identifiers."* That settles **the concept and
   its name in decision text** — no repository may substitute a different
   identifier for the asset.

   It does not settle the **wire key**. Concrete field names belong to the
   published intake contract (item 3), so a consumer must not read
   `audio_asset_id` here as a ratified serialization key and start emitting it.
   Owed: the value's format, the wire representation, and — for derivatives —
   how a rendition in the ADR-038 ladder is addressed, given that the ladder
   defines five classes but not how one is named.

2. **The measurement record's units, precision and serialization.** Owed by the
   acoustic-analysis owner.

   **Which measurements exist is not open.** ADR-038's *Intake measurement
   scope* enumerates them — container/codec validation, duration and timeline
   verification, channel inspection, corruption/truncation, clipping/dropout,
   loudness and true peak, signal/noise and intelligibility indicators, DC
   offset, speech/non-speech ratio, server-side VAD, silence and long-gap
   detection, overlapping-speaker and music/background indicators — together
   with quality flags and a recommended processing route.

   **Also settled there, and not reopened here:** Praat is the pinned,
   server-side analysis worker; *"every stored measurement retains its
   extraction parameters and tool version"*, and every Praat result retains
   *"its Praat version, script, parameters, hashes, and original-timeline
   coordinates"*; the immutable original is the *"evidence and timeline
   authority"* and every result maps to it; and the unreliable-measurement
   behaviour is fixed — classes whose published reliability floors are not met
   are *"marked unreliable rather than silently reported."*

   What remains owed is therefore **units, precision, and shape**: the units
   and precision of each measurement; how the retained provenance fields are
   expressed on the wire; how a segment or measurement expresses its
   original-timeline coordinates; and the quality-flag vocabulary and
   granularity that carry the already-decided unreliable marking. **Numeric
   thresholds are explicitly OQ-021** (AIWA and the acoustic-analysis owner)
   and are not invented here or there.

   **An open shape question, not a requirement this contract imposes:** ADR-038
   requires an unreliable result to be marked, and says nothing about the other
   two states. Whether the serialization must also distinguish an **absent**
   measurement from a measured **zero** — so that a consumer cannot read "not
   measured" as "measured as nothing" — is owed with the shape. An earlier
   revision of this section stated the three-state distinction as a property the
   shape must preserve; that was a normative rule with no ratifying record, and
   it is withdrawn. If it should bind, it needs an ADR, not a sentence here.

3. ~~**The delivery direction**~~ — **decided.**
   [ADR-038](../standards/decisions/ADR-038-spoken-audio-node-is-a-node-service.md)
   rules that the Node **emits** an intake event and ESU requests temporary
   authorized access when it needs bytes. ADR-038 requires the event to carry an
   idempotency key, so a replay is detectable, and to state ordering rules — it
   does not choose the mechanism, and neither does this contract. An earlier
   draft of this item named a per-asset sequence; that was a wire decision made
   outside the record that authorizes it, and it is withdrawn. Existing platform
   rules on terminal outcomes before delivery apply and are not restated here.

   Still owed on this item: the ordering mechanism, and the field names that
   express it.

   Still owed on this item: nothing about direction; everything about shape.
   The concrete field names belong to the published intake contract.

4. **The temporary-access protocol's shape, and it has two owners.** ADR-038
   decided the split: the **Node authorizes both upload and access**, and the
   **ingest service** (`files.sparxstar.com`) *"performs transport/storage
   operations and issues the requested temporary URL"*, with URLs *"short-lived
   and requested on demand."*

   So the protocol cannot be owed to one builder — and **this contract cannot
   assign the part that is not its own.** Its `Sides` are the Spoken Audio Node
   and ESU; the media ingest service is not a party here. The sibling
   Capture → Ingestion contract already names it a side, its header recording
   that *"ADR-038 made this a three-party seam; it was written as two."*

   - **Authorization** — what a consumer presents, and what the Node checks
     before granting. Owed by the Spoken Audio Node's builder, and it is this
     contract's to ask.
   - **Issuance, expiry, errors and retry** — the grant's lifetime and whether
     it renews, the failure vocabulary, which failures are terminal, and which
     a consumer must retry and with what backoff. ADR-038 gives issuance to the
     ingest service and fixes that URLs are short-lived and requested on demand;
     it settles none of the rest. **Open, and not routed:** an earlier revision
     sent these to the Capture → Ingestion seam's item 3, but that item is the
     **producer's upload** acknowledgement and error envelope — *"which failures
     the producer must retry"* — a different leg with a different consumer.
     Sending ESU's access-grant behaviour there recorded an answer no decision
     supports.

   **Prior to both, a scope question owed jointly:** whether this contract's
   `Sides` must become three, as its sibling's did, because ESU's access request
   is answered by a party this contract does not name — and if not, which
   document does own the ingest service's obligations on this leg. Until that is
   ruled on, the second bullet has no owning home, which is the gap the question
   exists to close. Whether the upload leg and the access leg share one error
   vocabulary or state two is undecided as well, and answering them
   independently risks one pipeline with two error languages.

   **Already forbidden, and not a question:** ADR-038 lists *"durable storage
   URLs in events, records, or evidence fields"* among what is forbidden
   platform-wide on this path, and its intake-seam paragraph says the event
   carries asset and derivative IDs *"never storage URLs"*. Any protocol shape
   must satisfy that. This contract does not extend the prohibition beyond
   ADR-038's wording; a broader rule about grants on every downstream leg would
   need its own ratifying record.

5. **Where the inference service's leg is described.** Its existence is not
   open. ADR-038 places `sparxstar-esu-mcp` as *"a consumer, not the capture
   backend"*, and [ADR-039](../standards/decisions/ADR-039-archive-never-edits-audio.md)
   — Accepted 2026-09-10 — states it directly: *"`sparxstar-esu-mcp` — consumes
   authorized access to the original; all timestamps on the original timeline
   (no mapping contract exists or is needed)."* An earlier revision of this item
   asked whether that relationship exists; it is ratified, and the question is
   withdrawn.

   The Spoken Audio Node publishes this leg in the intake contract. ESU
   verifies the consumer side through conformance tests.

   Identity on this leg is not a question either: rule 4 under `## Rules` already
   binds attribution to the platform's existing identity invariants, which this
   contract does not restate and does not re-mint.

**No repository implements a guess at items 1, 2, 4 or 5, at the intake event's
field names, or at the ordering mechanism in item 3.** A reference stored under
a guessed identifier is not correctable by a later rename.

## Whose contract this is

OQ-022 is closed. The Spoken Audio Node publishes the Starmus↔ESU intake
contract in the Contracts Registry, and ESU runs the consumer conformance
tests. This copy retains the original decision context and compatibility
path.

The Spoken Audio Node models the intake event as a **domain** type and
ships no adapter mapping it to a wire format, which is what "no repository
implements a guess" means in practice on this seam.

## Enforcement

A shared conformance suite binding both sides to the same cases, as with the
capture seam. It does not exist yet; neither does the Node.

<!-- source: contracts/spoken-audio-capture-to-ingestion.md -->
# Contract: Capture → Ingestion

**Status:** Its **division of responsibility and its prohibitions bind** — [ADR-034](../standards/decisions/ADR-034-capture-experience-vs-audio-lifecycle-split.md) and [ADR-035](../standards/decisions/ADR-035-capture-profiles-not-a-platform-audio-ceiling.md) were Accepted on 2026-09-12. Its **wire shape does not exist yet**: the items under *Still owed* are unsettled, and no side implements a guess at them. A binding contract with an open shape is the point — it stops either builder inventing the shape while the boundaries hold.
**Corrected by:** [ADR-038](../standards/decisions/ADR-038-spoken-audio-node-is-a-node-service.md), which moves transport and storage off the Node — see the division of responsibility below.
**Home:** The Contracts Registry holds the separate [Files Node upload contract](https://github.com/Starisian-Technologies/sparxstar-contracts-registry/blob/main/Contracts/sparxstar-files-node/spoken-audio-upload.md) and [Spoken Audio Node asset-registration contract](https://github.com/Starisian-Technologies/sparxstar-contracts-registry/blob/main/Contracts/starmus-audio-recorder/spoken-audio-asset-registration.md). Capture UI consumes both. This path preserves the combined historical contract for compatibility.
**Sides:** the **capture UI package** (producer), the **media ingest service** (transport), and the **Spoken Audio Node** (authorizer, and consumer of the registered asset). ADR-038 made this a three-party seam; it was written as two, and the clauses below name their owning party rather than saying "the consumer" or "both sides" — wording that left the transport's obligations unstated.
**Concretizes:** ADR-034's role split at the point where a recording leaves the browser, and ADR-035's requirement that a capture profile travel with the asset.

---

## Why this contract exists

ADR-034 divides the stack but does not say what crosses the seam. Without that,
each side invents its own answer and the split reproduces the drift it was
filed to end. This states what the producer must send, what the transport must
accept and preserve, and what the Node must register — in terms each party can
verify in its own code.

## Division of responsibility

| Step | Owner |
| --- | --- |
| Microphone access, recording, local/offline handling, capture UX | capture UI package |
| Chunked upload client (retry, resume, backoff) | capture UI package |
| Receiving, validating, and acknowledging chunks; object storage operations; issuing short-lived access URLs | media ingest service |
| Object storage backend: **Cloudflare R2** | media ingest service |
| Authorizing upload and authorizing access | Spoken Audio Node |
| Acceptance, integrity verification, derivatives, quality measurement, processing jobs | Spoken Audio Node |

**ADR-038 corrects the first version of this table**, which gave chunk receipt
and immutable object storage to the Node. Transport is the standalone,
media-type-agnostic ingest service's. The Node's ownership is named rather than
described as "everything after": **acceptance, integrity, quality assessment,
derivative production, acoustic measurement, processing jobs, and authorization
of every read.** Storage operations and URL issuance stay the transport's even
after the asset exists, which an earlier draft of this paragraph blurred.

The producer therefore transfers to the ingest service under an authorization
the Node granted — it still never writes to object storage on its own account,
and the Node still never opens a microphone. No party re-implements another's
step.

## Terms fixed by existing code

These are read from the producer's working tree, not proposed. Every party on
this seam builds to them — capture UI, media ingest and the Node, which is three
and not the two an earlier wording implied — and any party changing one is a
change to this contract.

- **Resumable chunked upload.** The producer uses TUS (`tus-js-client`). A
  TUS-compatible endpoint is exposed by the media ingest service, not by the
  Node (ADR-038).
- **Chunk size is capped at 512 KB** and clamped by the producer. A larger
  chunk is a producer defect.
- **Per-chunk checksums are mandatory.** The producer currently sends `sha256`;
  whether that remains the algorithm is owed item 4 below, which is the only
  binding statement about it. Read the algorithm named here as a description of
  today's producer, not a term the transport can build to and forget.

  Integrity has two owners since ADR-038 and they are not the same check:

  - **Chunk-level, the transport's.** The media ingest service verifies each
    chunk as it arrives and reports the outcome. It does **not** discard a
    chunk that fails: it persists what it received and says so.
  - **Asset-level, the Node's.** The Node records the assembled original's
    integrity as `verified`, `failed`, or `unverified`. Only the third of those
    is specified today: **no asset-level checksum is defined on this seam**, so
    a Node that has nothing to verify against records `unverified` and treats
    the asset as kept-but-not-a-clean-source. It does not invent a field to
    check. Defining that checksum — whether the producer sends one, and under
    what key — is owed (item 6 below); `verified` and `failed` become reachable
    when it is, and not before.

    A chunk-level integrity failure is not one of these states and never
    becomes `unverified`. `unverified` describes an asset that arrived intact
    as far as the transport could tell and has no whole-asset checksum to
    confirm it — not one known to be damaged. The two are different facts and
    a Node must not report the second as the first.

    **Nothing here refuses a recording, and nothing here may be implemented as
    a refusal.** The transport persists what it received and reports the
    outcome, as the clause above binds it to; the producer retains its copy
    under ADR-011 and does not delete it on a failed transfer. What is *not*
    defined is how a transfer whose chunks keep failing reaches a durable
    terminal outcome — a failed-integrity state the Node can register, and an
    acknowledgement that lets the producer stop retrying something that cannot
    succeed. Until that is settled (item 7 below), such a recording is retained
    at both ends and accepted at neither, which is a gap to close and not a
    licence to discard it. INV-009 governs: deny nothing, quarantine instead.

    The three states are named now rather than later because the difference
    matters and is easy to collapse: a checksum that did not match and a
    checksum that was never supplied are different facts about a recording, and
    a schema that has only a boolean forces them together.

  Neither outcome refuses intake. That would contradict ADR-011's
  unconditional-capture rule, which this contract applies to integrity exactly
  as it applies to a missing profile below — the speaker does not lose their
  recording because a byte range disagreed. What a failed check costs the asset
  is its standing as a clean source for measurement, not its existence.
- **Every asset carries a client-minted UUID** (`crypto.randomUUID()`),
  transmitted as upload metadata. The producer refuses to run in a context
  where secure UUID generation is unavailable rather than falling back.
- **There is no full-file upload endpoint.** Adding one is forbidden on every
  side: it defeats resumability on the networks this platform is built for.
  ADR-038 states the same rule from the other end — no re-upload-from-scratch of
  a partially transferred original. A failed transfer is queued and resumed from
  the last acknowledged offset.

## Who owns the accepted asset

**Starmus Audio — the Spoken Audio Node — owns the accepted acoustic asset.**
This restates [ADR-038](../standards/decisions/ADR-038-spoken-audio-node-is-a-node-service.md),
which already places the asset and its acoustic measurements with that service;
it is written out here because a reading had appeared in which the capture UI
owned the asset by virtue of holding the bytes first, and this is the seam where
that reading did damage. Max Barrett confirmed the correction on 2026-09-14.

Recorded as a restatement and not as a ruling of its own. A platform decision
taken in a contract rather than an ADR is the failure the R2 backend needed
[ADR-040](../standards/decisions/ADR-040-object-storage-backend-is-cloudflare-r2.md)
to repair; this one needs no new ADR, because the decision already exists.

The producer holds a *recording on a device* and is responsible for it from the
moment the contributor submits it until the Node accepts it: that is what the
offline queue and the no-deletion-before-acceptance rule are for.

The obligation starts at submission, and saying so matters. Before that, the
recording is the contributor's own draft and retaking or discarding it is their
choice — [ADR-039](../standards/decisions/ADR-039-archive-never-edits-audio.md)
puts retake and discard in the capture experience for exactly that reason. Read
without the starting point, "no deletion before acceptance" would oblige a
contributor to keep every take they did not want, which is neither what ADR-011
protects nor anything this seam should impose. What ADR-011 forbids is the
*platform* discarding contributed material; a person deciding their own
unsubmitted draft is not that. The transport holds *bytes in motion* and owns neither
end of them. Once the Node accepts, the asset is the Node's — its identity, its
integrity, its lifecycle state, its derivatives and its measurements — and the
producer's copy is a cache it may release.

The practical consequence, and the reason this needed saying: the capture UI
never decides what an asset *is*. It does not rule on admissibility, it does not
name a codec it cannot establish, and it does not treat "the bytes left the
device" as "the platform has it". The point at which responsibility transfers is
acceptance by Starmus Audio, and nothing earlier.

## Storage backend

**The object storage backend is Cloudflare R2**, ratified by
[ADR-040](../standards/decisions/ADR-040-object-storage-backend-is-cloudflare-r2.md).

Recording it here alone was the first attempt, on the grounds that ADR-021
forbids editing an Accepted ADR in place. That left this contract as the only
canonical record of a platform decision, which leaves the decision trail
incomplete — so the ruling has its own ADR, extending ADR-038 rather than
amending it, and this section states what the ruling means for the parties on
this seam.

The binding part is the operation, not the vendor's surface: R2 is where objects
live. The **media ingest service** issues the short-lived access URLs, as the
responsibility table above and ADR-038 both have it — naming the backend does
not move URL issuance to it. That distinction is the authorization boundary:
a URL minted by the store rather than by the service is one the Node never
authorized, and an implementation reading this section alone could have built
exactly that. No other party addresses the store. The Node never writes to it on its own account, the producer never receives
a durable URL to it, and nothing outside the transport encodes an R2 path,
bucket name or endpoint — ADR-038's prohibition on durable storage URLs in
events and records is unaffected by naming the backend, and naming it is not
permission to leak it.

## Terms fixed by ADR-035

- **A capture profile travels with the asset** — `conversation`,
  `documentation`, or `import` — passed through unchanged by the transport and
  recorded on the asset by the Node, so a later reader can tell whether a
  measurement taken from it is admissible.
- **The transport preserves the capture profile and its attainment record, and
  interprets neither.** It carries both to the Node byte-for-byte: it does not
  validate the profile name against a list, does not compute or amend
  attainment, does not drop an attainment record it finds unfamiliar, and does
  not reject an asset on the strength of either. The media ingest service is
  media-type-agnostic by ADR-038 and therefore has no basis for reading these
  fields; a transport that interpreted them would be making an admissibility
  judgement that belongs to the Node, at a layer that cannot see what the
  judgement is for. Losing them is the same failure by omission: an asset whose
  profile did not survive the transport arrives indistinguishable from one
  captured without a profile at all, and those mean different things.
- **An asset that arrives with no profile is stored, and is not admissible as
  a source for acoustic measurement.** Neither the transport nor the Node
  rejects it: ADR-011's unconditional-capture rule binds every party on this
  seam, so the material is kept and the limitation is recorded, never used as
  grounds to discard a contributor's recording.
- **No party transcodes on the ingestion path.** The transport stores the bytes
  it received, unaltered; the Node registers those bytes as the original.
  `import` means the artifact is preserved as received. Derivatives are
  additional objects produced by the Node; the received bytes are immutable.
- **Neither the transport nor the Node applies a platform-wide sample-rate,
  bitrate, channel or codec ceiling.** Constraints belong to the profile the
  product chose.

## Forbidden on this seam

- Any party altering or discarding received bytes **on this seam**. The
  transport persists what arrived even when a chunk checksum fails; the Node
  records the integrity outcome. Neither treats a failed check as grounds to
  drop the material.

  This is an intake and transfer rule, and it does not reach past registration.
  Read as a blanket prohibition it would forbid the consent-derived and lawful
  destruction transitions ADR-013 and ADR-039 explicitly allow for raw audio as
  retention-governed carrier: INV-009's no-loss guarantee is scoped to
  contributions, and destruction under a retention rule or a consent withdrawal
  is a governed act, not a party on this seam deciding a recording is not worth
  keeping. What is forbidden here is exactly that: discarding *during intake*,
  on the strength of a failed check or an unreadable field.
- The producer reaching a CMS. The endpoint is currently CMS-shaped
  (`/wp-json/…/tus` in the producer's tree); under ADR-034 the endpoint becomes
  configuration supplied by the host, and the producer keeps no CMS path,
  nonce, or page global.
- The consumer rendering anything, or holding the reviewed transcript — that is
  ESU's, per the sibling contract.
- Any party keeping a second editable copy of another's source files.

## Still owed

The boundaries above bind now. The wire shape below does not exist, and no side
may invent the others'. Each item is owed by the named side, from its own code,
and this document is corrected from those answers:

1. **The endpoint path and auth model.** Owed jointly by the media ingest
   service and the Spoken Audio Node, which authorizes against it (ADR-038).
   Until then the producer treats both the endpoint and any auth header as
   injected configuration with no default — which is what its code now does.
2. **The upload metadata key set.** The producer sends `upload_uuid` plus
   product-supplied keys today; the agreed minimum set, and the profile's key
   name, are owed jointly and belong here once the producer, the transport and
   the Node can name them together.
3. **The acknowledgement and error envelope**, including which failures the
   producer must retry and which are terminal. Owed by the ingest service, with
   the Node's acceptance states alongside it. Note what the producer may not do
   with the answer: ADR-011 keeps the recording either way, so a terminal
   failure decides what happens next, never whether the material survives.
4. **Whether `sha256` remains the checksum algorithm.** It is what the
   producer sends today, having been raised from `sha1` in the producer's
   hardening work. The verifying side must confirm it verifies the same
   algorithm; a checksum the Node cannot verify is recorded as *unverified*
   rather than *failed*, and the material is kept either way.

   **Owed by both verifying parties, named rather than left to "the
   consumer"** — a word from when this seam had two sides, which on a
   three-party seam can leave the obligation with neither. The **media ingest
   service** confirms the algorithm it verifies chunks against; the **Spoken
   Audio Node** confirms the algorithm for asset-level integrity, once item 6
   settles whether an asset-level checksum exists at all. A change here is a
   producer change too.

5. **The upload metadata key name for the capture profile.** The producer sends
   it under the name its own `starmus:complete` contract already fixes, rather
   than inventing a second one, and will change to whatever this contract
   settles. The producer omits the key entirely when it has no profile, so an
   absent profile and an unreadable one stay distinguishable.

6. **An asset-level checksum, or the decision not to have one.** Per-chunk
   checksums say each range arrived intact; they do not say the assembled
   original is the recording the device produced. Whether the producer computes
   and sends a whole-asset digest — and under what key — is owed jointly. Until
   it is settled the Node records `unverified`, which is the honest state, and
   nothing implements a guessed field to make `verified` appear.

7. **The terminal outcome for a transfer whose chunks keep failing their
   checksums.** The transport persists what it received and reports it, and the
   producer keeps its copy — so nothing is lost — but there is no defined way
   for such a recording to be *accepted*, and no acknowledgement that tells the
   producer's queue to stop retrying something that cannot succeed. It is
   retained at both ends and accepted at neither.

   What is owed is that outcome: a failed-integrity state the Node can register
   against a partial, what the transport acknowledges so the queue can hold
   rather than retry, and whether the producer's copy is then released or kept
   pending a person. INV-009 sets the direction — quarantine, never deny — but
   the shape is a three-party decision and no repository implements a guess at
   it.

Routes to the Spoken Audio Node's builder, the capture UI package's builder and
the media ingest service's, jointly. **No repository implements a guess at items 1–7**; that is how phantom
identifiers ship.

## Consent, rights, and the CMS host

Not settled on this seam, and named here so they are not mistaken for settled.
Consent verification, the rights/credits/agreement record, and the CMS host all
lost their owner when ADR-034 demoted the CMS product. All three are filed in
[OQ-023](../standards/open-questions.md); **two carry a proposed owner and one
does not.** Consent is proposed to Helios and the rights record to the
governed-artifact lineage layer, both with their grounds. The CMS host has no
candidate in this registry at all, and saying otherwise would make an unowned
component look assigned. No party on this
seam may assume another holds them, and the capture UI's browser-local
`consentGranted` flag is not consent verification.

## Enforcement

One shared conformance suite, run by **every** side against the same cases — an
upload the producer generates, the transport accepts and acknowledges, and the
Node registers. Two suites that agree today is the failure mode this replaces,
and three parties make it likelier rather than less. The suite does not exist
yet; it is part of standing up the Node and wiring it to the transport.

<!-- source: contracts/the-locket-no-provider-held-key.md -->
# Platform Invariant — The Locket: No Provider-Held Key to User Content

**Status:** Draft — for Chief Architect / maintainer ratification. **Not Accepted.** Until Accepted, `WPAD-ADR-005` remains `Proposed — blocked`.
**Home:** this registry (`sparxstar-architecture-governance-registry`, `standards/invariants.md`) is the cross-repo source of truth for this invariant. Repos reference it by ID; they do not restate it.
**Invariant ID:** `INV-0NN` — placeholder. The platform registry owner assigns the real number on merge. Do not let any repo cite a fabricated number before then — cite "the pending Locket invariant" until this is Accepted and numbered.
**Ratifying ADR:** assigned on acceptance — not self-minted (collision discipline).
**Applies to:** Helios (identity/key authority — must never emit raw user-content key material; a key manager that returns `rawKey` violates this), ESU / Sky (intake — receives disclosed content via explicit wrap only), Dheghom (vault — stores ciphertext), and every client that holds user content, of which WordPad is the first concrete Locket implementation.
**Cross-references:** `WPAD-ADR-005` (WordPad-scoped record citing this invariant); `WPAD-THREAT-MODEL-v0.5` (the analysis that surfaced the ruling, including the client-integrity and key-distribution boundaries below).

## Statement

Sparxstar holds no key material capable of decrypting a user's individual content, and operates no mechanism that can produce such material — except a per-item wrap that the user's own client creates as an explicit, recorded act of disclosure.

This is the cryptographic form of Layer 0 — The Locket in `SPARXSTAR_AIWA_Platform_Vision_v3`: "Zero-knowledge posture. The platform cannot read Locket contents. Data is encrypted client-side; the decryption key never leaves the device secure hardware enclave (FIDO2/WebAuthn)," with movement out of the Locket defined there as "an affirmative sovereignty event — a specific, cryptographically provable act of disclosure." This invariant does not introduce new policy; it formalizes that committed principle as an enforceable platform rule and names the point at which the sole exception applies.

## What this requires of every component

1. **Encryption and key derivation happen on the user's device.** The key that decrypts a user's Locket content is derived and held client-side. No server receives it, derives it, escrows it, or can reconstruct it.
2. **Backend services see only ciphertext, wrapped keys, or hashes.** Storage (object stores, key stores), sync, and transport carry opaque material. A total breach of any backend surface yields no readable user content, except for the narrow set of items a user has already disclosed under requirement 3 — a breach cannot newly decrypt anything the user has not affirmatively disclosed.
3. **The only decryption Sparxstar may perform is on content the user has explicitly disclosed to it**, by that user's client creating a wrap to a named Sparxstar processing key, for a named purpose. Absent that per-item wrap, Sparxstar cannot decrypt — not "does not," cannot. Any statement of the form "Sparxstar can never read your content" is therefore false for disclosed items and true for everything else, and must be worded that way wherever it is made.
4. **No provider-held recovery or escrow key.** Recovery redundancy for a user's own access runs through user-held material only (a user recovery key, the user's other devices, future user/device identity keys). No Sparxstar-held backup key, and no standing institutional escrow key, may wrap a user's content. An institution (e.g. a school) that participates in a user's world does so as an ordinary recipient of items the user explicitly shares — never as a silent holder of standing decryption capability over the user's account.
5. **Disclosure is recorded and irreversible in the honest sense.** The affirmative act that creates a disclosure wrap is logged as an event. Note plainly, in any product surface, that disclosure cannot be cryptographically retracted after the fact: rotating or removing a wrap protects future items, not what a recipient has already received.

## Rationale

- **Sovereignty is a property, not a promise.** A capability that exists can be compelled — by legal process, by a compromised insider, by a future operator. The Vision's founding claim ("a promise is worthless; a cryptographic guarantee is not") holds only if the guarantee is structural. Custody of a key converts the guarantee back into a promise. This invariant forbids that custody.
- **It relocates rather than removes legal pressure, and honesty about that is part of the invariant.** Removing provider keys means compelled disclosure of stored content yields ciphertext. It does not make the platform warrant-proof: the code Sparxstar serves (client-integrity) and the identity keys it publishes (key-distribution) remain pressure points. No component or claim may assert warrant-proofness. See Boundaries.

## Boundaries — what this invariant does NOT claim

- **It does not claim client-integrity.** The guarantee holds only while the client code the user runs is honest. A compromised or compelled build defeats it regardless of what the client would otherwise refuse to send. Components delivered as web/browser code must treat verifiable delivery (signed/pinned builds, transparency) as a separate, tracked obligation — it is not granted by this invariant.
- **It does not claim key-distribution integrity.** When one user wraps content to another user's or a service's public key, that public key is asserted by Sparxstar's identity layer. A dishonest directory can substitute keys at share time. Mitigations (key transparency, first-use pinning) are a separate obligation.
- **It does not govern metadata.** Titles, sizes, timestamps, and the share graph are outside "content" unless a component explicitly encrypts them. Components handling user content should minimize and, where feasible, encrypt metadata; this invariant does not by itself require it.
- **It does not govern collective/community layers.** This invariant is Layer 0 (individual sovereignty). The Vision's outer layers (Community / Briefcase and beyond) have their own governance; content that a user has moved out of the Locket via an affirmative sovereignty event is governed by the layer it moved into, not by this invariant.

## Consequence — what is now forbidden

- Any server-side path that derives, receives, escrows, or reconstructs a user's content-decryption key.
- Any provider-held or institution-held standing key that can decrypt a user's content without that user's per-item disclosure wrap.
- Any product or marketing statement asserting Sparxstar "can never read" user content without the disclosed-items exception, or asserting warrant-proofness.
- (Named for Helios specifically, per Applies to above:) returning raw user-content key material from a key-management call. Helios may hand back only material the client unwraps locally.

## Open / to confirm at ratification

- Assign the real invariant number.
- Confirm the exact Vision passage and section id to cite (Layer 0 / The Locket) so the citation is stable, not a page reference.
- Confirm whether any existing component (notably Helios's `rawKey` path, flagged in WordPad's D7) is currently in violation and needs a remediation item opened against it in the same ratification.

## Provenance

Maintainer ruling, session of 2026-08-10 (recorded in `WPAD-THREAT-MODEL-v0.5` §0.1). Grounded in `SPARXSTAR_AIWA_Platform_Vision_v3`, Layer 0 ("The Locket"), which marks the Locket's form as `[OPEN]` while its principle is locked — this invariant formalizes the locked principle.

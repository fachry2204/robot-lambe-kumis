# Roadmap

## Phase 1 — Foundation
- Laravel application, authentication, roles, settings.
- Vue 3 + Vite dashboard shell.
- MySQL migrations and seeders.
- Activity log and secure configuration.

## Phase 2 — Editorial
- News source registry and article records.
- Duplicate detection.
- Fact-check checklist and citations.
- Editorial approval states.

## Phase 3 — Content Studio
- Carousel projects and slide editor.
- Brand templates: Headline Dominan (Kiri), Editorial Banner (Kanan).
- Pillow rendering worker and preview.
- Caption and hashtag drafts.

## Phase 4 — Media and Publishing
- Private local media storage.
- HTTPS media delivery for Buffer.
- Buffer connection settings and token encryption.
- Approval-gated publishing and status reconciliation.

## Phase 5 — Automation and Analytics
- Scheduled news discovery.
- Queue monitoring and retries.
- Publication analytics and reporting.
- Backup, retention, and operational monitoring.

## Acceptance rules
- No automatic publishing without an explicit approval record.
- Failed Buffer jobs remain visible and retryable.
- Every published post links to its source articles, content project, media assets, and Buffer post identifier.

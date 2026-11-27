# ERE — AI PROVIDER MANAGEMENT INITIAL AUDIT REPORT
## Pre-Implementation Repository Inspection & Architecture Plan

**Project:** Ethiopian Real Estate Marketplace (ERE / EthioProperty)  
**Date:** November 11, 2026  
**Auditor:** Antigravity AI Assistant  
**Status:** Audit Completed — Architecture Formulated  

---

## 1. Executive Summary & Existing Foundations

A comprehensive audit of the ERE repository was performed prior to implementing the Centralized AI Provider Management system. The objective is to establish secure, frontend-managed AI provider configuration, credential encryption, active provider switching, connection testing, and global AI ON/OFF control without introducing duplicate frameworks or exposing secrets.

### Key Audit Findings

| Component | Existing Repository State | Plan for AI Provider Management |
|---|---|---|
| **Settings Architecture** | `SystemSetting` model and `SettingService` exist in `App\Domains\Administration\`. Stores key-value settings with JSON casting, group filtering, and cache invalidation. | Reuse `SettingService` for global AI feature toggles (`ai_enabled`, `ai_active_provider`). |
| **Encrypted Storage** | Laravel `Illuminate\Support\Facades\Crypt` is available. No existing dedicated encrypted provider table exists. | Create dedicated `ai_provider_configurations` table storing AES-256-GCM encrypted API keys (`api_key_encrypted`), selected models, connection telemetry, and model catalogs. |
| **AI Copy Assistant** | `AiListingCopyService` in `App\Domains\AI\Services\` implemented as a deterministic template engine supporting English, Amharic, and Afaan Oromo. | Extend `AiListingCopyService` into a hybrid service that calls `AiProviderManager` when AI is enabled, with seamless fallback to the deterministic engine when AI is OFF or on provider errors. |
| **RBAC Architecture** | Custom domain RBAC in `App\Domains\User\Models\User` with `hasPermission()` and `hasRole()`, enforced via `EnsureUserHasPermission` middleware. Super Admin has universal access. | Seed granular permissions: `ai_providers.view`, `ai_providers.manage`, `ai_providers.test_connection`, `ai_providers.toggle`, `ai_providers.delete_credentials`. Grant to `super_admin` and `platform_admin`. |
| **Audit Service** | `AuditService` in `App\Domains\Administration\Services\` with automated sensitive key redaction (`api_key`, `secret`, `token`, etc.). | Leverage `AuditService` for all AI provider configuration changes, active provider switching, and ON/OFF toggling. |
| **Admin UI Shell** | `<x-ere.dashboard-shell>` component used across Admin dashboards and settings (`financial-security.blade.php`, `cma`). | Build `/admin/settings/ai-providers` using `<x-ere.dashboard-shell>` adhering to ERE design system and `frontend-design` instructions. |
| **HTTP Client & External APIs** | Laravel `Http` client (`Illuminate\Support\Facades\Http`) used across Fayda, Telebirr, and Chapa integrations. | Implement unified HTTP client adapters with strict timeouts (10s), bounded output tokens, and SSRF prevention. |

---

## 2. Supported AI Providers & Architecture

Three initial providers will be supported via a unified `AiProviderInterface`:

1. **Google Gemini API (`gemini`)**
   - Base URL: `https://generativelanguage.googleapis.com/v1beta`
   - Authentication: `x-goog-api-key` header
   - Text generation: `/models/{model}:generateContent`
   - Default model: `gemini-2.0-flash` (also supports `gemini-1.5-flash`, `gemini-1.5-pro`)

2. **Groq API (`groq`)**
   - Base URL: `https://api.groq.com/openai/v1`
   - Authentication: `Authorization: Bearer {apiKey}`
   - Text generation: `/chat/completions`
   - Default model: `llama-3.3-70b-versatile` (also supports `llama-3.1-8b-instant`, `mixtral-8x7b-32768`)

3. **OpenRouter API (`openrouter`)**
   - Base URL: `https://openrouter.ai/api/v1`
   - Authentication: `Authorization: Bearer {apiKey}` with `HTTP-Referer` and `X-Title`
   - Text generation: `/chat/completions`
   - Default model: `meta-llama/llama-3.3-70b-instruct` (also supports `anthropic/claude-3.5-sonnet`, `openai/gpt-4o`)

---

## 3. Secret Protection & Security Invariants

1. **Zero Plaintext Exposure:** API keys are encrypted at rest using Laravel's application key. Decrypted keys never enter view data, JavaScript variables, cookies, web storage, or API responses.
2. **Masked Presentation:** The frontend receives only boolean existence flags (`has_api_key: true`) and masked placeholders (`••••••••••••••••••••`).
3. **Fail-Closed Decryption:** If key decryption fails, the connection status is flagged as failed; it never falls back to plaintext.
4. **Server-Side Execution:** All provider communication originates strictly from the Laravel backend. No browser-side API calls to third-party AI endpoints.
5. **Fail-Safe Template Fallback:** When AI is disabled, or if the provider times out / fails, the system automatically falls back to the deterministic, Proclamation-compliant template engine without failing the user request.
6. **Rate Limiting:** Backend limits connection tests (10/min) and AI copy generation requests (30/min).

---

## 4. Implementation Plan

- **Stage 2:** Database migration for `ai_provider_configurations` and seeder for permissions and initial provider records.
- **Stage 3:** Domain abstraction: `AiProviderInterface`, `GeminiProvider`, `GroqProvider`, `OpenRouterProvider`, and `AiProviderManager`.
- **Stage 4:** Admin Controller (`AiProviderAdminController`) handling settings view, credential storage, model selection, active provider switching, test connection, and global toggle.
- **Stage 5:** Admin Blade frontend (`resources/views/admin/settings/ai-providers.blade.php`) using Tailwind CSS and Alpine.js.
- **Stage 6:** Integrate `AiListingCopyService` with `AiProviderManager` while preserving deterministic template generation as default and fallback.
- **Stage 7:** Unit & Feature Tests (`tests/Feature/AiProviderManagementTest.php`).
- **Stage 8:** Playwright End-to-End Tests (`tests/e2e/ai-provider-management.spec.ts`).
- **Stage 9:** Final closeout report (`docs/reports/ai-provider-management-implementation-report.md`).


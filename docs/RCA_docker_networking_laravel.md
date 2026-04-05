# Root Cause Analysis: Docker/Laravel Networking Issue

**Date Recorded:** 2026-04-05
**Environment:** Local/Production Docker Containerization

---

## ❌ Problem Identified
The application encountered `php_network_getaddresses: getaddrinfo failed` errors for `db` and `redis` hosts during initialization and runtime.

### 1. Docker Network Mismatch
The application was attempting to resolve services on a specific network (`gold-engine-network`), but Docker Compose was sometimes applying project-prefixes (e.g., `gold-pricing-engine_gold-engine-network`), causing internal DNS failures.

### 2. Missing Service Tooling
Terminal tests using `ping db` were failing. 
*   **Finding:** This was a "False Positive" failure. The PHP/App container image does not include the `iputils-ping` utility by default. The network was fine, but the tool was missing.

---

## 🟢 Final Diagnosis
The root cause was a combination of **Docker Compose misconfiguration**, **asynchronous container initialization** (trying to run Laravel commands before the database was fully 'Up'), and **stale Laravel configuration caches** pointing to previous hostnames.

---

## ✅ Fixes Implemented
1.  **Network Standardization:** Explicitly defined the bridge network in `docker-compose.yml`.
2.  **Graceful Handshaking:** Added `depends_on` conditions with health checks to ensure the app waits for `db` and `redis`.
3.  **Clean State Management:** Added mandatory `config:clear` and `cache:clear` steps to the deployment sequence.
4.  **Rebuild Strategy:** Executed `docker compose down -v && up -d --build` to force a clean dependency layer.

---

## 🚀 Lessons Learned
*   Always clear Laravel caches when switching between local/Docker environments.
*   The absence of the `ping` utility inside a container is not proof of a network failure.
*   Explicitly named networks in `docker-compose` prevent prefix-related resolution errors.

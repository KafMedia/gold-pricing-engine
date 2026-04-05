# 🏆 Gold Pricing Engine: Complete Production Guide
**One-File Administrative & Technical Manual**

This document contains everything required to understand, deploy, and manage the Gold Pricing Engine. It covers the system logic, server setup, and external API requirements.

---

## 1. System Architecture (How it Works)

The system is a background **Autonomous Pricing Engine**. It requires no manual input once started.

### The Cycle Flow
1. **Fetch:** Every 60 seconds (60s), the **Gold Worker** calls the [GoldAPI.io](https://www.goldapi.io) to get the live market price.
2. **Calculate:** For every product in your Shopify store marked as `dynamic`, the engine calculates a new retail price using your custom formula (Weight × Purity + Making Charge + Margin).
3. **Validate:** 
   - **Change Detection:** If the price hasn't moved by more than $0.10, it skips the update to save API points.
   - **Circuit Breaker:** If the price spikes by >5% in one minute, the system **Freezes** automatically to protect your profits.
4. **Push:** The new prices and breakdown values (Gold Value vs Making Charge) are pushed to Shopify via the GraphQL Bulk API.
5. **Log:** Every single change is recorded in a MySQL audit log for your review.

---

## 2. External API Requirements (MUST HAVE)

To make this system work, you **must** provide the following two sets of credentials in your `.env` file:

### A. GoldAPI.io (The Data Source)
*   **Plan Required:** **Professional Plan** ($79.99/mo). 
*   **Why:** You need at least 10,000 requests per month to support 60-second polling during market hours.
*   **Variable:** `GOLDAPI_KEY`

### B. Shopify Custom App (The Destination)
You must create a "Custom App" in your Shopify Admin and grant these **4 Specific Scopes**:
1.  `write_products` (To update the actual retail price)
2.  `read_products` (To see your inventory)
3.  `write_metafields` (To update breakdown values and the storefront ticker)
4.  `read_metafields` (To read product weight and purity)
*   **Variable:** `SHOPIFY_ACCESS_TOKEN`

---

## 3. VPS Infrastructure Requirements

Your VPS (Virtual Private Server) should run **Ubuntu 22.04 LTS**.

### Required Software
The project is "Dockerized," so you only need to install two things on the server:
1.  **Docker:** To run the isolated containers (PHP, MySQL, Redis).
2.  **Docker Compose (V2):** To manage the multi-container setup.

### Security & Ports
| Port | Protocol | Purpose | Access |
| :--- | :--- | :--- | :--- |
| **80 / 443** | HTTP/S | Health Check API | Public |
| **22** | SSH | Remote Management | Your IP |
| **3306** | MySQL | Database | **INTERNAL ONLY** |
| **6379** | Redis | Caching/Metrics | **INTERNAL ONLY** |

---

## 4. Deployment Steps (First Time Setup)

### Step 1: Provision the Folder
```bash
sudo mkdir -p /opt/gold-pricing-engine
sudo chown -R $USER:$USER /opt/gold-pricing-engine
cd /opt/gold-pricing-engine
```

### Step 2: Create the `.env` File
Create a file named `.env` in that folder and paste your keys. 
> [!IMPORTANT]
> Set `SHADOW_MODE=true` for the first 24 hours to see calculations without changing Shopify prices. Set to `false` when ready to go live.

### Step 3: Launch the Engine
```bash
docker compose up -d --build
```

### Step 4: Initialize the Database & Metafields
Run these two commands **once** to set up the system:
```bash
# 1. Create the database tables
docker exec gold-pricing-engine-app-1 php artisan migrate --force

# 2. Create the 20 required Shopify Metafield definitions
docker exec gold-pricing-engine-app-1 php artisan shopify:create-metafields
```

---

## 5. Operations & Health Monitoring

### How to check if the system is healthy
You can visit `http://YOUR_VPS_IP/api/health` in your browser. It will return:
*   `status`: "healthy"
*   `is_frozen`: (True if the circuit breaker tripped)
*   `spot_usd`: The last gold price fetched.

### Emergency Commands
| Action | Command |
| :--- | :--- |
| **Freeze Updates** | `curl -X POST http://localhost/api/freeze -H "X-Admin-Secret: YOUR_SECRET"` |
| **Resume Updates** | `curl -X POST http://localhost/api/unfreeze -H "X-Admin-Secret: YOUR_SECRET"` |
| **View Live Logs** | `docker logs -f gold-pricing-engine-app-1` |
| **Check Metrics** | `docker exec gold-pricing-engine-redis-1 redis-cli get gold_engine:metrics:total_variants_updated` |

---

## 6. Business Logic Summary

*   **Shadow Mode:** While `SHADOW_MODE=true`, the worker runs and logs everything, but **does not** send prices to Shopify. Use this for testing.
*   **Market Hours:** The system automatically slows down polling to every 5 minutes when markets are closed (Friday night to Sunday night).
*   **Rounding:** All prices are automatically rounded **UP** to the nearest 5 AED (e.g., 4131.08 becomes 4135.00).

---
*Document Version: 1.1 — Updated April 2026*

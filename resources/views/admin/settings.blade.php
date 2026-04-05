<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Universal Control Panel | Gold Pricing Engine</title>
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;600&display=swap" rel="stylesheet">
    <style>
        :root[data-theme="dark"] {
            --bg: #0f172a;
            --card: #1e293b;
            --primary: #f59e0b;
            --secondary: #334155;
            --accent: #10b981;
            --text: #f8fafc;
            --border: rgba(255, 255, 255, 0.05);
            --input-bg: #0f172a;
            --input-border: #334155;
            --help: #64748b;
            --warning: #f87171;
        }

        :root[data-theme="light"] {
            --bg: #f1f5f9;
            --card: #ffffff;
            --primary: #d97706;
            --secondary: #e2e8f0;
            --accent: #059669;
            --text: #0f172a;
            --border: rgba(0, 0, 0, 0.05);
            --input-bg: #ffffff;
            --input-border: #cbd5e1;
            --help: #64748b;
            --warning: #dc2626;
        }

        body {
            font-family: 'Outfit', sans-serif;
            background-color: var(--bg);
            color: var(--text);
            margin: 0;
            padding: 2rem;
            min-height: 100vh;
            transition: background-color 0.3s;
        }

        .container { max-width: 900px; margin: 0 auto; }

        header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }

        .header-actions { display: flex; gap: 1rem; align-items: center; }

        h1 { font-size: 1.6rem; margin: 0; display: flex; align-items: center; gap: 0.75rem; }
        .badge { background: var(--secondary); padding: 0.25rem 0.75rem; border-radius: 2rem; font-size: 0.75rem; color: var(--help); }

        .btn-icon {
            background: var(--card);
            border: 1px solid var(--border);
            color: var(--text);
            padding: 0.5rem;
            border-radius: 0.5rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s;
        }
        .btn-icon:hover { background: var(--secondary); }

        .logout-btn {
            background-color: transparent;
            color: var(--help);
            border: 1px solid var(--secondary);
            padding: 0.5rem 1rem;
            border-radius: 0.5rem;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            transition: all 0.2s;
        }
        .logout-btn:hover { background-color: var(--secondary); color: var(--text); }

        /* ACCORDION STYLES */
        .accordion-item {
            background-color: var(--card);
            border-radius: 1rem;
            border: 1px solid var(--border);
            margin-bottom: 1rem;
            overflow: hidden;
            box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1);
        }

        .accordion-header {
            padding: 1.25rem 1.5rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            user-select: none;
            transition: background-color 0.2s;
        }
        .accordion-header:hover { background-color: var(--secondary); }
        .accordion-header h2 { font-size: 1rem; margin: 0; color: var(--primary); display: flex; align-items: center; gap: 0.75rem; text-transform: uppercase; letter-spacing: 0.05em; font-weight: 600; }
        .accordion-icon { transition: transform 0.3s; color: var(--help); }
        
        .accordion-content {
            padding: 0;
            max-height: 0;
            transition: max-height 0.3s ease-out, padding 0.3s ease;
            overflow: hidden;
        }
        .accordion-item.active .accordion-content {
            max-height: 2000px;
            padding: 1.5rem;
            border-top: 1px solid var(--border);
        }
        .accordion-item.active .accordion-icon { transform: rotate(180deg); }

        .form-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 1.5rem; }
        .form-group { margin-bottom: 1.2rem; }
        .form-group.full { grid-column: span 2; }

        label { display: block; margin-bottom: 0.4rem; font-size: 0.85rem; color: var(--text); opacity: 0.8; }
        
        .input-wrapper { position: relative; display: flex; align-items: center; }

        input, select {
            width: 100%;
            padding: 0.75rem;
            border-radius: 0.5rem;
            border: 1px solid var(--input-border);
            background-color: var(--input-bg);
            color: var(--text);
            font-size: 0.9rem;
            box-sizing: border-box;
            transition: all 0.2s;
        }
        input:focus, select:focus { outline: none; border-color: var(--primary); box-shadow: 0 0 0 3px rgba(245, 158, 11, 0.1); }

        .show-pass {
            position: absolute;
            right: 0.75rem;
            background: none;
            border: none;
            color: var(--help);
            cursor: pointer;
            font-size: 0.7rem;
            font-weight: 600;
        }

        .risk-banner {
            background-color: rgba(239, 68, 68, 0.1);
            border-left: 4px solid var(--warning);
            padding: 0.75rem 1rem;
            margin-bottom: 1.5rem;
            border-radius: 0.25rem;
            font-size: 0.85rem;
            color: var(--warning);
        }

        .save-bar {
            position: sticky;
            bottom: 1rem;
            background: var(--card);
            backdrop-filter: blur(12px);
            padding: 1rem 1.5rem;
            border-radius: 1rem;
            border: 1px solid var(--border);
            display: flex;
            justify-content: space-between;
            align-items: center;
            box-shadow: 0 -10px 15px -3px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }

        .save-btn {
            background-color: var(--primary);
            color: white;
            border: none;
            padding: 0.6rem 1.5rem;
            border-radius: 0.5rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }

        .alert { padding: 0.75rem 1rem; border-radius: 0.5rem; margin-bottom: 1.5rem; font-size: 0.85rem; }
        .alert-success { background: rgba(16, 185, 129, 0.1); border: 1px solid var(--accent); color: var(--accent); }
        .alert-error { background: rgba(239, 68, 68, 0.1); border: 1px solid var(--warning); color: var(--warning); }

        .help-text { font-size: 0.7rem; color: var(--help); margin-top: 0.3rem; line-height: 1.4; }

        @media (max-width: 640px) { .form-grid { grid-template-columns: 1fr; } .form-group.full { grid-column: span 1; } }
    </style>
    <script>
        function setTheme(theme) {
            document.documentElement.setAttribute('data-theme', theme);
            localStorage.setItem('theme', theme);
            document.getElementById('theme-icon').textContent = theme === 'dark' ? '☀️' : '🌙';
        }

        function toggleTheme() {
            setTheme(localStorage.getItem('theme') === 'dark' ? 'light' : 'dark');
        }

        function toggleVisibility(inputId, btn) {
            const input = document.getElementById(inputId);
            input.type = input.type === 'password' ? 'text' : 'password';
            btn.textContent = input.type === 'password' ? 'SHOW' : 'HIDE';
        }

        function toggleAccordion(header) {
            header.parentElement.classList.toggle('active');
        }

        /** 
         * AJAX Diagnostic Tests
         */
        async function runDiagnostic(type, btn) {
            const statusDiv = document.getElementById(`status-${type}`);
            const originalText = btn.textContent;
            
            // 1. Loading State
            btn.disabled = true;
            btn.textContent = 'Testing... 🔄';
            statusDiv.innerHTML = '<span style="color: var(--help)">Contacting server...</span>';
            statusDiv.style.display = 'block';

            try {
                const response = await fetch(`/{{ env('ADMIN_PREFIX', 'admin') }}/test/${type}`, {
                    method: 'POST',
                    headers: {
                        'X-CSRF-TOKEN': '{{ csrf_token() }}',
                        'Content-Type': 'application/json',
                        'Accept': 'application/json'
                    }
                });

                const result = await response.json();
                let dataHtml = '';
                
                if (typeof result.data === 'object') {
                    dataHtml = `<br><small style="color: var(--help)">${JSON.stringify(result.data).replace(/["{}]/g, '').replace(/,/g, ' | ')}</small>`;
                } else if (result.data) {
                    dataHtml = `<br><small style="color: var(--help)">${result.data}</small>`;
                }

                if (result.success) {
                    statusDiv.innerHTML = `✅ <strong style="color: var(--accent)">${result.message}</strong>${dataHtml}`;
                } else {
                    statusDiv.innerHTML = `❌ <strong style="color: var(--warning)">${result.message}</strong>${dataHtml}`;
                }
            } catch (error) {
                statusDiv.innerHTML = `❌ <strong style="color: var(--warning)">Network Error: Could not reach the API endpoint.</strong>`;
            } finally {
                btn.disabled = false;
                btn.textContent = originalText;
            }
        }

        document.addEventListener('DOMContentLoaded', () => {
            setTheme(localStorage.getItem('theme') || 'dark');
        });
    </script>
</head>
<body>
    <div class="container">
        <header>
            <h1>🛠️ Universal Control <span class="badge">Master Dashboard</span></h1>
            <div class="header-actions">
                <button class="btn-icon" onclick="toggleTheme()" title="Toggle Theme"><span id="theme-icon">🌙</span></button>
                <form action="{{ route('admin.logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="logout-btn">Log Out</button>
                </form>
            </div>
        </header>

        @if(session('success'))
            <div class="alert alert-success">✓ {{ session('success') }}</div>
        @endif

        @if($errors->any())
            <div class="alert alert-error">⚠ {{ $errors->first() }}</div>
        @endif

        <form action="{{ route('admin.settings.save') }}" method="POST">
            @csrf

            <!-- ACCORDION 1: ENGINE & APIs -->
            <div class="accordion-item active">
                <div class="accordion-header" onclick="toggleAccordion(this)">
                    <h2>🚀 Pricing Engine & APIs</h2>
                    <span class="accordion-icon">▼</span>
                </div>
                <div class="accordion-content">
                    <div class="form-grid">
                        <div class="form-group full">
                            <label for="SHOPIFY_STORE_URL">Shopify Store Domain</label>
                            <input type="text" id="SHOPIFY_STORE_URL" name="SHOPIFY_STORE_URL" value="{{ $settings['SHOPIFY_STORE_URL'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="SHOPIFY_CLIENT_ID">Shopify Client ID</label>
                            <input type="text" id="SHOPIFY_CLIENT_ID" name="SHOPIFY_CLIENT_ID" value="{{ $settings['SHOPIFY_CLIENT_ID'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="SHOPIFY_CLIENT_SECRET">Shopify Client Secret</label>
                            <div class="input-wrapper">
                                <input type="password" id="SHOPIFY_CLIENT_SECRET" name="SHOPIFY_CLIENT_SECRET" value="{{ $settings['SHOPIFY_CLIENT_SECRET'] }}" required>
                                <button type="button" class="show-pass" onclick="toggleVisibility('SHOPIFY_CLIENT_SECRET', this)">SHOW</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="GOLDAPI_KEY">GoldAPI License Key</label>
                            <div class="input-wrapper">
                                <input type="password" id="GOLDAPI_KEY" name="GOLDAPI_KEY" value="{{ $settings['GOLDAPI_KEY'] }}" required>
                                <button type="button" class="show-pass" onclick="toggleVisibility('GOLDAPI_KEY', this)">SHOW</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="SHOPIFY_API_VERSION">Shopify API Version</label>
                            <input type="text" id="SHOPIFY_API_VERSION" name="SHOPIFY_API_VERSION" value="{{ $settings['SHOPIFY_API_VERSION'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="SHADOW_MODE">Execution Mode</label>
                            <select name="SHADOW_MODE">
                                <option value="true" {{ $settings['SHADOW_MODE'] ? 'selected' : '' }}>Shadow (Simulation)</option>
                                <option value="false" {{ !$settings['SHADOW_MODE'] ? 'selected' : '' }}>Production (Live Sync)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="SHOPIFY_RATE_LIMIT_TOKENS">GraphQL Rate Limit</label>
                            <input type="number" name="SHOPIFY_RATE_LIMIT_TOKENS" value="{{ $settings['SHOPIFY_RATE_LIMIT_TOKENS'] }}" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACCORDION 2: CURRENCIES & RATES -->
            <div class="accordion-item">
                <div class="accordion-header" onclick="toggleAccordion(this)">
                    <h2>💰 Currencies & Global Rates</h2>
                    <span class="accordion-icon">▼</span>
                </div>
                <div class="accordion-content">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="STORE_CURRENCY">Primary Store Currency</label>
                            <select name="STORE_CURRENCY">
                                <option value="AED" {{ $settings['STORE_CURRENCY'] === 'AED' ? 'selected' : '' }}>AED (UAE Dirham)</option>
                                <option value="QAR" {{ $settings['STORE_CURRENCY'] === 'QAR' ? 'selected' : '' }}>QAR (Qatari Riyal)</option>
                                <option value="SAR" {{ $settings['STORE_CURRENCY'] === 'SAR' ? 'selected' : '' }}>SAR (Saudi Riyal)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="CURRENCY_RATE_AED">AED Exchange Rate (vs USD)</label>
                            <input type="text" name="CURRENCY_RATE_AED" value="{{ $settings['CURRENCY_RATE_AED'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="CURRENCY_RATE_QAR">QAR Exchange Rate (vs USD)</label>
                            <input type="text" name="CURRENCY_RATE_QAR" value="{{ $settings['CURRENCY_RATE_QAR'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="CURRENCY_RATE_SAR">SAR Exchange Rate (vs USD)</label>
                            <input type="text" name="CURRENCY_RATE_SAR" value="{{ $settings['CURRENCY_RATE_SAR'] }}" required>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACCORDION 3: INFRASTRUCTURE (DB & REDIS) -->
            <div class="accordion-item">
                <div class="accordion-header" onclick="toggleAccordion(this)">
                    <h2>🏗️ Infrastructure (MySQL & Redis)</h2>
                    <span class="accordion-icon">▼</span>
                </div>
                <div class="accordion-content">
                    <div class="risk-banner">
                        <strong>⚠ Warning:</strong> Changes here connect directly to your database and cache. Incorrect values will stop the entire application from working.
                    </div>
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="DB_HOST">Database Host</label>
                            <input type="text" name="DB_HOST" value="{{ $settings['DB_HOST'] }}" required>
                            <p class="help-text">Use 'db' for Docker or '127.0.0.1' for local.</p>
                        </div>
                        <div class="form-group">
                            <label for="DB_DATABASE">Database Name</label>
                            <input type="text" name="DB_DATABASE" value="{{ $settings['DB_DATABASE'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="DB_USERNAME">Database Username</label>
                            <input type="text" name="DB_USERNAME" value="{{ $settings['DB_USERNAME'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="DB_PASSWORD">Database Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="DB_PASSWORD" name="DB_PASSWORD" value="{{ $settings['DB_PASSWORD'] }}">
                                <button type="button" class="show-pass" onclick="toggleVisibility('DB_PASSWORD', this)">SHOW</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="REDIS_HOST">Redis Host</label>
                            <input type="text" name="REDIS_HOST" value="{{ $settings['REDIS_HOST'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="REDIS_CLIENT">Redis Client Type</label>
                            <select name="REDIS_CLIENT">
                                <option value="phpredis" {{ $settings['REDIS_CLIENT'] === 'phpredis' ? 'selected' : '' }}>phpredis (Faster)</option>
                                <option value="predis" {{ $settings['REDIS_CLIENT'] === 'predis' ? 'selected' : '' }}>predis (Native PHP)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="REDIS_PASSWORD">Redis Password</label>
                            <div class="input-wrapper">
                                <input type="password" id="REDIS_PASSWORD" name="REDIS_PASSWORD" value="{{ $settings['REDIS_PASSWORD'] }}">
                                <button type="button" class="show-pass" onclick="toggleVisibility('REDIS_PASSWORD', this)">SHOW</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="DB_PORT">Database Port</label>
                            <input type="number" name="DB_PORT" value="{{ $settings['DB_PORT'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="REDIS_PORT">Redis Port</label>
                            <input type="number" name="REDIS_PORT" value="{{ $settings['REDIS_PORT'] }}" required placeholder="6379">
                        </div>
                        <div class="form-group">
                            <label for="CACHE_STORE">Global Cache Store</label>
                            <select name="CACHE_STORE">
                                <option value="redis" {{ $settings['CACHE_STORE'] === 'redis' ? 'selected' : '' }}>redis (Fastest - Needs Server)</option>
                                <option value="file" {{ $settings['CACHE_STORE'] === 'file' ? 'selected' : '' }}>file (Easiest - Local Storage)</option>
                                <option value="database" {{ $settings['CACHE_STORE'] === 'database' ? 'selected' : '' }}>database (Stable - Uses MySQL)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="SESSION_DRIVER">Admin Session Driver</label>
                            <select name="SESSION_DRIVER">
                                <option value="redis" {{ $settings['SESSION_DRIVER'] === 'redis' ? 'selected' : '' }}>redis (Fastest)</option>
                                <option value="file" {{ $settings['SESSION_DRIVER'] === 'file' ? 'selected' : '' }}>file (Simple - Local)</option>
                                <option value="database" {{ $settings['SESSION_DRIVER'] === 'database' ? 'selected' : '' }}>database (Secure)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACCORDION 4: APP & SECURITY -->
            <div class="accordion-item">
                <div class="accordion-header" onclick="toggleAccordion(this)">
                    <h2>🔒 App Security & Monitoring</h2>
                    <span class="accordion-icon">▼</span>
                </div>
                <div class="accordion-content">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="APP_NAME">Project Name</label>
                            <input type="text" name="APP_NAME" value="{{ $settings['APP_NAME'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="APP_URL">Application Base URL</label>
                            <input type="text" name="APP_URL" value="{{ $settings['APP_URL'] }}" required>
                        </div>
                        <div class="form-group">
                            <label for="ADMIN_PREFIX">Admin URL Prefix (Sensitive URL)</label>
                            <input type="text" name="ADMIN_PREFIX" value="{{ $settings['ADMIN_PREFIX'] }}" placeholder="e.g. secret-admin" required>
                            <p class="help-text">Changing this updates your dashboard address (e.g. /my-secret-link).</p>
                        </div>
                        <div class="form-group">
                            <label for="ADMIN_SECRET">Admin Secret Key (Login Password)</label>
                            <div class="input-wrapper">
                                <input type="password" id="ADMIN_SECRET" name="ADMIN_SECRET" value="{{ $settings['ADMIN_SECRET'] }}" required>
                                <button type="button" class="show-pass" onclick="toggleVisibility('ADMIN_SECRET', this)">SHOW</button>
                            </div>
                        </div>
                        <div class="form-group">
                            <label for="ADMIN_ALLOWED_IPS">Restricted Admin IPs (Optional)</label>
                            <input type="text" name="ADMIN_ALLOWED_IPS" value="{{ $settings['ADMIN_ALLOWED_IPS'] }}" placeholder="127.0.0.1, 192.168.1.1">
                        </div>
                        <div class="form-group full">
                            <label for="LOG_SLACK_WEBHOOK_URL">Slack Alert Webhook URL</label>
                            <input type="text" name="LOG_SLACK_WEBHOOK_URL" value="{{ $settings['LOG_SLACK_WEBHOOK_URL'] }}" placeholder="https://hooks.slack.com/services/...">
                        </div>
                        <div class="form-group">
                            <label for="APP_ENV">Environment Mode</label>
                            <select name="APP_ENV">
                                <option value="local" {{ $settings['APP_ENV'] === 'local' ? 'selected' : '' }}>Local (Dev)</option>
                                <option value="production" {{ $settings['APP_ENV'] === 'production' ? 'selected' : '' }}>Production (Live)</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="APP_DEBUG">Debug Mode</label>
                            <select name="APP_DEBUG">
                                <option value="true" {{ $settings['APP_DEBUG'] ? 'selected' : '' }}>Enabled (Show Errors)</option>
                                <option value="false" {{ !$settings['APP_DEBUG'] ? 'selected' : '' }}>Disabled (Hidden Errors)</option>
                            </select>
                        </div>
                    </div>
                </div>
            </div>

            <!-- ACCORDION 5: SYSTEM HEALTH & CONNECTIVITY -->
            <div class="accordion-item">
                <div class="accordion-header" onclick="toggleAccordion(this)">
                    <h2>🔍 System Health & Connectivity</h2>
                    <span class="accordion-icon">▼</span>
                </div>
                <div class="accordion-content">
                    <div class="risk-banner" style="background-color: rgba(16, 185, 129, 0.05); border-color: var(--accent); color: var(--text)">
                        Use these tools to verify your credentials are working before starting the pricing engine.
                    </div>

                    <div style="display: flex; flex-direction: column; gap: 1rem;">
                        <!-- GoldAPI Test -->
                        <div style="padding: 1rem; border: 1px solid var(--border); border-radius: 0.5rem; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong style="display: block; font-size: 0.9rem;">GoldAPI.io Status</strong>
                                <div id="status-gold" style="font-size: 0.8rem; margin-top: 0.25rem; display: none;"></div>
                            </div>
                            <button type="button" class="btn-icon" style="padding: 0.5rem 1rem; font-size: 0.8rem;" onclick="runDiagnostic('gold', this)">Test Connection</button>
                        </div>

                        <!-- Shopify Test -->
                        <div style="padding: 1rem; border: 1px solid var(--border); border-radius: 0.5rem; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong style="display: block; font-size: 0.9rem;">Shopify Admin API Status</strong>
                                <div id="status-shopify" style="font-size: 0.8rem; margin-top: 0.25rem; display: none;"></div>
                            </div>
                            <button type="button" class="btn-icon" style="padding: 0.5rem 1rem; font-size: 0.8rem;" onclick="runDiagnostic('shopify', this)">Test Connection</button>
                        </div>

                        <!-- DB/Redis Test -->
                        <div style="padding: 1rem; border: 1px solid var(--border); border-radius: 0.5rem; display: flex; justify-content: space-between; align-items: center;">
                            <div>
                                <strong style="display: block; font-size: 0.9rem;">Infrastructure (DB & Redis)</strong>
                                <div id="status-system" style="font-size: 0.8rem; margin-top: 0.25rem; display: none;"></div>
                            </div>
                            <button type="button" class="btn-icon" style="padding: 0.5rem 1rem; font-size: 0.8rem;" onclick="runDiagnostic('system', this)">Test Internal Link</button>
                        </div>
                    </div>
                </div>
            </div>

            <div class="save-bar">
                <div style="font-size: 0.8rem; color: var(--help); max-width: 60%;">
                    Saving will immediately update <strong>.env</strong> and clear system cache.
                </div>
                <button type="submit" class="save-btn">Save All Changes</button>
            </div>
        </form>
    </div>
</body>
</html>

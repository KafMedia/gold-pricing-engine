<?php

namespace App\Services\Config;

use Exception;

class EnvManager
{
    private string $envPath;

    public function __construct()
    {
        $this->envPath = base_path('.env');
    }

    /**
     * Check if the .env file is writable.
     */
    public function isWritable(): bool
    {
        return is_writable($this->envPath);
    }

    /**
     * Get a value from the physical .env file.
     */
    public function get(string $key): ?string
    {
        if (!file_exists($this->envPath)) {
            return null;
        }

        $content = file_get_contents($this->envPath);
        if (preg_match("/^{$key}=(.*)$/m", $content, $matches)) {
            return trim($matches[1], '"\'');
        }

        return null;
    }

    /**
     * Update or add a key in the .env file while preserving comments and formatting.
     */
    public function set(string $key, $value): bool
    {
        if (!file_exists($this->envPath)) {
            return false;
        }

        $content = file_get_contents($this->envPath);
        $escapedValue = $this->escapeValue($value);

        if (preg_match("/^{$key}=(.*)$/m", $content)) {
            // Key exists, replace it
            $content = preg_replace("/^{$key}=.*$/m", "{$key}={$escapedValue}", $content);
        } else {
            // Key doesn't exist, append it at the end
            $content .= "\n{$key}={$escapedValue}\n";
        }

        return file_put_contents($this->envPath, $content) !== false;
    }

    /**
     * Update multiple keys at once.
     */
    public function update(array $data): bool
    {
        foreach ($data as $key => $value) {
            $this->set($key, $value);
        }
        return true;
    }

    /**
     * Safely escapes values with spaces or special characters.
     */
    private function escapeValue($value): string
    {
        $value = (string) $value;
        
        // Booleans can stay unquoted for clarity
        if ($value === 'true' || $value === 'false') {
            return $value;
        }

        // Wrap everything else in quotes and escape internal quotes
        return '"' . addslashes($value) . '"';
    }
}

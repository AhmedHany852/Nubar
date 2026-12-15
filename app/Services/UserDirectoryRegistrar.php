<?php

namespace App\Services;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * Ensures imported or quick-added people names are cleanly registered in the users directory.
 */
class UserDirectoryRegistrar
{
    private const PLACEHOLDERS = [
        'غير محدد',
        'غير معروف',
        'غير_محدد',
        'عام',
        'لا يوجد',
        'n/a',
        'na',
        'none',
        'null',
        '-',
        '—',
        '--',
    ];

    public function ensureByName(string $name, ?array &$cache = null, ?int &$createdCount = null): ?User
    {
        $clean = trim((string) preg_replace('/\s+/u', ' ', trim($name)));
        if ($clean === '') {
            return null;
        }

        $key = mb_strtolower($clean, 'UTF-8');
        if (in_array($key, self::PLACEHOLDERS, true)) {
            return null;
        }

        if ($cache !== null && array_key_exists($key, $cache)) {
            return $cache[$key];
        }

        $existing = User::whereRaw('LOWER(TRIM(name)) = ?', [$key])->first();
        if ($existing) {
            if ($cache !== null) {
                $cache[$key] = $existing;
            }
            return $existing;
        }

        $user = new User();
        $user->name = mb_substr($clean, 0, 255);
        $user->email = $this->generateUniqueEmail($clean);
        $user->password = Str::random(32);
        $user->role = User::ROLE_USER;
        $user->is_active = true;
        $user->email_verified_at = now();
        if (User::hasPermissionsColumn()) {
            $user->permissions = [];
        }
        $user->save();

        User::clearDirectoryCache();
        ActivityLog::record('user_created', $user, ['source' => 'auto_directory']);

        if ($cache !== null) {
            $cache[$key] = $user;
        }
        if ($createdCount !== null) {
            $createdCount++;
        }

        return $user;
    }

    private function generateUniqueEmail(string $name): string
    {
        $slug = Str::slug($name, '.');
        $slug = trim((string) preg_replace('/[^a-z0-9.]+/', '', strtolower($slug)), '.');
        if ($slug === '') {
            $slug = 'user';
        }
        $base = substr($slug, 0, 40);
        $domain = 'nubar.local';

        $candidate = "{$base}@{$domain}";
        if (!User::where('email', $candidate)->exists()) {
            return $candidate;
        }

        for ($i = 0; $i < 8; $i++) {
            $candidate = "{$base}." . strtolower(Str::random(5)) . "@{$domain}";
            if (!User::where('email', $candidate)->exists()) {
                return $candidate;
            }
        }

        return 'user.' . strtolower(Str::uuid()->toString()) . "@{$domain}";
    }
}

<?php

namespace App\Services;

use App\Models\ActivityLog;
use Illuminate\Database\Eloquent\Model;

class ActivityLogger
{
    /**
     * Catat aktivitas lokal. Kegagalan pencatatan tidak boleh mengganggu alur utama.
     *
     * @param  string  $action
     * @param  string  $description
     * @param  array{user?: \App\Models\User|null, subject?: Model|null, meta?: array, category?: string}  $options
     */
    public static function log(string $action, string $description, array $options = []): ?ActivityLog
    {
        try {
            $user = array_key_exists('user', $options) ? $options['user'] : auth()->user();
            $subject = $options['subject'] ?? null;
            $request = app()->runningInConsole() ? null : request();
            $meta = $options['meta'] ?? [];

            $category = $options['category'] ?? explode('.', $action)[0];

            return ActivityLog::create([
                'user_id' => $user?->getKey(),
                'action' => $action,
                'category' => $category,
                'description' => $description,
                'subject_type' => $subject ? get_class($subject) : null,
                'subject_id' => $subject?->getKey(),
                'meta' => $meta !== [] ? $meta : null,
                'ip_address' => $request?->ip(),
                'user_agent' => $request && $request->userAgent()
                    ? mb_substr((string) $request->userAgent(), 0, 255)
                    : null,
            ]);
        } catch (\Throwable $e) {
            report($e);

            return null;
        }
    }
}

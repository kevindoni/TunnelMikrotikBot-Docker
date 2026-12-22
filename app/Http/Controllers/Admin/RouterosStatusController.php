<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Services\ActivityLogger;
use App\Services\RouterosService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Str;
use RouterOS\Exceptions\BadCredentialsException;
use RouterOS\Exceptions\ConfigException;
use RouterOS\Exceptions\ConnectException;
use Throwable;

class RouterosStatusController extends Controller
{
    protected const CACHE_TTL_MINUTES = 10;
    protected const RATE_LIMIT_ATTEMPTS = 5;
    protected const RATE_LIMIT_DECAY_SECONDS = 60;
    protected const CHECK_COOLDOWN_SECONDS = 3;

    public function index(Request $request)
    {
        $user = $request->user();
        $status = Cache::get($this->cacheKey($user));
        $cooldownUntil = (int) Cache::get($this->cooldownKey($user), 0);

        return view('admin.routeros.index', [
            'status' => is_array($status) ? $status : null,
            'cooldownSeconds' => max(0, $cooldownUntil - time()),
            'target' => [
                'host' => (string) config('routeros-api.host'),
                'port' => (int) config('routeros-api.port'),
                'user' => (string) config('routeros-api.user'),
            ],
        ]);
    }

    public function check(Request $request, RouterosService $routeros)
    {
        $user = $request->user();
        $rateKey = 'routeros-status:' . $user->getKey();

        if (RateLimiter::tooManyAttempts($rateKey, self::RATE_LIMIT_ATTEMPTS)) {
            $seconds = RateLimiter::availableIn($rateKey);

            ActivityLogger::log('routeros.check_rate_limited', 'Pemeriksaan status RouterOS ditolak karena terlalu sering mencoba.', [
                'category' => 'routeros',
                'meta' => ['tunggu_detik' => $seconds],
            ]);

            return redirect()->route('admin.routeros')
                ->with('status-error', 'Terlalu banyak percobaan pemeriksaan. Coba lagi dalam ' . $seconds . ' detik.');
        }

        $cooldownKey = $this->cooldownKey($user);

        if (Cache::has($cooldownKey)) {
            return redirect()->route('admin.routeros')
                ->with('status-error', 'Tunggu beberapa detik sebelum memeriksa ulang.');
        }

        RateLimiter::hit($rateKey, self::RATE_LIMIT_DECAY_SECONDS);
        Cache::put($cooldownKey, time() + self::CHECK_COOLDOWN_SECONDS, now()->addSeconds(self::CHECK_COOLDOWN_SECONDS));

        $startedAt = microtime(true);
        $payload = [
            'ok' => false,
            'checked_at' => now()->toDateTimeString(),
            'checked_at_iso' => now()->toIso8601String(),
            'duration_ms' => 0,
            'identity' => null,
            'resource' => null,
            'error' => null,
        ];

        try {
            $raw = $routeros->readSystemStatus();

            $payload['ok'] = true;
            $payload['identity'] = $raw['identity'];
            $payload['resource'] = $this->normalizeResource($raw['resource']);
        } catch (Throwable $e) {
            report($e);
            $payload['error'] = $this->friendlyError($e);
        }

        $payload['duration_ms'] = (int) round((microtime(true) - $startedAt) * 1000);

        Cache::put($this->cacheKey($user), $payload, now()->addMinutes(self::CACHE_TTL_MINUTES));

        ActivityLogger::log(
            $payload['ok'] ? 'routeros.checked' : 'routeros.check_failed',
            $payload['ok']
                ? 'Memeriksa status RouterOS (read-only): terhubung.'
                : 'Pemeriksaan status RouterOS (read-only) gagal: ' . $payload['error'],
            [
                'category' => 'routeros',
                'meta' => [
                    'durasi_ms' => $payload['duration_ms'],
                    'identitas' => $payload['identity'] ?? '-',
                    'versi' => $payload['resource']['version'] ?? '-',
                ],
            ]
        );

        return redirect()->route('admin.routeros');
    }

    protected function cacheKey($user): string
    {
        return 'routeros:status:' . $user->getKey();
    }

    protected function cooldownKey($user): string
    {
        return 'routeros:status-cooldown:' . $user->getKey();
    }

    /**
     * @param  array<string, string>  $resource
     * @return array<string, mixed>
     */
    protected function normalizeResource(array $resource): array
    {
        $bytes = function (string $key) use ($resource): ?int {
            return isset($resource[$key]) && is_numeric($resource[$key]) ? (int) $resource[$key] : null;
        };

        $totalMemory = $bytes('total-memory');
        $freeMemory = $bytes('free-memory');
        $totalHdd = $bytes('total-hdd-space');
        $freeHdd = $bytes('free-hdd-space');

        return [
            'version' => $this->value($resource, 'version'),
            'board' => $this->value($resource, 'board-name'),
            'architecture' => $this->value($resource, 'architecture-name'),
            'platform' => $this->value($resource, 'platform'),
            'cpu' => $this->value($resource, 'cpu'),
            'cpu_count' => $this->value($resource, 'cpu-count'),
            'cpu_frequency' => isset($resource['cpu-frequency']) && $resource['cpu-frequency'] !== ''
                ? $resource['cpu-frequency'] . ' MHz'
                : null,
            'cpu_load' => isset($resource['cpu-load']) && is_numeric($resource['cpu-load'])
                ? max(0, min(100, (int) $resource['cpu-load']))
                : null,
            'uptime' => $this->value($resource, 'uptime'),
            'build_time' => $this->value($resource, 'build-time'),
            'memory_total' => $totalMemory !== null ? $this->formatBytes($totalMemory) : null,
            'memory_free' => $freeMemory !== null ? $this->formatBytes($freeMemory) : null,
            'memory_used_percent' => $this->usedPercent($totalMemory, $freeMemory),
            'hdd_total' => $totalHdd !== null ? $this->formatBytes($totalHdd) : null,
            'hdd_free' => $freeHdd !== null ? $this->formatBytes($freeHdd) : null,
            'hdd_used_percent' => $this->usedPercent($totalHdd, $freeHdd),
        ];
    }

    /**
     * @param  array<string, string>  $resource
     */
    protected function value(array $resource, string $key): ?string
    {
        $value = $resource[$key] ?? null;

        return $value === null || $value === '' ? null : (string) $value;
    }

    protected function usedPercent(?int $total, ?int $free): ?int
    {
        if ($total === null || $free === null || $total <= 0) {
            return null;
        }

        return max(0, min(100, (int) round((($total - $free) / $total) * 100)));
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1073741824) {
            return number_format($bytes / 1073741824, 2, ',', '.') . ' GB';
        }

        if ($bytes >= 1048576) {
            return number_format($bytes / 1048576, 1, ',', '.') . ' MB';
        }

        if ($bytes >= 1024) {
            return number_format($bytes / 1024, 1, ',', '.') . ' KB';
        }

        return $bytes . ' B';
    }

    protected function friendlyError(Throwable $e): string
    {
        if ($e instanceof BadCredentialsException) {
            return 'Kredensial API RouterOS ditolak. Periksa MIKROTIK_USER dan MIKROTIK_PASS.';
        }

        if ($e instanceof ConnectException) {
            return 'Tidak dapat terhubung ke RouterOS. Pastikan host, port API, dan layanan API RouterOS aktif.';
        }

        if ($e instanceof ConfigException) {
            return 'Konfigurasi koneksi RouterOS belum lengkap. Periksa variabel MIKROTIK_* di .env.';
        }

        $message = trim($e->getMessage());

        return $message !== ''
            ? Str::limit($message, 180)
            : 'Terjadi kesalahan saat menghubungi RouterOS.';
    }
}

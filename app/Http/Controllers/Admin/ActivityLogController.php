<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\User;
use App\Services\ActivityLogger;
use App\Support\Csv;
use Illuminate\Http\Request;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $category = $request->query('category');
        $userId = $request->query('user');

        if (! array_key_exists((string) $category, ActivityLog::CATEGORY_LABELS)) {
            $category = null;
        }

        $logs = ActivityLog::query()
            ->with('user')
            ->search($search)
            ->category($category)
            ->when($userId, fn ($q) => $q->where('user_id', (int) $userId))
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $summary = [
            'total' => ActivityLog::count(),
            'today' => ActivityLog::whereDate('created_at', now()->toDateString())->count(),
            'auth' => ActivityLog::where('category', 'auth')->count(),
            'export' => ActivityLog::where('category', 'export')->count(),
        ];

        $categoryCounts = ActivityLog::query()
            ->selectRaw('category, count(*) as total')
            ->groupBy('category')
            ->pluck('total', 'category');

        $users = User::query()
            ->where(function ($query) {
                $query->whereIn('id', ActivityLog::query()->select('user_id')->whereNotNull('user_id'))
                    ->orWhereHas('roles');
            })
            ->orderBy('name')
            ->get(['id', 'name', 'username', 'email']);

        return view('admin.activity.index', [
            'logs' => $logs,
            'summary' => $summary,
            'categoryCounts' => $categoryCounts,
            'users' => $users,
            'search' => $search,
            'category' => $category,
            'userId' => $userId,
        ]);
    }

    public function export(Request $request)
    {
        $search = $request->string('q')->trim()->toString();
        $category = $request->query('category');
        $userId = $request->query('user');

        if (! array_key_exists((string) $category, ActivityLog::CATEGORY_LABELS)) {
            $category = null;
        }

        $rows = ActivityLog::query()
            ->with('user')
            ->search($search)
            ->category($category)
            ->when($userId, fn ($q) => $q->where('user_id', (int) $userId))
            ->latest('id')
            ->limit(5000)
            ->get();

        $filename = 'log-aktivitas-' . now()->format('Ymd-His') . '.csv';

        ActivityLogger::log(
            'export.activity_logs',
            'Mengekspor ' . $rows->count() . ' log aktivitas ke CSV.',
            [
                'category' => 'export',
                'meta' => array_filter(['kategori' => $category, 'user' => $userId, 'q' => $search], fn ($v) => $v !== null && $v !== '') ?: ['filter' => 'semua'],
            ]
        );

        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fwrite($out, "\xEF\xBB\xBF");
            Csv::put($out, [
                'No', 'Waktu', 'Pengguna', 'Email', 'Kategori', 'Aksi', 'Deskripsi', 'Subjek', 'IP', 'Detail',
            ]);

            foreach ($rows as $index => $log) {
                Csv::put($out, [
                    $index + 1,
                    $log->created_at?->format('Y-m-d H:i:s') ?? '-',
                    $log->user->name ?? '-',
                    $log->user->email ?? '-',
                    $log->categoryLabel(),
                    $log->action,
                    $log->description,
                    $log->subjectLabel() ?? '-',
                    $log->ip_address ?? '-',
                    json_encode($log->meta ?? [], JSON_UNESCAPED_UNICODE),
                ]);
            }

            fclose($out);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }
}

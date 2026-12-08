<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PropertyIssue;
use App\Support\PropertyIssueScanner;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class PropertyIssueController extends Controller
{
    public function index(Request $request): Response
    {
        $showHidden = $request->boolean('show_hidden');
        $severity = (string) $request->query('severity', '');
        $search = trim((string) $request->query('search', ''));

        $query = PropertyIssue::query()
            ->with(['property:id,title,slug,city,address,is_active'])
            ->orderByRaw("CASE WHEN severity = 'critical' THEN 0 ELSE 1 END")
            ->orderByDesc('last_seen_at')
            ->orderByDesc('id');

        if (! $showHidden) {
            $query->where('is_hide', false);
        }
        if (in_array($severity, [PropertyIssue::SEVERITY_CRITICAL, PropertyIssue::SEVERITY_WARNING], true)) {
            $query->where('severity', $severity);
        }
        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('title', 'like', "%{$search}%")
                    ->orWhere('message', 'like', "%{$search}%")
                    ->orWhereHas('property', function ($p) use ($search) {
                        $p->where('title', 'like', "%{$search}%")
                            ->orWhere('city', 'like', "%{$search}%")
                            ->orWhere('address', 'like', "%{$search}%");
                    });
            });
        }

        $issues = $query->paginate(50)->withQueryString()->through(function (PropertyIssue $issue) {
            return [
                'id' => $issue->id,
                'property_id' => $issue->property_id,
                'code' => $issue->code,
                'severity' => $issue->severity,
                'title' => $issue->title,
                'message' => $issue->message,
                'is_hide' => (bool) $issue->is_hide,
                'last_seen_at' => optional($issue->last_seen_at)->toDateTimeString(),
                'property' => $issue->property ? [
                    'id' => $issue->property->id,
                    'title' => $issue->property->title,
                    'slug' => $issue->property->slug,
                    'city' => $issue->property->city,
                    'address' => $issue->property->address,
                    'is_active' => (bool) $issue->property->is_active,
                ] : null,
            ];
        });

        $counts = [
            'critical' => PropertyIssue::query()->where('severity', PropertyIssue::SEVERITY_CRITICAL)->where('is_hide', false)->count(),
            'warning' => PropertyIssue::query()->where('severity', PropertyIssue::SEVERITY_WARNING)->where('is_hide', false)->count(),
            'hidden' => PropertyIssue::query()->where('is_hide', true)->count(),
            'total' => PropertyIssue::query()->count(),
        ];

        return Inertia::render('Admin/Problems/Index', [
            'issues' => $issues,
            'counts' => $counts,
            'filters' => [
                'show_hidden' => $showHidden,
                'severity' => in_array($severity, [PropertyIssue::SEVERITY_CRITICAL, PropertyIssue::SEVERITY_WARNING], true) ? $severity : '',
                'search' => $search,
            ],
        ]);
    }

    public function scan(Request $request, PropertyIssueScanner $scanner): RedirectResponse
    {
        $force = $request->boolean('force');
        if ($force) {
            PropertyIssue::query()->where('is_hide', true)->update(['is_hide' => false]);
        }

        $stats = $scanner->scanAll();
        $message = "Сканирование завершено: объектов {$stats['properties']}, найдено {$stats['found']}, новых {$stats['created']}, обновлено {$stats['updated']}, устранено {$stats['resolved']}.";

        return back()->with('success', $message);
    }

    public function hide(PropertyIssue $issue): RedirectResponse
    {
        $issue->update(['is_hide' => true]);
        return back()->with('success', 'Предупреждение скрыто.');
    }

    public function unhide(PropertyIssue $issue): RedirectResponse
    {
        $issue->update(['is_hide' => false]);
        return back()->with('success', 'Предупреждение возвращено.');
    }

    public function hideAll(Request $request): RedirectResponse
    {
        $severity = (string) $request->input('severity', PropertyIssue::SEVERITY_WARNING);
        $query = PropertyIssue::query()->where('is_hide', false);
        if (in_array($severity, [PropertyIssue::SEVERITY_CRITICAL, PropertyIssue::SEVERITY_WARNING], true)) {
            $query->where('severity', $severity);
        } else {
            $query->where('severity', PropertyIssue::SEVERITY_WARNING);
        }
        $count = $query->update(['is_hide' => true]);

        return back()->with('success', "Скрыто предупреждений: {$count}.");
    }
}

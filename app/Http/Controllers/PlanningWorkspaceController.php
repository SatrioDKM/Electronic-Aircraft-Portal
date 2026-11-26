<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesEvidenceFile;
use App\Models\Aircraft;
use App\Models\AuditLog;
use App\Models\JobCard;
use App\Models\PlanningAdSb;
use App\Models\PlanningAssetScope;
use App\Models\PlanningComponentList;
use App\Models\PlanningComponentStatus;
use App\Models\PlanningCpcpItem;
use App\Models\PlanningLlpComponent;
use App\Models\PlanningPartTimeComponent;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class PlanningWorkspaceController extends Controller
{
    use HandlesEvidenceFile;

    private const TAB_MAP = [
        'ad_sb' => ['model' => PlanningAdSb::class, 'title' => 'AD / SB Compliance', 'dir' => 'ad-sb'],
        'component_list' => ['model' => PlanningComponentList::class, 'title' => 'Component List', 'dir' => 'component-list'],
        'component_status' => ['model' => PlanningComponentStatus::class, 'title' => 'Component Status (OC/CM)', 'dir' => 'component-status'],
        'part_time' => ['model' => PlanningPartTimeComponent::class, 'title' => 'Part Time Component (HT / Overhaul)', 'dir' => 'part-time'],
        'cpcp' => ['model' => PlanningCpcpItem::class, 'title' => 'Last Due & Next Due (CPCP)', 'dir' => 'cpcp'],
        'llp' => ['model' => PlanningLlpComponent::class, 'title' => 'Life Limit Part (LLP)', 'dir' => 'llp'],
    ];

    public function index(Request $request, Aircraft $aircraft): View
    {
        $this->authorizePlanningView();

        $aircraft->load('aircraftType.manufacturer');
        $scopes = $this->ensureDefaultScopes($aircraft);

        $activeTab = array_key_exists($request->input('tab'), self::TAB_MAP)
            ? (string) $request->input('tab')
            : 'ad_sb';

        $scopeFilter = (string) $request->input('scope', 'all');
        $search = trim((string) $request->input('q', ''));

        $scopeIds = $this->resolveScopeFilterIds($scopes, $scopeFilter);

        $adSbs = $this->queryTab(PlanningAdSb::class, $aircraft->id, $scopeIds, ['assetScope', 'jobCard.workPackage'], function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('ad_no', 'like', "%{$search}%")
                        ->orWhere('sb_no', 'like', "%{$search}%")
                        ->orWhere('ata', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }
        })->orderByDesc('id')->get();

        $componentLists = $this->queryTab(PlanningComponentList::class, $aircraft->id, $scopeIds, ['assetScope'], function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('ata', 'like', "%{$search}%")
                        ->orWhere('part_no', 'like', "%{$search}%")
                        ->orWhere('serial_no', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }
        })->orderBy('ata')->orderBy('part_no')->get();

        $componentStatuses = $this->queryTab(PlanningComponentStatus::class, $aircraft->id, $scopeIds, ['assetScope'], function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('ata', 'like', "%{$search}%")
                        ->orWhere('part_no', 'like', "%{$search}%")
                        ->orWhere('serial_no', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }
        })->orderBy('ata')->orderBy('part_no')->get();

        $partTimeComponents = $this->queryTab(PlanningPartTimeComponent::class, $aircraft->id, $scopeIds, ['assetScope'], function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('ata', 'like', "%{$search}%")
                        ->orWhere('part_no', 'like', "%{$search}%")
                        ->orWhere('serial_no', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }
        })->orderBy('ata')->orderBy('part_no')->get();

        $cpcpItems = $this->queryTab(PlanningCpcpItem::class, $aircraft->id, $scopeIds, ['assetScope'], function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('mfg_reference', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }
        })->orderBy('id')->get();

        $llpComponents = $this->queryTab(PlanningLlpComponent::class, $aircraft->id, $scopeIds, ['assetScope'], function ($q) use ($search) {
            if ($search !== '') {
                $q->where(function ($sub) use ($search) {
                    $sub->where('ata', 'like', "%{$search}%")
                        ->orWhere('part_no', 'like', "%{$search}%")
                        ->orWhere('serial_no', 'like', "%{$search}%")
                        ->orWhere('description', 'like', "%{$search}%");
                });
            }
        })->orderBy('ata')->orderBy('part_no')->get();

        $jobCards = JobCard::with('workPackage')->orderBy('jc_number')->get();
        $canManage = $this->canManagePlanning();
        $allAircrafts = Aircraft::orderBy('registration_number')->get();

        return view('planning.workspace', compact(
            'aircraft',
            'allAircrafts',
            'scopes',
            'activeTab',
            'scopeFilter',
            'search',
            'adSbs',
            'componentLists',
            'componentStatuses',
            'partTimeComponents',
            'cpcpItems',
            'llpComponents',
            'jobCards',
            'canManage'
        ));
    }

    public function storeItem(Request $request, Aircraft $aircraft, string $tab): RedirectResponse
    {
        $this->authorizePlanningManage();
        $config = self::TAB_MAP[$tab] ?? abort(404);

        $validated = $this->validateTabRequest($request, $tab);
        $this->ensureScopeBelongsToAircraft($aircraft, $validated['planning_asset_scope_id'] ?? null);

        $evidencePath = null;
        $evidenceName = null;
        if ($request->hasFile('evidence_file')) {
            [$evidencePath, $evidenceName] = $this->storeEvidenceFile(
                $request->file('evidence_file'),
                "planning/{$aircraft->registration_number}/{$config['dir']}",
                $tab
            );
        }
        unset($validated['evidence_file']);

        $modelClass = $config['model'];
        $item = new $modelClass(array_merge($validated, [
            'aircraft_id' => $aircraft->id,
            'evidence_path' => $evidencePath,
            'evidence_name' => $evidenceName,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]));

        $this->applyPostSaveCalculations($item, $aircraft, $tab);
        $item->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'PLANNING_CREATE_' . strtoupper($tab),
            'target_table' => $item->getTable(),
            'target_id' => $item->id,
            'description' => "[{$aircraft->registration_number}] Created {$config['title']} record #{$item->id}.",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.aircrafts.planning', ['aircraft' => $aircraft->id, 'tab' => $tab, 'scope' => $request->input('redirect_scope', 'all')])
            ->with('success', "Data {$config['title']} berhasil ditambahkan.");
    }

    public function updateItem(Request $request, Aircraft $aircraft, string $tab, int $id): RedirectResponse
    {
        $this->authorizePlanningManage();
        $config = self::TAB_MAP[$tab] ?? abort(404);
        $modelClass = $config['model'];

        $item = $modelClass::where('aircraft_id', $aircraft->id)->findOrFail($id);
        $validated = $this->validateTabRequest($request, $tab);
        $this->ensureScopeBelongsToAircraft($aircraft, $validated['planning_asset_scope_id'] ?? null);

        if ($request->hasFile('evidence_file')) {
            $this->deleteEvidenceFile($item->evidence_path);
            [$evidencePath, $evidenceName] = $this->storeEvidenceFile(
                $request->file('evidence_file'),
                "planning/{$aircraft->registration_number}/{$config['dir']}",
                $tab
            );
            $item->evidence_path = $evidencePath;
            $item->evidence_name = $evidenceName;
        }
        unset($validated['evidence_file']);

        $item->fill(array_merge($validated, ['updated_by' => Auth::id()]));
        $this->applyPostSaveCalculations($item, $aircraft, $tab);
        $item->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'PLANNING_UPDATE_' . strtoupper($tab),
            'target_table' => $item->getTable(),
            'target_id' => $item->id,
            'description' => "[{$aircraft->registration_number}] Updated {$config['title']} record #{$item->id}.",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.aircrafts.planning', ['aircraft' => $aircraft->id, 'tab' => $tab, 'scope' => $request->input('redirect_scope', 'all')])
            ->with('success', "Data {$config['title']} berhasil diperbarui.");
    }

    public function destroyItem(Request $request, Aircraft $aircraft, string $tab, int $id): RedirectResponse
    {
        $this->authorizePlanningManage();
        $config = self::TAB_MAP[$tab] ?? abort(404);
        $modelClass = $config['model'];

        $item = $modelClass::where('aircraft_id', $aircraft->id)->findOrFail($id);
        $this->deleteEvidenceFile($item->evidence_path);
        $table = $item->getTable();
        $item->delete();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'PLANNING_DELETE_' . strtoupper($tab),
            'target_table' => $table,
            'target_id' => $id,
            'description' => "[{$aircraft->registration_number}] Deleted {$config['title']} record #{$id}.",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.aircrafts.planning', ['aircraft' => $aircraft->id, 'tab' => $tab, 'scope' => $request->input('redirect_scope', 'all')])
            ->with('success', "Data {$config['title']} berhasil dihapus.");
    }

    public function recordOverhaul(Request $request, Aircraft $aircraft, PlanningPartTimeComponent $partTime): RedirectResponse
    {
        $this->authorizePlanningManage();

        if ((int) $partTime->aircraft_id !== (int) $aircraft->id) {
            abort(404);
        }

        $validated = $request->validate([
            'overhaul_date' => 'required|date',
            'remarks' => 'nullable|string|max:500',
        ]);

        $history = $partTime->overhaul_history ?? [];
        $history[] = [
            'date' => $validated['overhaul_date'],
            'remarks' => $validated['remarks'] ?: 'Overhaul recorded; TSO & CSO reset to 0.',
            'asset_tsn' => (float) $aircraft->total_fh,
            'asset_csn' => (int) $aircraft->total_fc,
            'previous_tso' => (float) $partTime->tso_hours,
            'previous_cso' => (int) $partTime->cso_cycles,
            'recorded_by' => Auth::user()?->name ?? 'Planner',
        ];

        $partTime->tso_hours = 0;
        $partTime->cso_cycles = 0;
        $partTime->last_work_done_date = $validated['overhaul_date'];
        $partTime->last_overhaul_date = $validated['overhaul_date'];
        $partTime->overhaul_count = (int) $partTime->overhaul_count + 1;
        $partTime->overhaul_history = $history;
        $partTime->updated_by = Auth::id();
        $partTime->recalculateRemaining();
        $partTime->save();

        AuditLog::create([
            'user_id' => Auth::id(),
            'action' => 'OVERHAUL_PART_TIME',
            'target_table' => 'planning_part_time_components',
            'target_id' => $partTime->id,
            'description' => "[{$aircraft->registration_number}] Overhaul recorded for P/N {$partTime->part_no} (S/N {$partTime->serial_no}) on {$validated['overhaul_date']}. TSO/CSO reset to 0.",
            'created_at' => now(),
        ]);

        return redirect()
            ->route('engineering.aircrafts.planning', ['aircraft' => $aircraft->id, 'tab' => 'part_time', 'scope' => $request->input('redirect_scope', 'all')])
            ->with('success', "Overhaul untuk {$partTime->part_no} berhasil dicatat (TSO & CSO di-reset ke 0).");
    }

    public function streamEvidence(Aircraft $aircraft, string $tab, int $id)
    {
        $this->authorizePlanningView();
        $config = self::TAB_MAP[$tab] ?? abort(404);
        $item = $config['model']::where('aircraft_id', $aircraft->id)->findOrFail($id);

        return $this->streamEvidenceResponse($item->evidence_path, $item->evidence_name);
    }

    public function downloadEvidence(Aircraft $aircraft, string $tab, int $id)
    {
        $this->authorizePlanningView();
        $config = self::TAB_MAP[$tab] ?? abort(404);
        $item = $config['model']::where('aircraft_id', $aircraft->id)->findOrFail($id);

        return $this->downloadEvidenceResponse($item->evidence_path, $item->evidence_name);
    }

    public function exportPdf(Request $request, Aircraft $aircraft, string $tab)
    {
        $this->authorizePlanningView();
        $config = self::TAB_MAP[$tab] ?? abort(404);

        $aircraft->load('aircraftType.manufacturer');
        $scopes = $this->ensureDefaultScopes($aircraft);
        $scopeFilter = (string) $request->input('scope', 'all');
        $scopeIds = $this->resolveScopeFilterIds($scopes, $scopeFilter);

        $items = $this->queryTab($config['model'], $aircraft->id, $scopeIds, $tab === 'ad_sb' ? ['assetScope', 'jobCard'] : ['assetScope'])
            ->orderBy('id')
            ->get();

        $scopeLabel = match ($scopeFilter) {
            'all' => 'Semua Scope (1-2-1-3)',
            'aircraft' => 'Pesawat (1)',
            'engine' => 'Engine (2)',
            'apu' => 'APU (1)',
            'landing_gear' => 'Landing Gear (3)',
            default => $scopes->firstWhere('id', (int) $scopeFilter)?->name ?? 'Filtered Scope',
        };

        $data = [
            'aircraft' => $aircraft,
            'tab' => $tab,
            'tabTitle' => $config['title'],
            'scopeLabel' => $scopeLabel,
            'items' => $items,
            'printedAt' => now()->format('d M Y H:i:s') . ' UTC',
        ];

        $filename = "Planning_{$tab}_{$aircraft->registration_number}_" . date('Ymd_His') . '.pdf';

        if (class_exists(\Barryvdh\DomPDF\Facade\Pdf::class)) {
            $pdf = \Barryvdh\DomPDF\Facade\Pdf::loadView('planning.workspace-pdf', $data)
                ->setPaper('a4', 'landscape');

            return $pdf->download($filename);
        }

        return view('planning.workspace-pdf', array_merge($data, ['autoPrint' => true]));
    }

    private function ensureDefaultScopes(Aircraft $aircraft)
    {
        if ($aircraft->planningAssetScopes()->count() === 0) {
            $defaults = [
                ['scope_type' => 'aircraft', 'name' => "Airframe {$aircraft->registration_number}", 'serial_number' => "MSN-{$aircraft->msn}", 'sort_order' => 1],
                ['scope_type' => 'engine', 'name' => 'Engine #1 (LH)', 'serial_number' => "ENG1-{$aircraft->msn}", 'sort_order' => 2],
                ['scope_type' => 'engine', 'name' => 'Engine #2 (RH)', 'serial_number' => "ENG2-{$aircraft->msn}", 'sort_order' => 3],
                ['scope_type' => 'apu', 'name' => 'APU #1', 'serial_number' => "APU-{$aircraft->msn}", 'sort_order' => 4],
                ['scope_type' => 'landing_gear', 'name' => 'Nose Landing Gear (NLG)', 'serial_number' => "NLG-{$aircraft->msn}", 'sort_order' => 5],
                ['scope_type' => 'landing_gear', 'name' => 'Main Landing Gear LH (MLG LH)', 'serial_number' => "MLGL-{$aircraft->msn}", 'sort_order' => 6],
                ['scope_type' => 'landing_gear', 'name' => 'Main Landing Gear RH (MLG RH)', 'serial_number' => "MLGR-{$aircraft->msn}", 'sort_order' => 7],
            ];
            foreach ($defaults as $sc) {
                PlanningAssetScope::create(array_merge($sc, ['aircraft_id' => $aircraft->id]));
            }
        }

        return $aircraft->planningAssetScopes()->get();
    }

    private function resolveScopeFilterIds($scopes, string $scopeFilter): ?array
    {
        if ($scopeFilter === '' || $scopeFilter === 'all') {
            return null;
        }

        if (in_array($scopeFilter, ['aircraft', 'engine', 'apu', 'landing_gear'], true)) {
            return $scopes->where('scope_type', $scopeFilter)->pluck('id')->all();
        }

        if (is_numeric($scopeFilter)) {
            return [(int) $scopeFilter];
        }

        return null;
    }

    private function queryTab(string $modelClass, int $aircraftId, ?array $scopeIds, array $with = [], ?callable $extra = null)
    {
        $query = $modelClass::with($with)->where('aircraft_id', $aircraftId);
        if ($scopeIds !== null) {
            $query->whereIn('planning_asset_scope_id', $scopeIds);
        }
        if ($extra) {
            $extra($query);
        }

        return $query;
    }

    private function validateTabRequest(Request $request, string $tab): array
    {
        return match ($tab) {
            'ad_sb' => $request->validate([
                'planning_asset_scope_id' => 'required|exists:planning_asset_scopes,id',
                'record_type' => 'required|in:AD,SB',
                'ad_no' => 'nullable|string|max:100',
                'sb_no' => 'nullable|string|max:100',
                'related_ad_no' => 'nullable|string|max:100',
                'asb_sb_ref' => 'nullable|string|max:150',
                'ata' => 'nullable|string|max:50',
                'daao' => 'nullable|string|max:100',
                'effective_date' => 'nullable|date',
                'description' => 'required|string',
                'embodied_doc' => 'nullable|string|max:150',
                'last_compliance_hrs' => 'nullable|string|max:50',
                'last_compliance_cyc' => 'nullable|string|max:50',
                'last_compliance_date' => 'nullable|date',
                'repeat_interval' => 'nullable|string|max:150',
                'next_due' => 'nullable|string|max:150',
                'remaining' => 'nullable|string|max:150',
                'status' => 'required|string|max:30',
                'remarks' => 'nullable|string',
                'jobcard_id' => 'nullable|exists:job_cards,id',
                'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            ]),
            'component_list', 'component_status' => $request->validate([
                'planning_asset_scope_id' => 'required|exists:planning_asset_scopes,id',
                'ata' => 'required|string|max:50',
                'part_no' => 'required|string|max:100',
                'serial_no' => 'nullable|string|max:100',
                'description' => 'required|string',
                'position' => 'nullable|string|max:100',
                'date_installed' => 'nullable|date',
                'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            ]),
            'part_time' => $request->validate([
                'planning_asset_scope_id' => 'required|exists:planning_asset_scopes,id',
                'ata' => 'required|string|max:50',
                'part_no' => 'required|string|max:100',
                'serial_no' => 'nullable|string|max:100',
                'description' => 'required|string',
                'position' => 'nullable|string|max:100',
                'spec_limit_fh' => 'nullable|numeric|min:0',
                'spec_limit_fc' => 'nullable|integer|min:0',
                'spec_limit_days' => 'nullable|integer|min:0',
                'spec_limit_label' => 'nullable|string|max:120',
                'tracking_basis' => 'required|string|max:50',
                'installed_date' => 'nullable|date',
                'last_work_done_date' => 'nullable|date',
                'running_hours' => 'nullable|numeric|min:0',
                'running_cycles' => 'nullable|integer|min:0',
                'running_days' => 'nullable|integer|min:0',
                'tso_hours' => 'nullable|numeric|min:0',
                'cso_cycles' => 'nullable|integer|min:0',
                'expired_date' => 'nullable|date',
                'forecast_date' => 'nullable|date',
                'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            ]),
            'cpcp' => $request->validate([
                'planning_asset_scope_id' => 'required|exists:planning_asset_scopes,id',
                'mfg_reference' => 'required|string|max:120',
                'description' => 'required|string',
                'task_man_hours' => 'nullable|string|max:80',
                'interval_repeat' => 'nullable|string|max:120',
                'last_done_date' => 'nullable|date',
                'last_done_hours' => 'nullable|numeric|min:0',
                'last_done_cycles' => 'nullable|integer|min:0',
                'next_due_date' => 'nullable|date',
                'next_due_hours' => 'nullable|numeric|min:0',
                'next_due_cycles' => 'nullable|integer|min:0',
                'forecast_date' => 'nullable|date',
                'forecast_note' => 'nullable|string|max:150',
                'is_cpcp' => 'nullable|boolean',
                'status' => 'required|string|max:30',
                'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            ]),
            'llp' => $request->validate([
                'planning_asset_scope_id' => 'required|exists:planning_asset_scopes,id',
                'ata' => 'required|string|max:50',
                'part_no' => 'required|string|max:100',
                'serial_no' => 'nullable|string|max:100',
                'description' => 'required|string',
                'position' => 'nullable|string|max:100',
                'installed_date' => 'nullable|date',
                'life_limit_hours' => 'nullable|numeric|min:0',
                'life_limit_cycles' => 'nullable|integer|min:0',
                'life_limit_days' => 'nullable|integer|min:0',
                'life_limit_label' => 'nullable|string|max:120',
                'current_tsn' => 'nullable|numeric|min:0',
                'current_csn' => 'nullable|integer|min:0',
                'expired_date' => 'nullable|date',
                'evidence_file' => 'nullable|file|mimes:pdf,jpg,jpeg,png,webp|max:10240',
            ]),
            default => abort(404),
        };
    }

    private function applyPostSaveCalculations($item, Aircraft $aircraft, string $tab): void
    {
        if ($tab === 'part_time') {
            $item->asset_tsn = (float) $aircraft->total_fh;
            $item->asset_csn = (int) $aircraft->total_fc;
            $item->running_hours = $item->running_hours ?? 0;
            $item->running_cycles = $item->running_cycles ?? 0;
            $item->running_days = $item->running_days ?? 0;
            $item->tso_hours = $item->tso_hours ?? 0;
            $item->cso_cycles = $item->cso_cycles ?? 0;
            $item->recalculateRemaining();
        } elseif ($tab === 'cpcp') {
            $item->is_cpcp = (bool) ($item->is_cpcp ?? false);
            $item->recalculateRemaining((float) $aircraft->total_fh, (int) $aircraft->total_fc);
        } elseif ($tab === 'llp') {
            $item->current_tsn = $item->current_tsn ?? 0;
            $item->current_csn = $item->current_csn ?? 0;
            $item->recalculateRemaining();
        }
    }

    private function ensureScopeBelongsToAircraft(Aircraft $aircraft, ?int $scopeId): void
    {
        if (!$scopeId) {
            return;
        }
        $exists = PlanningAssetScope::where('id', $scopeId)->where('aircraft_id', $aircraft->id)->exists();
        if (!$exists) {
            abort(404, 'Scope aset tidak ditemukan pada unit pesawat ini.');
        }
    }

    private function canManagePlanning(): bool
    {
        $user = Auth::user();
        if (!$user) {
            return false;
        }

        return $user->hasRole('Super Admin')
            || $user->hasRole('Planning')
            || strcasecmp((string) $user->division, 'Planning') === 0
            || $user->can('manage_planning');
    }

    private function authorizePlanningView(): void
    {
        $user = Auth::user();
        $allowed = $user && (
            $user->hasRole('Super Admin') ||
            $user->hasRole('Planning') ||
            strcasecmp((string) $user->division, 'Planning') === 0 ||
            $user->can('view_planning')
        );

        if (!$allowed) {
            abort(403, 'Akses ditolak: Halaman Workspace Planning hanya dapat diakses oleh divisi Planning atau Super Admin.');
        }
    }

    private function authorizePlanningManage(): void
    {
        if (!$this->canManagePlanning()) {
            abort(403, 'Akses ditolak: Hanya divisi Planning atau Super Admin yang dapat mengubah data Workspace Planning.');
        }
    }
}

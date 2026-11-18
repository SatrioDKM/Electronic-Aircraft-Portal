<?php

namespace App\Http\Controllers;

use App\Models\Aircraft;
use App\Models\Part;
use App\Models\WorkPackage;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(): View
    {
        // 1. Aircraft Readiness Cards
        $aircrafts = Aircraft::with(['aircraftType.manufacturer'])
            ->orderBy('registration_number')
            ->get();

        // 2. Active Maintenance Progress
        $activeWorkPackage = WorkPackage::with(['aircraft', 'jobCards'])
            ->where('wp_number', 'WP-2026-001')
            ->first() ?? WorkPackage::with(['aircraft', 'jobCards'])->where('status', 'In Progress')->first();

        // 3. Component Alerts (FH / FC / Expiry)
        $installedParts = Part::with(['aircraft', 'ataChapter'])
            ->where('status', 'Installed')
            ->get();

        $now = Carbon::now();
        $alertParts = $installedParts->map(function ($part) use ($now) {
            $remainingFh = $part->limit_fh !== null ? round(max(0, $part->limit_fh - $part->tso_fh), 2) : null;
            $remainingFc = $part->limit_fc !== null ? max(0, $part->limit_fc - $part->cso_fc) : null;
            $remainingDays = $part->expiry_date !== null ? (int) $now->diffInDays(Carbon::parse($part->expiry_date), false) : null;

            $alertLevel = null;
            $reasons = [];

            // Critical checks
            if ($remainingFh !== null && $remainingFh <= 10) {
                $alertLevel = 'Critical';
                $reasons[] = "Sisa FH kritis ({$remainingFh} FH tersisa)";
            }
            if ($remainingFc !== null && $remainingFc <= 5) {
                $alertLevel = 'Critical';
                $reasons[] = "Sisa FC kritis ({$remainingFc} FC tersisa)";
            }
            if ($remainingDays !== null && $remainingDays <= 7) {
                $alertLevel = 'Critical';
                $reasons[] = $remainingDays < 0 ? "Expired (" . abs($remainingDays) . " hari lalu)" : "Expiry kritis (sisa {$remainingDays} hari)";
            }

            // Warning checks (if not critical)
            if (!$alertLevel) {
                if ($remainingFh !== null && $remainingFh <= 50) {
                    $alertLevel = 'Warning';
                    $reasons[] = "Mendekati limit FH (sisa {$remainingFh} FH)";
                }
                if ($remainingFc !== null && $remainingFc <= 20) {
                    $alertLevel = 'Warning';
                    $reasons[] = "Mendekati limit FC (sisa {$remainingFc} FC)";
                }
                if ($remainingDays !== null && $remainingDays <= 30) {
                    $alertLevel = 'Warning';
                    $reasons[] = "Mendekati expiry date (sisa {$remainingDays} hari)";
                }
            }

            $part->alert_level = $alertLevel;
            $part->remaining_fh = $remainingFh;
            $part->remaining_fc = $remainingFc;
            $part->remaining_days = $remainingDays;
            $part->alert_reason = implode(', ', $reasons);

            return $part;
        })->filter(function ($part) {
            return $part->alert_level !== null;
        })->sortBy(function ($part) {
            return $part->alert_level === 'Critical' ? 0 : 1;
        });

        return view('dashboard', compact('aircrafts', 'activeWorkPackage', 'alertParts'));
    }
}

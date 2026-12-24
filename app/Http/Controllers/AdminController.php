<?php

namespace App\Http\Controllers;

use App\Models\AdminActivity;
use App\Models\Category;
use App\Models\Claim;
use App\Models\Handover;
use App\Models\ItemMatch;
use App\Models\Report;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\View\View;

class AdminController extends Controller
{
    public function dashboard(): View
    {
        $chartStartDate = today()->subDays(6);
        $reportCountsByDate = Report::query()
            ->selectRaw('tanggal_kejadian, jenis, COUNT(*) as total')
            ->whereBetween('tanggal_kejadian', [$chartStartDate->toDateString(), today()->toDateString()])
            ->groupBy('tanggal_kejadian', 'jenis')
            ->get()
            ->keyBy(fn ($report) => $report->incident_date->toDateString().'_'.$report->jenis);

        $chart = collect(range(0, 6))->map(function (int $offset) use ($chartStartDate, $reportCountsByDate): array {
            $date = $chartStartDate->copy()->addDays($offset);

            return [
                'label' => $date->format('m-d'),
                'lost' => (int) ($reportCountsByDate->get($date->toDateString().'_hilang')->total ?? 0),
                'found' => (int) ($reportCountsByDate->get($date->toDateString().'_temuan')->total ?? 0),
            ];
        });

        return view('admin.dashboard', [
            'stats' => [
                'pendingLost' => Report::where('jenis', 'hilang')->where('status', 'Pending')->count(),
                'pendingFound' => Report::where('jenis', 'temuan')->where('status', 'Pending')->count(),
                'pending' => Report::where('status', 'Pending')->count(),
                'approved' => Report::where('status', 'Disetujui')->count(),
                'claims' => Claim::where('status', 'Pending')->count(),
                'handovers' => Handover::where('status', 'Menunggu Verifikasi')->count(),
            ],
            'activities' => AdminActivity::latest()->take(8)->get(),
            'chart' => $chart,
            'latestReports' => Report::with('category')->latest()->take(5)->get(),
            'latestClaims' => Claim::with('report')->latest()->take(5)->get(),
            'latestHandovers' => Handover::with(['report', 'claim'])->latest()->take(5)->get(),
        ]);
    }

    public function reports(Request $request): View
    {
        $reports = Report::with('category')
            ->when($request->filled('type'), fn ($query) => $query->where('jenis', $request->string('type') === 'lost' ? 'hilang' : 'temuan'))
            ->when($request->filled('status'), fn ($query) => $query->where('status', $request->string('status')))
            ->latest()
            ->paginate(12)
            ->withQueryString();

        return view('admin.reports', [
            'reports' => $reports,
            'categories' => Category::orderBy('nama')->get(),
        ]);
    }

    public function updateReport(Request $request, Report $report): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Pending,Approved,Rejected,In Process,Completed'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        $report->update([
            ...$validated,
            'approved_by' => $validated['status'] === 'Approved' ? $request->user()->id : $report->approved_by,
            'verified_at' => in_array($validated['status'], ['Approved', 'Rejected'], true) ? now() : $report->verified_at,
        ]);

        $this->logActivity($request, 'Updated', 'Report', $report->id, $report->report_number);

        return back()->with('success', 'Status laporan berhasil diperbarui.');
    }

    public function claims(): View
    {
        return view('admin.claims', [
            'claims' => Claim::with('report.category')->latest()->paginate(12),
        ]);
    }

    public function updateClaim(Request $request, Claim $claim): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Approved,Rejected'],
            'rejection_reason' => ['nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($claim, $validated, $request) {
            $claim = Claim::whereKey($claim->id)->lockForUpdate()->firstOrFail();
            abort_unless($claim->status === 'Pending', 403);

            $claim->update([
                ...$validated,
                'processed_by' => $request->user()->id,
            ]);

            if ($validated['status'] === 'Approved') {
                $claim->handover()->firstOrCreate(
                    [],
                    [
                        'handover_number' => 'SHT-'.now()->format('Ymd').'-'.str_pad((string) $claim->id, 4, '0', STR_PAD_LEFT),
                        'report_id' => $claim->report_id,
                        'status' => 'Awaiting Verification',
                    ],
                );
                $claim->report->update(['status' => 'In Process']);
            }

            if ($validated['status'] === 'Rejected') {
                $claim->report->update(['status' => 'Approved']);
            }
        });

        $this->logActivity($request, 'Updated', 'Claim', $claim->id, $claim->claim_number);

        return redirect()->route('admin.claims')->with('success', 'Status klaim berhasil diperbarui.');
    }

    public function matches(): View
    {
        return view('admin.matches', [
            'matches' => ItemMatch::with(['lostReport.category', 'foundReport.category'])->latest()->paginate(12),
        ]);
    }

    public function generateMatches(Request $request): RedirectResponse
    {
        $lostReports = Report::where('jenis', 'hilang')->where('status', 'Disetujui')->get();
        $foundReports = Report::where('jenis', 'temuan')->where('status', 'Disetujui')->get();

        foreach ($lostReports as $lost) {
            foreach ($foundReports as $found) {
                if ($lost->category_id !== $found->category_id) {
                    continue;
                }

                $score = 20 + (Str::contains(strtolower($lost->item_name), strtolower($found->item_name)) ? 20 : 0)
                    + (strtolower($lost->color) === strtolower($found->color) ? 15 : 0)
                    + (strtolower($lost->location) === strtolower($found->location) ? 15 : 0)
                    + ($lost->incident_date->equalTo($found->incident_date) ? 10 : 0);

                if ($score < 35) {
                    continue;
                }

                ItemMatch::updateOrCreate(
                    ['laporan_hilang_id' => $lost->id, 'laporan_temuan_id' => $found->id],
                    [
                        'lost_report_id' => $lost->id,
                        'found_report_id' => $found->id,
                        'match_number' => 'MTCH-'.now()->format('Ymd').'-'.str_pad((string) $lost->id, 4, '0', STR_PAD_LEFT).'-'.str_pad((string) $found->id, 4, '0', STR_PAD_LEFT),
                        'score' => $score,
                        'score_category' => $score >= 70 ? 'High' : ($score >= 50 ? 'Medium' : 'Low'),
                        'score_details' => ['category' => 20, 'name' => 20, 'color' => 15, 'location' => 15, 'date' => 10],
                        'status' => 'Recommendation',
                        'processed_by' => $request->user()->id,
                    ],
                );
            }
        }

        return back()->with('success', 'Pencocokan barang selesai dijalankan.');
    }

    public function handovers(): View
    {
        return view('admin.handovers', [
            'handovers' => Handover::with(['claim.report.category'])->latest()->paginate(12),
        ]);
    }

    public function verifyHandover(Request $request, Handover $handover): RedirectResponse
    {
        $validated = $request->validate([
            'status' => ['required', 'in:Verified,Rejected'],
            'handover_date' => ['required_if:status,Verified', 'nullable', 'date'],
            'giver_name' => ['required_if:status,Verified', 'nullable', 'string', 'max:150'],
            'recipient_name' => ['required_if:status,Verified', 'nullable', 'string', 'max:150'],
            'documentation_photo' => ['required_if:status,Verified', 'nullable', 'image', 'max:5120'],
            'rejection_reason' => ['required_if:status,Rejected', 'nullable', 'string', 'max:1000'],
        ]);

        DB::transaction(function () use ($handover, $validated, $request) {
            $handover = Handover::whereKey($handover->id)->lockForUpdate()->firstOrFail();
            abort_unless(in_array($handover->status, ['Awaiting Verification', 'Rejected'], true), 403);

            $handover->update([
                ...$validated,
                'documentation_photo_path' => $request->hasFile('documentation_photo')
                    ? $request->file('documentation_photo')->store('handovers', 'public')
                    : $handover->documentation_photo_path,
                'rejection_reason' => $validated['status'] === 'Rejected' ? $validated['rejection_reason'] : null,
                'verified_by' => $request->user()->id,
                'verified_at' => now(),
                'archive_expires_at' => $validated['status'] === 'Verified' ? now()->addMonths(2) : null,
            ]);

            if ($validated['status'] === 'Verified') {
                $handover->claim->update(['status' => 'Completed']);
                $handover->report->update(['status' => 'Completed', 'is_archived' => true]);
            }
        });

        return back()->with('success', 'Serah terima berhasil diproses.');
    }

    public function settings(): View
    {
        return view('admin.settings', [
            'categories' => Category::orderBy('nama')->get(),
            'admins' => User::orderBy('nama')->get(),
        ]);
    }

    public function storeCategory(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100', 'unique:kategori_barang,nama'],
            'description' => ['nullable', 'string', 'max:500'],
        ]);

        Category::create([...$validated, 'slug' => Str::slug($validated['name'])]);

        return back()->with('success', 'Kategori berhasil ditambahkan.');
    }

    public function storeAdmin(Request $request): RedirectResponse
    {
        abort_unless($request->user()->role === 'super_admin', 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:150', 'unique:admins,email'],
            'password' => ['required', 'string', 'min:8'],
            'role' => ['required', 'in:admin,super_admin'],
        ]);

        User::create([
            'nama' => $validated['name'],
            'email' => $validated['email'],
            'password_hash' => $validated['password'],
            'role' => $validated['role'],
            'is_active' => true,
        ]);

        return back()->with('success', 'Administrator berhasil ditambahkan.');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', 'min:8', 'confirmed'],
        ]);

        $request->user()->update(['password_hash' => $validated['password']]);

        return back()->with('success', 'Password berhasil diperbarui.');
    }

    private function logActivity(Request $request, string $action, string $entity, int $entityId, string $detail): void
    {
        AdminActivity::create([
            'admin_id' => $request->user()->id,
            'admin_name' => $request->user()->name,
            'action' => $action,
            'entity' => $entity,
            'entity_id' => $entityId,
            'detail' => $detail,
        ]);
    }
}

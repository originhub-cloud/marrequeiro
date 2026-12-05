<?php

namespace App\Http\Controllers\Admin;

use App\Enums\ForwardingStatus;
use App\Enums\Priority;
use App\Http\Controllers\Controller;
use App\Models\Complaint;
use App\Models\ForwardingBatch;
use App\Models\Report;
use App\Services\StatsService;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;

class DashboardController extends Controller
{
    public function __invoke(Request $request, StatsService $stats)
    {
        $data = $request->validate([
            'de' => ['nullable', 'date'],
            'ate' => ['nullable', 'date', 'after_or_equal:de'],
            'periodo' => ['nullable', 'in:7,30,90,365'],
        ]);

        $from = isset($data['de']) ? Carbon::parse($data['de']) : (isset($data['periodo']) ? now()->subDays((int) $data['periodo']) : null);
        $to = isset($data['ate']) ? Carbon::parse($data['ate']) : null;

        $user = $request->user();

        return view('admin.dashboard', [
            'stats' => $stats->dashboard($from, $to),
            'muralPending' => $user->can('complaints.publish') ? Complaint::awaitingMuralApproval()->count() : 0,
            'from' => $from,
            'to' => $to,
            'urgent' => $user->can('complaints.view')
                ? Complaint::visibleTo($user)->open()->whereIn('priority', [Priority::Urgent->value, Priority::High->value])->with('category')->latest()->take(6)->get()
                : collect(),
            'latest' => $user->can('complaints.view')
                ? Complaint::visibleTo($user)->with('category')->latest()->take(6)->get()
                : collect(),
            'overdue' => ForwardingBatch::with('recipient')
                ->whereIn('status', [ForwardingStatus::Sent->value, ForwardingStatus::ReceiptConfirmed->value, ForwardingStatus::NoResponse->value])
                ->whereNotNull('response_due_on')->where('response_due_on', '<', now()->toDateString())
                ->orderBy('response_due_on')->take(5)->get(),
            'draftReports' => Report::where('status', 'draft')->latest()->take(3)->get(),
        ]);
    }
}

<?php

namespace App\Http\Controllers;

use App\Models\Complaint;
use Illuminate\Http\Request;

class MyComplaintController extends Controller
{
    public function index(Request $request)
    {
        $user = $request->user();

        return view('my-complaints.index', [
            'complaints' => $user->complaints()->with('category')->latest()->paginate(10),
            'supports' => \App\Models\CommunityPost::published()
                ->whereHas('supports', fn ($q) => $q->where('user_id', $user->id))
                ->with('category')->latest('published_at')->take(6)->get(),
        ]);
    }

    public function show(Request $request, Complaint $complaint)
    {
        $this->authorize('viewOwn', $complaint);

        $complaint->load(['category', 'subcategory', 'publicHistories', 'attachments', 'responses' => fn ($q) => $q->where('is_public', true)->with('recipient')]);

        return view('tracking.show', [
            'complaint' => $complaint,
            'publicForwardings' => TrackingController::publicForwardings($complaint),
            'owner' => true,
            'full' => true,
        ]);
    }
}

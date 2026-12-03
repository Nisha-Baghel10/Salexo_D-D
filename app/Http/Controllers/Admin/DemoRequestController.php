<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DemoRequest;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\Rule;

/** Super Admin: requests submitted through the website "Request a Demo" popup. */
class DemoRequestController extends Controller
{
    public function index(Request $request)
    {
        $request->validate([
            'status' => ['nullable', Rule::in(array_keys(DemoRequest::STATUSES))],
            'verified' => 'nullable|in:all,1,0',
            'from' => 'nullable|date',
            'to' => 'nullable|date',
            'search' => 'nullable|string|max:100',
        ]);

        // By default only verified requests are listed: unverified ones never completed the OTP step.
        $verified = $request->input('verified', '1');

        $requests = DemoRequest::query()
            ->when($verified !== 'all', fn ($q) => $q->where('is_email_verified', (int) $verified))
            ->when($request->status, fn ($q, $s) => $q->where('status', $s))
            ->when($request->from, fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($request->to, fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->when(trim((string) $request->search), fn ($q, $s) => $q->where(function ($q) use ($s) {
                $q->where('name', 'like', "%{$s}%")->orWhere('email', 'like', "%{$s}%")
                    ->orWhere('mobile', 'like', "%{$s}%")->orWhere('clinic_name', 'like', "%{$s}%");
            }))
            ->orderByDesc('demo_request_id')
            ->paginate(25)->withQueryString();

        $counts = DemoRequest::where('is_email_verified', 1)->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');
        $unverified = DemoRequest::where('is_email_verified', 0)->count();

        return view('admin.demo_requests.index', compact('requests', 'counts', 'unverified', 'verified'));
    }

    public function show(DemoRequest $demoRequest)
    {
        return view('admin.demo_requests.show', ['demo' => $demoRequest->load('statusUpdater')]);
    }

    public function updateStatus(Request $request, DemoRequest $demoRequest)
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(array_keys(DemoRequest::STATUSES))],
            'demo_scheduled_at' => 'nullable|required_if:status,demo_scheduled|date',
            'admin_remarks' => 'nullable|string|max:2000',
        ], ['demo_scheduled_at.required_if' => 'Please choose the demo date and time.']);

        if (!$demoRequest->is_email_verified) {
            return back()->with('error', 'This request was never verified by OTP, so its status cannot be changed.');
        }

        $demoRequest->update($data + ['status_updated_by' => Auth::id(), 'status_updated_at' => now()]);

        return back()->with('success', 'Status updated to "' . $demoRequest->status_label . '".');
    }
}

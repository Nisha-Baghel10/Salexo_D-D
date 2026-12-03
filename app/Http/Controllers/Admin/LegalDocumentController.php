<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ClinicTermsAcceptance;
use App\Models\LegalDocument;
use App\Services\LegalContent;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Super Admin: Terms & Conditions and Privacy Policy.
 *
 * Every change is kept as a version. Exactly one version per type can be
 * published; that version is shown on the website and accepted during
 * registration. A version that clinics have already accepted cannot be edited
 * (create a new version instead), so an accepted version always matches its record.
 */
class LegalDocumentController extends Controller
{
    public function index(string $type)
    {
        $documents = LegalDocument::where('type', $type)
            ->withCount('acceptances')
            ->orderByDesc('legal_document_id')
            ->get();

        return view('admin.legal.index', [
            'type' => $type,
            'label' => LegalDocument::TYPES[$type],
            'documents' => $documents,
        ]);
    }

    public function create(string $type)
    {
        $current = LegalDocument::where('type', $type)->latest('legal_document_id')->first();

        return view('admin.legal.form', [
            'document' => new LegalDocument([
                'type' => $type,
                'title' => optional($current)->title ?: LegalDocument::TYPES[$type],
                'summary' => optional($current)->summary,
                'content' => optional($current)->content,
                'version' => $this->nextVersion($current ? $current->version : null),
                'effective_date' => today(),
            ]),
            'type' => $type,
            'label' => LegalDocument::TYPES[$type],
        ]);
    }

    public function store(Request $request, string $type)
    {
        $data = $this->validated($request, $type);

        $document = DB::transaction(function () use ($data, $type, $request) {
            $document = LegalDocument::create($data + ['type' => $type, 'is_published' => 0, 'created_by' => Auth::id(), 'updated_by' => Auth::id()]);
            if ($request->boolean('publish_now')) {
                $this->makePublished($document);
            }

            return $document;
        });

        return redirect()->route('legal.index', $type)->with('success', 'Version ' . $document->version . ' saved' . ($document->fresh()->is_published ? ' and published.' : ' as a draft.'));
    }

    public function show(LegalDocument $document)
    {
        return view('admin.legal.show', [
            'document' => $document->loadCount('acceptances'),
            'content' => LegalContent::forDisplay($document->content),
        ]);
    }

    public function edit(LegalDocument $document)
    {
        if ($document->acceptances()->exists()) {
            return redirect()->route('legal.index', $document->type)
                ->with('error', 'Version ' . $document->version . ' has already been accepted by clinics, so it cannot be changed. Create a new version instead.');
        }

        return view('admin.legal.form', ['document' => $document, 'type' => $document->type, 'label' => $document->type_label]);
    }

    public function update(Request $request, LegalDocument $document)
    {
        if ($document->acceptances()->exists()) {
            return redirect()->route('legal.index', $document->type)->with('error', 'This version has already been accepted and cannot be changed.');
        }

        $data = $this->validated($request, $document->type, $document);

        DB::transaction(function () use ($document, $data, $request) {
            $document->update($data + ['updated_by' => Auth::id()]);
            if ($request->boolean('publish_now')) {
                $this->makePublished($document);
            }
        });

        return redirect()->route('legal.index', $document->type)->with('success', 'Version ' . $document->version . ' updated.');
    }

    public function publish(LegalDocument $document)
    {
        DB::transaction(fn () => $this->makePublished($document));

        return back()->with('success', 'Version ' . $document->version . ' is now live on the website' . ($document->type === 'terms' ? ' and will be accepted by new registrations.' : '.'));
    }

    public function unpublish(LegalDocument $document)
    {
        $document->update(['is_published' => 0, 'updated_by' => Auth::id()]);

        return back()->with('success', 'Version ' . $document->version . ' unpublished. The website page shows a "being updated" message until a version is published.');
    }

    public function acceptances(Request $request)
    {
        $acceptances = ClinicTermsAcceptance::with('clinic')
            ->when($request->filled('search'), function ($q) use ($request) {
                $q->whereHas('clinic', fn ($c) => $c->where('name', 'like', '%' . $request->search . '%')
                    ->orWhere('email', 'like', '%' . $request->search . '%')
                    ->orWhere('mobile_no', 'like', '%' . $request->search . '%'));
            })
            ->orderByDesc('id')
            ->paginate(25)->withQueryString();

        return view('admin.legal.acceptances', compact('acceptances'));
    }

    public function acceptance(ClinicTermsAcceptance $acceptance)
    {
        return view('admin.legal.acceptance', [
            'acceptance' => $acceptance->load('clinic'),
            'content' => LegalContent::forDisplay($acceptance->content_snapshot),
            'hashOk' => !$acceptance->document || hash_equals($acceptance->content_hash, hash('sha256', $acceptance->title . "\n" . $acceptance->version . "\n" . $acceptance->content_snapshot)),
        ]);
    }

    private function makePublished(LegalDocument $document): void
    {
        LegalDocument::where('type', $document->type)
            ->where('legal_document_id', '!=', $document->legal_document_id)
            ->update(['is_published' => 0]);

        $document->update(['is_published' => 1, 'published_at' => now(), 'updated_by' => Auth::id()]);
    }

    private function validated(Request $request, string $type, ?LegalDocument $document = null): array
    {
        $data = $request->validate([
            'title' => 'required|string|max:150',
            'version' => [
                'required', 'string', 'max:20', 'regex:/^[0-9A-Za-z.\-]+$/',
                Rule::unique('legal_documents', 'version')->where('type', $type)->ignore(optional($document)->legal_document_id, 'legal_document_id'),
            ],
            'summary' => 'nullable|string|max:255',
            'effective_date' => 'nullable|date',
            'content' => 'required|string|max:300000',
        ], ['version.unique' => 'This version number already exists. Use a new number, e.g. 1.1 or 2.0.']);

        $data['content'] = LegalContent::clean($data['content']);

        return $data;
    }

    private function nextVersion(?string $version): string
    {
        if (!$version || !preg_match('/^(\d+)\.(\d+)$/', $version, $m)) {
            return $version ? $version . '.1' : '1.0';
        }

        return $m[1] . '.' . ((int) $m[2] + 1);
    }
}

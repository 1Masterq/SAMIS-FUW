<?php

namespace App\Http\Controllers;

use App\Models\Document;
use App\Services\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    private const DOCUMENTABLE_TYPES = [
        'organisation',
        'event',
        'scholarship_application',
        'welfare_request',
        'disciplinary_case',
    ];

    public function create(Request $request): View
    {
        abort_unless($request->user()->hasPermission('documents.upload'), 403);

        return view('documents.create', ['documentableTypes' => self::DOCUMENTABLE_TYPES]);
    }

    public function store(Request $request, AuditLogger $auditLogger): RedirectResponse
    {
        abort_unless($request->user()->hasPermission('documents.upload'), 403);
        $validated = $request->validate([
            'documentable_type' => ['required', Rule::in(self::DOCUMENTABLE_TYPES)],
            'documentable_id' => ['required', 'integer', 'min:1'],
            'category' => ['required', 'string', 'max:60'],
            'file' => [
                'required',
                'file',
                'mimes:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx',
                'extensions:pdf,jpg,jpeg,png,webp,doc,docx,xls,xlsx',
                'max:10240',
            ],
        ]);
        $this->authorize('upload', [Document::class, $validated['documentable_type'], (int) $validated['documentable_id']]);

        $file = $validated['file'];
        $document = DB::transaction(function () use ($validated, $request, $file, $auditLogger): Document {
            $path = $file->store('documents', 'private');
            $document = Document::create([
                'documentable_type' => $validated['documentable_type'],
                'documentable_id' => (int) $validated['documentable_id'],
                'uploaded_by' => $request->user()->id,
                'disk' => 'private',
                'path' => $path,
                'original_name' => basename(str_replace('\\', '/', $file->getClientOriginalName())),
                'mime_type' => (string) $file->getMimeType(),
                'size_bytes' => $file->getSize(),
                'category' => $validated['category'],
                'sha256' => hash_file('sha256', $file->getRealPath()),
            ]);
            $auditLogger->record($request->user(), 'document.uploaded', $document, [
                'changed_fields' => ['category'],
            ]);

            return $document;
        });

        $route = match ($validated['documentable_type']) {
            'organisation' => route('organisations.show', $validated['documentable_id']),
            'event' => route('events.show', $validated['documentable_id']),
            'scholarship_application' => route(
                'scholarships.applications.show',
                $validated['documentable_id'],
            ),
            'welfare_request' => route('welfare.show', $validated['documentable_id']),
            'disciplinary_case' => route('disciplinary.show', $validated['documentable_id']),
        };

        return redirect()->to($route)->with('status', 'Document stored privately.');
    }

    public function download(Document $document, AuditLogger $auditLogger, Request $request): StreamedResponse
    {
        $this->authorize('download', $document);
        abort_unless($document->disk === 'private', 404);
        abort_unless(Storage::disk($document->disk)->exists($document->path), 404);
        $auditLogger->record($request->user(), 'document.downloaded', $document);

        return Storage::disk($document->disk)->download(
            $document->path,
            $document->original_name,
            [
                'Content-Type' => $document->mime_type,
                'X-Content-Type-Options' => 'nosniff',
            ],
        );
    }
}

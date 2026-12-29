<?php

namespace App\\Http\\Controllers;

use App\\Models\\AgencyDocument;
use App\\Services\\ActivityLogService;
use Illuminate\\Http\\JsonResponse;
use Illuminate\\Http\\Request;
use Illuminate\\Support\\Facades\\Storage;
use Illuminate\\Validation\\Rule;

class AgencyDocumentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $documents = AgencyDocument::where('user_id', $request->user()->id)->latest()->get();
        return response()->json(['data' => $documents]);
    }

    public function store(Request $request): JsonResponse
    {
        $data = $request->validate([
            'type' => ['required', Rule::in(['cnic_front', 'cnic_back', 'business_certificate', 'government_license', 'office_photo])],
            'file' => ['required', 'file', 'mimes:jpg,jpeg,png,pdf,webp', 'max:10240'],
        ]);

        $path = $request->file('file')->store('agency-documents/'.$request->user()->id, 'private');
        $document = AgencyDocument::create([
            'user_id' => $request->user()->id,
            'type' => $data['type'],
            'original_name' => $request->file('file')->getClientOriginalName(),
            'file_path' => $path,
            'status' => 'pending',
        ]);

        ActivityLogService::log($request->user(), 'AGENCY_DOCUMENT_UPLOADED', 'AGENCY_DOCUMENT', (string) $document->id, "Uploaded {$document->type}");
        return response()->json(['message' => 'Document uploaded for review.', 'data' => $document], 201);
    }

    public function adminIndex(int $id): JsonResponse
    {
        return response()->json(['data' => AgencyDocument::where('user_id', $id)->latest()->get()]);
    }

    public function download(int $id)
    {
        $document = AgencyDocument::findOrFail($id);
        abort_unless(Storage::disk('private')->exists($document->file_path), 404);
        return Storage::disk('private')->download($document->file_path, $document->original_name);
    }

    public function review(Request $request, int $id): JsonResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::in(['verified', 'rejected', 'reupload_required'])],
            'review_note' => ['nullable', 'string', 'max:2000'],
        ]);
        $document = AgencyDocument::findOrFail($id);
        $document->update([
            'status' => $data['status'],
            'review_note' => $data['review_note'] ?? null,
            'reviewed_by' => $request->user()->id,
            'reviewed_at' => now(),
        ]);
        ActivityLogService::log($request->user(), 'AGENCY_DOCUMENT_REVIEWED', 'AGENCY_DOCUMENT', (string) $document->id, "Document {$document->type} marked {$data['status']}");
        return response()->json(['message' => 'Document review saved.', 'data' => $document]);
    }
}

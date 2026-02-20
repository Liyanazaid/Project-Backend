<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Http\Resources\DocumentResource;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Auth;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;

class DocumentController extends Controller
{
    
    use AuthorizesRequests;

    // 1. LIST DOCUMENTS
    public function index(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Use the Scope from the Model
        $query = Document::visibleTo($user);

        // Search: Title or Description (using LIKE for SQLite/Test compatibility)
        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('title', 'LIKE', "%{$search}%")
                  ->orWhere('description', 'LIKE', "%{$search}%");
            });
        }

        // Filter by Category
        if ($request->filled('category_id')) {
            $query->where('category_id', $request->category_id);
        }

        // Filter by Department
        if ($request->filled('department_id')) {
            $query->where('department_id', $request->department_id);
        }

        $documents = $query->with('category')->latest()->get();

        return response()->json([
            'status' => 'success',
            'user_role' => $user->role,
            'count' => $documents->count(),
            'data' => DocumentResource::collection($documents)
        ]);
    }

    // 2. STORE NEW DOCUMENT
    public function store(Request $request)
    {
        /** @var \App\Models\User $user */
        $user = Auth::user();

        if ($user->role === 'employee') {
            return response()->json(['message' => 'Employees cannot upload documents'], 403);
        }

        $request->validate([
            'title' => 'required|string|max:255',
            'category_id' => 'required|exists:document_categories,id',
            'department_id' => 'required|exists:departments,id',
            'access_level' => 'required|in:public,department,private',
            'file' => 'required|file|mimes:pdf,docx,xlsx,jpg,png|max:10240',
        ]);

        if ($user->role === 'manager' && $request->department_id != $user->department_id) {
            return response()->json(['message' => 'Managers can only upload to their own department'], 403);
        }

        $file = $request->file('file');
        $path = $file->store('documents', 'local'); 

        $document = Document::create([
            'title' => $request->title,
            'description' => $request->description,
            'file_name' => $file->getClientOriginalName(),
            'file_path' => $path,
            'file_type' => $file->getClientMimeType(),
            'file_size' => $file->getSize(),
            'category_id' => $request->category_id,
            'department_id' => $request->department_id,
            'uploaded_by' => $user->id, // Use the correct column name
            'access_level' => $request->access_level,
            'download_count' => 0
        ]);

        return response()->json([
            'status' => 'success',
            'message' => 'Document uploaded successfully',
            'data' => new DocumentResource($document)
        ], 201);
    }

    // 3. DOWNLOAD DOCUMENT
    public function download($id)
    {
        $document = Document::findOrFail($id);
        /** @var \App\Models\User $user */
        $user = Auth::user();

        // Check visibility using the same logic as the scope
        if ($user->role !== 'admin' && $document->uploaded_by !== $user->id) {
            if ($document->access_level === 'private') {
                return response()->json(['message' => 'Unauthorized: Private document'], 403);
            }
            if ($document->access_level === 'department' && $document->department_id !== $user->department_id) {
                return response()->json(['message' => 'Unauthorized: Department only'], 403);
            }
        }

        if (!Storage::disk('local')->exists($document->file_path)) {
            return response()->json(['message' => 'File not found on server'], 404);
        }

        $document->increment('download_count');

        /** @var FilesystemAdapter $disk */
        $disk = Storage::disk('local');
        return $disk->download($document->file_path, $document->file_name);
    }

    // 4. UPDATE DOCUMENT
    public function update(Request $request, $id)
    {
        $document = Document::findOrFail($id);
        $this->authorize('update', $document);

        $request->validate([
            'title' => 'sometimes|required|string',
            'file' => 'sometimes|file|mimes:pdf,docx,xlsx,jpg,png|max:10240',
            'access_level' => 'sometimes|in:public,department,private',
            'category_id' => 'sometimes|exists:document_categories,id',
        ]);

        if ($request->hasFile('file')) {
            if (Storage::disk('local')->exists($document->file_path)) {
                Storage::disk('local')->delete($document->file_path);
            }

            $file = $request->file('file');
            $path = $file->store('documents', 'local');

            $document->file_path = $path;
            $document->file_name = $file->getClientOriginalName();
            $document->file_type = $file->getClientMimeType();
            $document->file_size = $file->getSize();
        }

        $document->update($request->only(['title', 'access_level', 'description', 'category_id']));

        return response()->json([
            'status' => 'success',
            'message' => 'Document updated successfully',
            'data' => new DocumentResource($document)
        ]);
    }

    // 5. DELETE DOCUMENT
    public function destroy($id)
    {
        $document = Document::findOrFail($id);
        $this->authorize('delete', $document);
        
        if (Storage::disk('local')->exists($document->file_path)) {
            Storage::disk('local')->delete($document->file_path);
        }

        $document->delete();

        return response()->json(['message' => 'Document deleted successfully']);
    }

    public function show($id)
{
    // Load the document with its category relationship
    $document = \App\Models\Document::with('category')->find($id);

    // If ID doesn't exist, return a clean 404 instead of a 500 crash
    if (!$document) {
        return response()->json(['message' => 'Document not found'], 404);
    }

    return response()->json([
        'status' => 'success',
        'data' => $document
    ]);
}
}
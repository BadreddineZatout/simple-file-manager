<?php

namespace App\Http\Controllers;

use App\Models\UserFile;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class FileController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = $request->user()->files()->orderBy('created_at', 'desc');

        if ($search = $request->query('search')) {
            $query->where('original_name', 'like', "%{$search}%");
        }

        $files = $query->paginate(10);

        return response()->json([
            'data' => $files->items(),
            'meta' => [
                'current_page' => $files->currentPage(),
                'last_page'    => $files->lastPage(),
                'per_page'     => $files->perPage(),
                'total'        => $files->total(),
            ],
        ]);
    }

    public function upload(Request $request): JsonResponse
    {
        $request->validate([
            'files'   => 'required|array|max:5',
            'files.*' => 'required|file|mimes:pdf,docx,png,jpg,jpeg,odt|max:51200',
        ]);

        $uploaded = [];

        foreach ($request->file('files') as $file) {
            $path = $file->store("user_files/{$request->user()->id}");

            $userFile = UserFile::create([
                'user_id'       => $request->user()->id,
                'original_name' => $file->getClientOriginalName(),
                'path'          => $path,
                'mime_type'     => $file->getMimeType(),
                'size'          => $file->getSize(),
            ]);

            $uploaded[] = $userFile;
        }

        return response()->json(['data' => $uploaded], 201);
    }

    public function download(Request $request, int $id)
    {
        $file = $request->user()->files()->findOrFail($id);

        if (! Storage::exists($file->path)) {
            return response()->json(['message' => 'File not found on storage.'], 404);
        }

        return Storage::download($file->path, $file->original_name);
    }

    public function destroy(Request $request, int $id): JsonResponse
    {
        $file = $request->user()->files()->findOrFail($id);

        Storage::delete($file->path);
        $file->delete();

        return response()->json(null, 204);
    }
}

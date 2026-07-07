<?php

namespace App\Http\Controllers;

use App\Models\ManagedFile;
use App\Services\ActivityLogger;
use App\Services\FileSecurity;
use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\View\View;

class FileManagerController extends Controller
{
    public function index(Request $request): View
    {
        return view('files.index', [
            'files' => ManagedFile::query()->with('uploader')->latest()->paginate(Pagination::perPage($request))->withQueryString(),
            'loginBackground' => DB::table('settings')->where('key', 'login_background')->value('value'),
        ]);
    }

    public function store(Request $request, FileSecurity $security): RedirectResponse
    {
        $request->validate([
            'files' => ['required', 'array', 'min:1', 'max:10'],
            'files.*' => ['required', 'file', 'max:20480'],
        ]);

        foreach ($request->file('files') as $file) {
            $extension = $security->libraryFile($file, 'files');
            $storedName = uniqid('upload-', true).'.'.$extension;
            $relativePath = 'uploads/library/'.$storedName;

            File::ensureDirectoryExists(public_path('uploads/library'));
            $file->move(public_path('uploads/library'), $storedName);

            $record = ManagedFile::query()->create([
                'uploaded_by' => $request->user()->id,
                'original_name' => $file->getClientOriginalName(),
                'stored_name' => $storedName,
                'path' => $relativePath,
                'mime_type' => File::mimeType(public_path($relativePath)) ?: $file->getClientMimeType(),
                'size' => (int) filesize(public_path($relativePath)),
                'category' => 'library',
            ]);
            ActivityLogger::record('file.uploaded', $record, null, $record->toArray());
        }

        return back()->with('success', __('ui.files.uploaded'));
    }

    public function background(ManagedFile $file): RedirectResponse
    {
        abort_unless($file->isImage() && is_file(public_path($file->path)), 422, __('ui.files.image_only'));
        DB::table('settings')->updateOrInsert(['key' => 'login_background'], [
            'value' => $file->path,
            'created_at' => now(),
            'updated_at' => now(),
        ]);
        ActivityLogger::record('login.background_updated', $file, null, ['path' => $file->path]);

        return back()->with('success', __('ui.files.login_background_updated'));
    }

    public function clearBackground(): RedirectResponse
    {
        DB::table('settings')->where('key', 'login_background')->delete();

        return back()->with('success', __('ui.files.login_background_restored'));
    }

    public function destroy(ManagedFile $file): RedirectResponse
    {
        $active = DB::table('settings')->where('key', 'login_background')->value('value');
        if ($active === $file->path) {
            return back()->withErrors(['file' => __('ui.files.cannot_delete_login_background')]);
        }

        $before = $file->toArray();
        if (is_file(public_path($file->path))) {
            unlink(public_path($file->path));
        }
        $file->delete();
        ActivityLogger::record('file.deleted', $file, $before, null);

        return back()->with('success', __('ui.files.deleted'));
    }
}

<?php

namespace Modules\Workspace\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Modules\Users\Models\User;
use Modules\Workspace\Models\DocFolder;
use Modules\Workspace\Models\Document;
use Modules\Workspace\Models\DocumentLink;
use Modules\Workspace\Models\DocumentVersion;
use Modules\Workspace\Models\Meeting;
use Modules\Workspace\Models\Task;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DocumentController extends Controller
{
    protected const MIMES = 'pdf,doc,docx,xls,xlsx,ppt,pptx,csv,txt,png,jpg,jpeg,webp,zip';

    public function index(Request $request): View
    {
        $user = $request->user();
        $folder = $request->filled('folder') ? DocFolder::query()->findOrFail($request->integer('folder')) : null;

        $documents = Document::query()->visibleTo($user)->with(['folder', 'versions'])
            ->when($request->filled('q'), fn ($q) => $q->where(fn ($w) => $w->where('title', 'like', '%'.$request->input('q').'%')->orWhere('description', 'like', '%'.$request->input('q').'%')))
            ->when(! $request->filled('q'), fn ($q) => $folder ? $q->where('folder_id', $folder->id) : $q->whereNull('folder_id'))
            ->orderBy('title')->get();

        return view('workspace::documents.index', [
            'folder' => $folder,
            'folders' => $request->filled('q') ? collect() : DocFolder::query()->where('parent_id', $folder?->id)->orderBy('name')->get(),
            'documents' => $documents,
            'allFolders' => DocFolder::query()->orderBy('name')->get(),
            'people' => $this->people(),
        ]);
    }

    public function storeFolder(Request $request): RedirectResponse
    {
        $data = $request->validate(['name' => ['required', 'string', 'max:120'], 'parent_id' => ['nullable', 'integer', 'exists:doc_folders,id']]);
        $folder = DocFolder::query()->create($data + ['created_by' => $request->user()->id]);
        audit('document.folder_created', $folder, "Created folder {$folder->name}");

        return back()->with('success', 'Folder created.');
    }

    public function store(Request $request): RedirectResponse
    {
        $user = $request->user();
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'folder_id' => ['nullable', 'integer', 'exists:doc_folders,id'],
            'visibility' => ['required', Rule::in(array_keys(Document::VISIBILITY))],
            'viewers' => ['nullable', 'array'],
            'viewers.*' => ['integer', 'exists:users,id'],
            'file' => ['required', 'file', 'max:'.config('workspace.attachment_max_kb'), 'mimes:'.self::MIMES],
        ]);
        abort_if($data['visibility'] === 'board' && ! $user->can('documents.manage'), 403, 'Only document managers can create co-founder-only documents.');

        $document = Document::query()->create([
            'title' => $data['title'], 'description' => $data['description'] ?? null, 'folder_id' => $data['folder_id'] ?? null,
            'visibility' => $data['visibility'], 'created_by' => $user->id,
        ]);
        $this->syncViewers($document, $data['viewers'] ?? []);
        $this->addVersion($document, $request->file('file'), 'First version', $user);
        audit('document.created', $document, "Uploaded document {$document->title}", ['visibility' => $document->visibility]);

        return redirect()->route('admin.documents.show', $document)->with('success', 'Document uploaded.');
    }

    public function show(Request $request, Document $document): View
    {
        $user = $request->user();
        abort_unless($document->canView($user), 403);

        $links = DocumentLink::query()->where('document_id', $document->id)->get();

        return view('workspace::documents.show', [
            'document' => $document->load(['versions.uploader', 'viewers', 'folder']),
            'canEdit' => $document->canEdit($user),
            'meetings' => Meeting::query()->visibleTo($user)->whereIn('id', $links->where('linkable_type', 'meeting')->pluck('linkable_id'))->get(),
            'tasks' => Task::query()->with('board')->whereIn('id', $links->where('linkable_type', 'task')->pluck('linkable_id'))
                ->whereHas('board.members', fn ($q) => $q->where('users.id', $user->id))->get(),
            'people' => $this->people(),
            'allFolders' => DocFolder::query()->orderBy('name')->get(),
        ]);
    }

    public function update(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->canEdit($request->user()), 403);
        $data = $request->validate([
            'title' => ['required', 'string', 'max:255'],
            'description' => ['nullable', 'string', 'max:2000'],
            'folder_id' => ['nullable', 'integer', 'exists:doc_folders,id'],
            'visibility' => ['required', Rule::in(array_keys(Document::VISIBILITY))],
            'viewers' => ['nullable', 'array'],
            'viewers.*' => ['integer', 'exists:users,id'],
        ]);
        abort_if($data['visibility'] === 'board' && ! $request->user()->can('documents.manage'), 403);

        $document->update(['title' => $data['title'], 'description' => $data['description'] ?? null, 'folder_id' => $data['folder_id'] ?? null, 'visibility' => $data['visibility']]);
        $this->syncViewers($document, $data['viewers'] ?? []);
        audit('document.updated', $document, "Updated document {$document->title}", ['visibility' => $document->visibility]);

        return back()->with('success', 'Document updated.');
    }

    public function newVersion(Request $request, Document $document): RedirectResponse
    {
        abort_unless($document->canEdit($request->user()), 403);
        $request->validate(['file' => ['required', 'file', 'max:'.config('workspace.attachment_max_kb'), 'mimes:'.self::MIMES], 'note' => ['nullable', 'string', 'max:255']]);

        $version = $this->addVersion($document, $request->file('file'), (string) $request->input('note'), $request->user());
        audit('document.version_added', $document, "Uploaded version {$version->version} of {$document->title}");

        return back()->with('success', "Version {$version->version} uploaded.");
    }

    public function download(Request $request, DocumentVersion $version): StreamedResponse
    {
        abort_unless($version->document->canView($request->user()), 403);
        abort_unless(Storage::exists($version->path), 404);

        return Storage::download($version->path, $version->name);
    }

    public function linkTask(Request $request, Task $task): RedirectResponse
    {
        \Illuminate\Support\Facades\Gate::authorize('view', $task->board);
        $data = $request->validate(['document_id' => ['required', 'integer', 'exists:documents,id']]);
        abort_unless(Document::query()->findOrFail($data['document_id'])->canView($request->user()), 403);

        DocumentLink::query()->firstOrCreate(['document_id' => $data['document_id'], 'linkable_type' => 'task', 'linkable_id' => $task->id]);

        return redirect()->route('admin.boards.show', [$task->board_id, 'task' => $task->id])->with('success', 'Document linked.');
    }

    public function unlink(Request $request, Document $document): RedirectResponse
    {
        $data = $request->validate(['type' => ['required', Rule::in(['task', 'meeting'])], 'id' => ['required', 'integer']]);
        abort_unless($document->canView($request->user()), 403);

        DocumentLink::query()->where(['document_id' => $document->id, 'linkable_type' => $data['type'], 'linkable_id' => $data['id']])->delete();

        return back()->with('success', 'Link removed.');
    }

    protected function addVersion(Document $document, \Illuminate\Http\UploadedFile $file, string $note, User $by): DocumentVersion
    {
        return $document->versions()->create([
            'version' => ($document->versions()->max('version') ?? 0) + 1, 'path' => $file->store('workspace/documents'),
            'name' => Str::limit($file->getClientOriginalName(), 200, ''), 'size' => $file->getSize(), 'note' => $note ?: null, 'uploaded_by' => $by->id,
        ]);
    }

    /** @param array<int, int|string> $ids */
    protected function syncViewers(Document $document, array $ids): void
    {
        $document->viewers()->sync($document->visibility === 'users'
            ? User::query()->active()->whereIn('id', $ids)->get()->filter(fn ($u) => $u->hasPermission('documents.use'))->pluck('id')->all()
            : []);
    }

    protected function people()
    {
        return User::query()->active()->orderBy('name')->get()->filter(fn (User $u) => $u->hasPermission('documents.use'));
    }
}

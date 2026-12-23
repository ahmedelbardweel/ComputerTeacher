<?php

namespace App\Http\Controllers;

use App\Http\Requests\TeacherDocumentRequest;
use App\Services\DocumentCatalog;
use App\Services\DocumentPdf;
use App\Services\DocumentTemplates;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class TeacherDocumentController extends Controller
{
    public function __construct(private DocumentTemplates $templates) {}

    public function home(Request $request): View
    {
        $id = $request->user()->id;
        $counts = DB::table('teacher_documents')->where('user_id', $id)->selectRaw('kind,count(*) as total')->groupBy('kind')->pluck('total', 'kind');
        $allowed = $request->attributes->get('teacherServices');
        $locked = $request->attributes->get('lockedServices');
        $recent = DB::table('teacher_documents')->where('user_id', $id)->whereIn('kind', array_keys($allowed))->latest('updated_at')->latest('id')->limit(5)->get();
        $questions = DB::table('teacher_questions')->where('user_id', $id)->count();
        $lessons = DB::table('license_lessons')->where('published', true);
        $total = $lessons->count();
        $done = $lessons->join('license_progress as p', 'p.lesson_id', '=', 'license_lessons.id')->where('p.user_id', $id)->whereNotNull('completed_at')->count();

        return view('tools.home', compact('counts', 'recent', 'questions', 'total', 'done', 'allowed', 'locked'));
    }

    private function find(Request $request, string $kind, int $document, bool $lock = false): object
    {
        $row = DB::table('teacher_documents')->where('user_id', $request->user()->id)->where('kind', $kind)
            ->when($lock, fn ($q) => $q->lockForUpdate())->find($document);
        abort_unless($row, 404);
        $row->data = json_decode($row->data, true, flags: JSON_THROW_ON_ERROR);

        return $row;
    }

    public function index(Request $request, string $kind): View
    {
        $request->validate(['q' => 'nullable|string|max:150']);
        $documents = DB::table('teacher_documents')->where('user_id', $request->user()->id)->where('kind', $kind)
            ->when($request->filled('q'), fn ($q) => $q->where('title', 'like', '%'.$request->input('q').'%'))
            ->latest('updated_at')->latest('id')->paginate(12)->withQueryString();

        return view('tools.list', compact('documents', 'kind'));
    }

    public function form(Request $request, string $kind, ?int $document = null): View
    {
        $doc = $document ? $this->find($request, $kind, $document) : null;
        $teacher = $request->user();
        $values = $doc->data['fields'] ?? ['teacher' => $teacher->name, 'signer' => $teacher->name, 'school' => $teacher->school,
            'email' => $teacher->email, 'phone' => $teacher->phone, 'date' => today()->toDateString(),
            'reason' => 'تقديرًا للجهود المتميزة والمشاركة الفاعلة، مع أطيب الأمنيات بمزيد من النجاح.'];
        $fields = DocumentCatalog::fields($kind);
        $evidence = $doc ? DB::table('document_evidence')->where('document_id', $document)->get() : collect();
        $questions = collect();
        if ($kind === 'exam') {
            if (isset($request->attributes->get('teacherServices')['questions'])) {
                $questions = DB::table('teacher_questions')->where('user_id', $teacher->id)->latest('id')->get()->keyBy('id');
            }
            $saved = collect($doc->data['questions'] ?? [])->mapWithKeys(fn ($q) => [$q['id'] => (object) $q]);
            $questions = $saved->union($questions);
        }

        $choices = $this->templates->choices($kind, $teacher, $doc);

        return view('tools.form', compact('kind', 'doc', 'values', 'fields', 'evidence', 'questions', 'choices'));
    }

    public function save(TeacherDocumentRequest $request, string $kind, ?int $document = null): RedirectResponse
    {
        $values = $request->validated();
        $data = ['fields' => $values['fields']];
        if (isset($values['rows'])) {
            $data['rows'] = array_values($values['rows']);
        }
        if ($kind === 'certificate') {
            $names = preg_split('/\R/u', $data['fields']['recipients']);
            $names = array_values(array_filter(array_map('trim', $names), fn ($s) => $s !== ''));
            if (! $names || count($names) > 50 || collect($names)->contains(fn ($name) => mb_strlen($name) > 70)) {
                throw ValidationException::withMessages(['names' => 'أدخل حتى 50 اسمًا، بحد أقصى 70 حرفًا للاسم.']);
            }
            $data['names'] = $names;
        }
        $disk = Storage::disk('local');
        $new = [];
        $removed = [];
        try {
            $id = DB::transaction(function () use ($request, $kind, $document, $values, $data, &$new, &$removed): int {
                $old = $document !== null ? $this->find($request, $kind, $document, true) : null;
                $user = $request->user()->id;
                $design = $this->templates->resolve($kind, $request->user(), $values['template'], $old);
                if (in_array($kind, DocumentTemplates::KINDS, true)) {
                    $data['design'] = $design;
                }
                if ($kind === 'exam') {
                    $bank = isset($request->attributes->get('teacherServices')['questions']) ? DB::table('teacher_questions')->where('user_id', $user)->whereIn('id', $values['questions'])->get()
                        ->mapWithKeys(function ($question): array {
                            $question->choices = json_decode($question->choices, true);

                            return [$question->id => (array) $question];
                        }) : collect();
                    $allowed = collect($old->data['questions'] ?? [])->keyBy('id')->union($bank);
                    foreach ($values['questions'] as $id) {
                        if (! $allowed->has($id)) {
                            throw ValidationException::withMessages(['questions' => 'اختر أسئلة من بنكك فقط.']);
                        }
                        $data['questions'][] = $allowed->get($id);
                    }
                }
                $row = ['title' => $values['title'], 'data' => json_encode($data, JSON_THROW_ON_ERROR | JSON_UNESCAPED_UNICODE), 'template' => $design['layout'], 'updated_at' => now()];
                if ($old) {
                    DB::table('teacher_documents')->where('id', $document)->update($row);
                    $id = $document;
                } else {
                    $id = DB::table('teacher_documents')->insertGetId($row + ['user_id' => $user, 'kind' => $kind, 'created_at' => now()]);
                }
                $evidence = DB::table('document_evidence')->where('document_id', $id);
                $drop = (clone $evidence)->whereIn('id', $values['remove'] ?? []);
                $removed = $drop->pluck('path')->all();
                $drop->delete();
                if ($evidence->count() + count($values['evidence'] ?? []) > 6) {
                    throw ValidationException::withMessages(['evidence' => 'الحد الأقصى ستة شواهد في المستند.']);
                }
                foreach ($values['evidence'] ?? [] as $file) {
                    $mime = mime_content_type($file->getPathname());
                    $allowed = match ($mime) {
                        'application/pdf' => ['pdf'],'image/png' => ['png'],'image/jpeg' => ['jpg', 'jpeg'],'image/webp' => ['webp'],default => []
                    };
                    if (! in_array(strtolower($file->getClientOriginalExtension()), $allowed, true)) {
                        throw ValidationException::withMessages(['evidence' => 'تحقق من نوع الملف وامتداده.']);
                    }
                    $path = $file->store('evidence/'.$user, 'local');
                    if (! $path) {
                        throw ValidationException::withMessages(['evidence' => 'تعذّر رفع الشاهد.']);
                    }
                    $new[] = $path;
                    DB::table('document_evidence')->insert(['document_id' => $id, 'name' => Str::limit($file->getClientOriginalName(), 200, ''),
                        'size' => $file->getSize(), 'mime' => $mime, 'path' => $path]);
                }

                return $id;
            });
        } catch (Throwable $error) {
            if ($new) {
                $disk->delete($new);
            }
            throw $error;
        }
        if ($removed) {
            $disk->delete($removed);
        }

        return to_route('tools.show', [$kind, $id])->with('success', 'حُفظ المستند.');
    }

    public function show(Request $request, string $kind, int $document, DocumentPdf $pdf): View|Response|RedirectResponse
    {
        $doc = $this->find($request, $kind, $document);
        $evidence = DB::table('document_evidence')->where('document_id', $document)->get();
        $answerKey = $kind === 'exam' && $request->boolean('answers');
        $fields = DocumentCatalog::fields($kind);
        $data = $doc->data;
        $values = $data['fields'];
        $data['design'] ??= DocumentTemplates::original($doc->template);
        $accent = $data['design']['accent'];
        $payload = compact('doc', 'kind', 'fields', 'values', 'data', 'evidence', 'accent', 'answerKey');
        if ($request->routeIs('tools.pdf')) {
            $bytes = $pdf->render(view('tools.paper', $payload)->render());
            if (! $bytes) {
                return to_route('tools.show', [$kind, $document, 'answers' => (int) $answerKey])->withErrors(['pdf' => 'تعذّر التصدير المباشر. اختر طباعة ثم حفظ بصيغة PDF.']);
            }

            return response($bytes, 200, ['Content-Type' => 'application/pdf', 'Cache-Control' => 'private, no-store',
                'Content-Disposition' => 'attachment; filename="'.$kind.'-'.$document.($answerKey ? '-answers' : '').'.pdf"']);
        }

        return view('tools.show', $payload);
    }

    public function download(Request $request, string $kind, int $document, int $attachment): StreamedResponse
    {
        $this->find($request, $kind, $document);
        $file = DB::table('document_evidence')->where('document_id', $document)->find($attachment);
        $disk = Storage::disk('local');
        abort_unless($file && $disk->exists($file->path), 404);

        return $disk->download($file->path, $file->name, ['Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff']);
    }

    public function destroy(Request $request, string $kind, int $document): RedirectResponse
    {
        $paths = DB::transaction(function () use ($request, $kind, $document): array {
            $this->find($request, $kind, $document, true);
            $paths = DB::table('document_evidence')->where('document_id', $document)->pluck('path')->all();
            DB::table('teacher_documents')->where('id', $document)->delete();

            return $paths;
        });
        if ($paths) {
            Storage::disk('local')->delete($paths);
        }

        return to_route('tools.list', $kind)->with('success', 'حُذف المستند وشواهده.');
    }
}

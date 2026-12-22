<?php

namespace App\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Throwable;

class LicenseCourseController extends Controller
{
    public function index(Request $request, ?int $lesson = null): View
    {
        $admin = $request->user()->can('manage-content');
        $base = $admin ? 'license.' : 'tools.license.';
        $lessons = DB::table('license_lessons')->when(! $admin, fn ($q) => $q->where('published', true))
            ->orderBy('position')->orderBy('id')->get(['id', 'section', 'title', 'published', 'position']);
        $progress = $admin ? collect() : DB::table('license_progress')->where('user_id', $request->user()->id)
            ->whereIn('lesson_id', $lessons->pluck('id'))->get()->keyBy('lesson_id');
        $done = $progress->whereNotNull('completed_at')->count();
        $next = $lessons->first(fn ($row) => ! $progress->get($row->id)?->completed_at);
        $current = null;
        if ($lesson !== null) {
            abort_unless($lessons->contains('id', $lesson), 404);
            $current = DB::table('license_lessons')->where('id', $lesson)->when(! $admin, fn ($q) => $q->where('published', true))->first();
            abort_unless($current, 404);
            $current->choices = json_decode($current->choices, true);
        }

        return view('tools.license', compact('admin', 'base', 'lessons', 'progress', 'done', 'next', 'current'));
    }

    public function form(?int $lesson = null): View
    {
        $row = null;
        if ($lesson !== null) {
            $row = DB::table('license_lessons')->find($lesson);
            abort_unless($row, 404);
            $row->choices = json_decode($row->choices, true);
        }

        return view('tools.lesson-form', compact('row'));
    }

    public function save(Request $request, ?int $lesson = null): RedirectResponse
    {
        $data = $request->validate([
            'section' => 'required|string|max:100', 'title' => 'required|string|max:150', 'content' => 'required|string|max:15000',
            'material_url' => 'nullable|url:https|max:1000', 'position' => 'required|integer|between:1,9999', 'published' => 'nullable|boolean',
            'material' => 'nullable|file|max:20480|mimes:pdf|extensions:pdf', 'remove' => 'nullable|boolean',
            'question' => 'nullable|string|max:600', 'choices' => 'nullable|array|list|max:4', 'choices.*' => 'nullable|string|max:250',
            'correct' => 'required_with:question|nullable|integer|between:0,3', 'explanation' => 'nullable|string|max:1200',
        ], ['material.*' => 'ارفع ملف PDF بحد أقصى 20 ميجابايت.', 'material_url.*' => 'استخدم رابطًا يبدأ بـ https://']);
        $choices = $request->filled('question') ? array_filter($data['choices'] ?? [], fn ($v) => filled($v)) : [];
        if ($request->filled('question') && (count(array_unique($choices)) !== count($choices) || count($choices) < 2 || ! isset($choices[$data['correct']]))) {
            throw ValidationException::withMessages(['question' => 'أدخل خيارين مختلفين على الأقل وحدّد الإجابة الصحيحة.']);
        }
        $correct = $choices ? array_search($data['correct'], array_keys($choices)) : 0;
        $old = $lesson ? DB::table('license_lessons')->find($lesson) : null;
        abort_if($lesson && ! $old, 404);
        $path = null;
        if ($file = $request->file('material')) {
            $path = $file->store('license', 'local');
            if (! $path) {
                throw ValidationException::withMessages(['material' => 'تعذر حفظ ملف الدرس.']);
            }
        }
        $row = ['section' => $data['section'], 'title' => $data['title'], 'content' => $data['content'], 'position' => $data['position'],
            'question' => $data['question'] ?? '', 'explanation' => $data['explanation'] ?? '', 'choices' => json_encode(array_values($choices), JSON_THROW_ON_ERROR),
            'correct' => $correct, 'published' => $request->boolean('published'), 'material_url' => $data['material_url'] ?? null, 'updated_at' => now(),
            'path' => $path ?: ($request->boolean('remove') ? null : $old?->path),
            'filename' => $path ? Str::limit($file->getClientOriginalName(), 180, '') : ($request->boolean('remove') ? null : $old?->filename)];
        try {
            $id = DB::transaction(function () use ($row, $lesson, $old): int {
                if (! $lesson) {
                    return DB::table('license_lessons')->insertGetId($row + ['created_at' => now()]);
                }
                $current = DB::table('license_lessons')->lockForUpdate()->find($lesson);
                abort_unless($current && $current->revision === $old->revision, 409);
                $reset = $current->question !== $row['question'] || json_decode($current->choices, true) !== json_decode($row['choices'], true) || $current->correct !== $row['correct'];
                DB::table('license_lessons')->where('id', $lesson)->update($row + ['revision' => $current->revision + 1]);
                if ($reset) {
                    DB::table('license_progress')->where('lesson_id', $lesson)->delete();
                }

                return $lesson;
            });
        } catch (Throwable $error) {
            if ($path) {
                Storage::disk('local')->delete($path);
            }
            throw $error;
        }
        if ($old?->path && $old->path !== $row['path']) {
            Storage::disk('local')->delete($old->path);
        }

        return to_route('license.show', $id)->with('success', 'تم حفظ الدرس.');
    }

    public function complete(Request $request, int $lesson): RedirectResponse
    {
        $passed = DB::transaction(function () use ($request, $lesson): bool {
            $row = DB::table('license_lessons')->where('published', true)->lockForUpdate()->find($lesson);
            abort_unless($row, 404);
            if ($request->integer('revision') !== $row->revision) {
                throw ValidationException::withMessages(['revision' => 'تغيّر الدرس. أعد تحميله قبل المتابعة.']);
            }
            if ($row->question !== '') {
                $request->validate(['answer' => 'required|integer|between:0,'.(count(json_decode($row->choices, true)) - 1)]);
            }
            $key = ['user_id' => $request->user()->id, 'lesson_id' => $lesson];
            $progress = DB::table('license_progress')->where($key)->first();
            if ($progress?->completed_at) {
                return true;
            }
            $correct = $row->question === '' || $request->integer('answer') === $row->correct;
            DB::table('license_progress')->updateOrInsert($key, ['attempts' => ($progress->attempts ?? 0) + 1, 'completed_at' => $correct ? now() : null, 'updated_at' => now()]);

            return $correct;
        });
        $return = to_route('tools.license.show', $lesson);

        return $passed ? $return->with('success', 'اكتمل الدرس وحُفظ تقدمك.') : $return->withErrors(['answer' => 'الإجابة غير صحيحة. راجع الدرس وحاول مرة أخرى.']);
    }

    public function download(Request $request, int $lesson): StreamedResponse
    {
        $row = DB::table('license_lessons')->when(! $request->user()->can('manage-content'), fn ($q) => $q->where('published', true))->find($lesson);
        $disk = Storage::disk('local');
        abort_unless($row?->path && $disk->exists($row->path), 404);

        return $disk->download($row->path, $row->filename, ['X-Content-Type-Options' => 'nosniff', 'Cache-Control' => 'private, no-store']);
    }
}

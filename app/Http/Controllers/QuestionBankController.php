<?php

namespace App\Http\Controllers;

use App\Services\DocumentCatalog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class QuestionBankController extends Controller
{
    public function index(Request $request, ?int $question = null): View
    {
        $request->validate(['q' => 'nullable|string|max:120', 'type' => ['nullable', Rule::in(array_keys(DocumentCatalog::QUESTION_TYPES))]]);
        $base = DB::table('teacher_questions')->where('user_id', $request->user()->id);
        $editing = null;
        if ($question !== null) {
            $editing = (clone $base)->find($question);
            abort_unless($editing, 404);
            $editing->choices = json_decode($editing->choices, true);
        }
        $questions = $base->when($request->filled('q'), fn ($q) => $q->where(fn ($s) => $s->where('subject', 'like', '%'.$request->input('q').'%')->orWhere('prompt', 'like', '%'.$request->input('q').'%')))
            ->when($request->filled('type'), fn ($q) => $q->where('kind', $request->input('type')))
            ->latest('id')->paginate(15)->withQueryString();

        return view('tools.questions', compact('editing', 'questions'));
    }

    public function save(Request $request, ?int $question = null): RedirectResponse
    {
        $user = $request->user()->id;
        $data = $request->validate([
            'subject' => 'required|string|max:100', 'prompt' => 'required|string|max:1200',
            'points' => 'required|integer|between:1,100', 'kind' => ['required', 'string', Rule::in(array_keys(DocumentCatalog::QUESTION_TYPES))],
            'choices' => 'required_if:kind,choice|nullable|array|list|max:4',
            'choices.*' => 'nullable|string|max:250',
            'correct' => 'required_if:kind,choice|nullable|integer|between:0,3',
            'truth' => 'required_if:kind,boolean|nullable|in:صح,خطأ',
            'answer' => 'required_if:kind,written|nullable|string|max:2000',
        ], ['required_if' => 'أكمل الاختيارات والإجابة الصحيحة لنوع السؤال المحدد.']);
        $choices = [];
        if ($data['kind'] === 'choice') {
            $choices = array_filter($data['choices'], fn ($value) => filled($value));
            if (count($choices) < 2 || count(array_unique($choices)) !== count($choices) || ! isset($choices[$data['correct']])) {
                throw ValidationException::withMessages(['choices' => 'اكتب خيارين مختلفين على الأقل وحدد الإجابة الصحيحة من الخيارات المكتوبة.']);
            }
            $answer = $choices[$data['correct']];
        } elseif ($data['kind'] === 'boolean') {
            $choices = ['صح', 'خطأ'];
            $answer = $data['truth'];
        } else {
            $answer = $data['answer'];
        }
        $row = ['subject' => $data['subject'], 'kind' => $data['kind'], 'points' => $data['points'], 'prompt' => $data['prompt'],
            'answer' => $answer, 'choices' => json_encode(array_values($choices), JSON_THROW_ON_ERROR), 'updated_at' => now()];
        if ($question !== null) {
            $owned = DB::table('teacher_questions')->where('user_id', $user)->where('id', $question);
            abort_unless($owned->exists(), 404);
            $owned->update($row);
        } else {
            DB::table('teacher_questions')->insert($row + ['user_id' => $user, 'created_at' => now()]);
        }

        return to_route('tools.questions')->with('success', 'حُفظ السؤال في بنكك.');
    }

    public function destroy(Request $request, int $question): RedirectResponse
    {
        abort_unless(DB::table('teacher_questions')->where('user_id', $request->user()->id)->where('id', $question)->delete(), 404);

        return to_route('tools.questions')->with('success', 'حُذف السؤال دون تغيير الاختبارات المحفوظة.');
    }
}

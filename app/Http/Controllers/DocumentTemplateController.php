<?php

namespace App\Http\Controllers;

use App\Http\Requests\DocumentTemplateRequest;
use App\Models\Plan;
use App\Services\DocumentTemplates;
use App\Services\TeacherServices;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

class DocumentTemplateController extends Controller
{
    public function index(Request $request, DocumentTemplates $templates, TeacherServices $services): View
    {
        $request->validate(['kind' => ['sometimes', 'string', Rule::in(DocumentTemplates::KINDS)]]);
        $kind = $request->input('kind', 'cv');
        $items = $templates->catalog($kind)->reverse();
        $plans = Plan::orderBy('name')->pluck('name', 'id');
        $rule = $services->rules->get($kind);

        return view('tools.templates', compact('kind', 'items', 'plans', 'rule'));
    }

    public function form(DocumentTemplates $templates, TeacherServices $services, string $kind, ?int $template = null): View
    {
        $row = null;
        if ($template !== null) {
            $row = DB::table('document_templates')->where('kind', $kind)->find($template);
            abort_unless($row, 404);
        }
        $plans = Plan::orderBy('name')->get(['id', 'name', 'is_active']);
        $selected = $row ? DB::table('document_template_plans')->where('template_id', $row->id)->pluck('plan_id')->all() : [];
        $design = $row ? DocumentTemplates::design($row) : DocumentTemplates::original('modern');
        $sample = $templates->sample($kind, $design);
        $rule = $services->rules->get($kind);

        return view('tools.template-form', compact('kind', 'row', 'plans', 'selected', 'design', 'sample', 'rule'));
    }

    public function save(DocumentTemplateRequest $request, string $kind, ?int $template = null): RedirectResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($request, $kind, $template, $data): void {
            $values = $request->safe()->only(['name', 'layout', 'accent', 'decoration', 'font', 'heading', 'footer', 'audience', 'enabled'])
                + ['heading' => null, 'footer' => null, 'updated_at' => now()];
            if ($template !== null) {
                $this->updateVersion($kind, $template, $request->integer('revision'), $values);
                $id = $template;
                DB::table('document_template_plans')->where('template_id', $id)->delete();
            } else {
                $id = DB::table('document_templates')->insertGetId($values + ['kind' => $kind, 'code' => 'tpl-'.Str::ulid(), 'created_at' => now()]);
            }
            if ($data['audience'] === 'plans') {
                DB::table('document_template_plans')->insert(array_map(fn (int $plan): array => ['template_id' => $id, 'plan_id' => $plan], $data['plans']));
            }
            $this->record($request, ($template ? 'تعديل' : 'إضافة').' قالب '.$data['name']);
        });

        return to_route('templates.index', ['kind' => $kind])->with('success', 'حُفظ القالب دون تغيير المستندات السابقة.');
    }

    public function toggle(Request $request, string $kind, int $template): RedirectResponse
    {
        $request->validate(['revision' => 'required|integer|min:1', 'enabled' => 'required|boolean']);
        DB::transaction(function () use ($request, $kind, $template): void {
            $enabled = $request->boolean('enabled');
            $this->updateVersion($kind, $template, $request->integer('revision'), ['enabled' => $enabled, 'updated_at' => now()]);
            $this->record($request, ($enabled ? 'تفعيل' : 'إيقاف').' القالب رقم '.$template);
        });

        return to_route('templates.index', ['kind' => $kind])->with('success', 'تم تحديث حالة القالب.');
    }

    private function updateVersion(string $kind, int $id, int $revision, array $values): void
    {
        $query = DB::table('document_templates')->where('kind', $kind)->where('id', $id);
        $row = $query->lockForUpdate()->first();
        abort_unless($row, 404);
        if ($row->revision !== $revision) {
            throw ValidationException::withMessages(['revision' => 'تغيّر القالب منذ فتحه. أعد تحميل الصفحة وراجع آخر تعديل.']);
        }
        $query->update($values + ['revision' => $revision + 1]);
    }

    private function record(Request $request, string $action): void
    {
        DB::table('account_events')->insert(['actor_id' => $request->user()->id, 'user_id' => $request->user()->id, 'action' => $action]);
    }
}

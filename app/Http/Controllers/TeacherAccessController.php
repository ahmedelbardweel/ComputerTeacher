<?php

namespace App\Http\Controllers;

use App\Models\CourseOffering;
use App\Models\User;
use App\Role;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class TeacherAccessController extends Controller
{
    public function index(User $user): View
    {
        abort_unless($user->role === Role::Teacher, 404);
        $offerings = CourseOffering::with(['course.grade.stage', 'term.academicYear'])
            ->withExists(['teachers as granted' => fn ($query) => $query->whereKey($user->id)])
            ->orderByDesc('granted')->latest('id')->paginate(20);

        return view('users.access', compact('offerings', 'user'));
    }

    public function update(Request $request, User $user, CourseOffering $offering): RedirectResponse
    {
        $grant = $request->isMethod('post');
        DB::transaction(function () use ($request, $user, $offering, $grant): void {
            $teacher = User::where('role', Role::Teacher)->lockForUpdate()->findOrFail($user->id);
            $row = CourseOffering::lockForUpdate()->findOrFail($offering->id);
            $changed = $grant
                ? $teacher->offerings()->syncWithoutDetaching([$row->id])['attached']
                : $teacher->offerings()->detach($row->id);
            if ($changed) {
                DB::table('account_events')->insert([
                    'actor_id' => $request->user()->id,
                    'user_id' => $teacher->id,
                    'action' => ($grant ? 'تفعيل' : 'إلغاء تفعيل').' المقرر #'.$row->course_id.' للفصل #'.$row->term_id,
                ]);
            }
        });

        return back()->with('success', $grant ? 'تم تفعيل المقرر للمعلم.' : 'تم إلغاء التفعيل.');
    }
}

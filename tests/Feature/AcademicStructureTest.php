<?php

namespace Tests\Feature;

use App\AcademicSection;
use App\Models\AcademicYear;
use App\Models\Course;
use App\Models\Grade;
use App\Models\Stage;
use App\Models\Term;
use App\Models\User;
use App\Role;
use Database\Seeders\AcademicStructureSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AcademicStructureTest extends TestCase
{
    use RefreshDatabase;

    private const ROOT = '/admin/academics';

    private function signIn(Role $role = Role::Admin): void
    {
        $this->actingAs(User::factory()->create(['role' => $role]));
    }

    public function test_guests_and_teachers_are_denied_and_unknown_sections_are_not_resolved(): void
    {
        $this->get(self::ROOT.'/years')->assertRedirect('/login');
        $this->signIn(Role::Teacher);
        $this->get('/account')->assertDontSee('الهيكل الدراسي');
        foreach (AcademicSection::cases() as $section) {
            $url = self::ROOT.'/'.$section->value;
            $this->get($url)->assertForbidden();
            $this->post($url, [])->assertForbidden();
            $this->put($url.'/1', [])->assertForbidden();
            $this->delete($url.'/1')->assertForbidden();
        }
        $this->signIn();
        $this->get(self::ROOT.'/users')->assertNotFound();
        $this->get(self::ROOT.'/courses/999/edit')->assertNotFound();
    }

    public function test_empty_sections_and_forms_are_available_to_owner(): void
    {
        $this->signIn(Role::Owner);
        $this->get('/admin')->assertOk()->assertSee('هيكلة الدراسة والمراحل التعليمية');
        $this->get(self::ROOT)->assertRedirect(self::ROOT.'/years');
        foreach (AcademicSection::cases() as $section) {
            $this->get(self::ROOT.'/'.$section->value)->assertOk()->assertSee($section->title());
            $this->get(self::ROOT.'/'.$section->value.'/create')->assertOk();
        }
        $this->post(self::ROOT.'/stages', ['name' => 'الابتدائية', 'is_active' => 1])->assertRedirect(self::ROOT.'/stages');
    }

    public function test_admin_can_create_both_branches_and_offer_one_course_in_multiple_terms(): void
    {
        $this->signIn();
        $base = self::ROOT;
        $this->post($base.'/years', ['name' => '1448', 'starts_on' => '2026-08-01', 'ends_on' => '2027-07-31', 'is_active' => 1])->assertRedirect($base.'/years');
        $year = AcademicYear::sole();
        $this->post($base.'/terms', ['name' => 'الأول', 'starts_on' => '2026-08-01', 'ends_on' => '2026-12-31', 'academic_year_id' => $year->id, 'is_active' => 1])->assertRedirect($base.'/terms');
        $term = Term::sole();
        $second = Term::factory()->for($year)->create(['starts_on' => '2027-01-01', 'ends_on' => '2027-06-30']);
        $this->post($base.'/stages', ['name' => 'المرحلة الثانوية', 'is_active' => 1])->assertRedirect($base.'/stages');
        $stage = Stage::sole();
        $this->post($base.'/grades', ['name' => 'الصف الأول', 'stage_id' => $stage->id, 'is_active' => 1])->assertRedirect($base.'/grades');
        $grade = Grade::sole();
        $data = ['name' => 'تقنية رقمية', 'grade_id' => $grade->id, 'terms' => [$term->id, $second->id], 'is_active' => 1];
        $this->post($base.'/courses', $data)->assertRedirect($base.'/courses');
        $course = Course::sole();
        $this->assertDatabaseCount('course_offerings', 2);
        foreach (['years' => $year, 'terms' => $term, 'stages' => $stage, 'grades' => $grade, 'courses' => $course] as $section => $item) {
            $this->get($base.'/'.$section)->assertOk()->assertSee($item->name);
            $this->get($base.'/'.$section.'/create')->assertOk();
            $this->get($base.'/'.$section.'/'.$item->id.'/edit')->assertOk()->assertSee($item->name);
        }
        $this->get($base.'/courses?term='.$term->id)->assertSee('الصف الأول')->assertSee('المرحلة الثانوية')->assertSee('تقنية رقمية');
        $this->put($base.'/courses/'.$course->id, [...$data, 'terms' => [$second->id], 'is_active' => 0])->assertRedirect($base.'/courses');
        $this->assertDatabaseCount('course_offerings', 1);
        $this->assertDatabaseHas('course_offerings', ['term_id' => $second->id, 'course_id' => $course->id]);
        $this->get($base.'/courses?term='.$term->id)->assertDontSee('تقنية رقمية');
        $this->get($base.'/courses?status=active')->assertDontSee('تقنية رقمية');
        $this->get($base.'/courses?status=inactive&parent='.$grade->id.'&q='.urlencode('رقمية'))->assertSee('تقنية رقمية');
        $this->put($base.'/courses/'.$course->id, [...$data, 'terms' => [999]])->assertSessionHasErrors('terms.0');
        $this->assertDatabaseCount('course_offerings', 1);
        unset($data['terms']);
        $this->put($base.'/courses/'.$course->id, $data)->assertRedirect($base.'/courses');
        $this->assertDatabaseCount('course_offerings', 0);
    }

    public function test_dates_and_names_are_validated_within_their_parent(): void
    {
        $this->signIn();
        $base = self::ROOT;
        $year = AcademicYear::factory()->create();
        $term = Term::factory()->for($year)->create();
        $data = ['name' => $term->name, 'academic_year_id' => $year->id, 'starts_on' => $term->starts_on, 'ends_on' => $term->ends_on, 'is_active' => 1];
        $this->post($base.'/terms', $data)->assertSessionHasErrors('name');
        $this->put($base.'/terms/'.$term->id, $data)->assertRedirect($base.'/terms');
        $this->post($base.'/terms', [...$data, 'academic_year_id' => AcademicYear::factory()->create()->id])->assertRedirect($base.'/terms');
        $this->post($base.'/terms', [...$data, 'name' => 'اختبار', 'starts_on' => '2026-01-01'])->assertSessionHasErrors('starts_on');
        $this->post($base.'/terms', [...$data, 'name' => 'اختبار', 'ends_on' => '2026-01-01'])->assertSessionHasErrors('ends_on');
        $this->put($base.'/years/'.$year->id, ['name' => $year->name, 'starts_on' => '2026-09-01', 'ends_on' => '2027-07-31', 'is_active' => 1])->assertSessionHasErrors('ends_on');
        $this->assertSame('2026-08-01', $year->refresh()->starts_on);
        $this->post($base.'/grades', ['name' => 'الأول', 'stage_id' => 999, 'is_active' => 1])->assertSessionHasErrors('stage_id');
    }

    public function test_related_rows_are_protected_until_unlinked(): void
    {
        $this->signIn();
        $this->seed(AcademicStructureSeeder::class);
        $course = Course::sole();
        $records = ['courses' => $course, 'grades' => Grade::sole(), 'stages' => Stage::sole(), 'terms' => Term::sole(), 'years' => AcademicYear::sole()];
        foreach ($records as $section => $item) {
            $this->delete(self::ROOT.'/'.$section.'/'.$item->id)->assertSessionHasErrors('record');
            $this->assertModelExists($item);
        }
        $course->terms()->detach();
        foreach ($records as $section => $item) {
            $this->delete(self::ROOT.'/'.$section.'/'.$item->id)->assertRedirect(self::ROOT.'/'.$section);
            $this->assertModelMissing($item);
        }
    }
}

<?php

namespace Tests\Feature;

use App\Models\Testimonial;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TestimonialsTest extends TestCase
{
    use RefreshDatabase;

    public function test_teacher_submits_review_and_admin_approves_and_publishes_it(): void
    {
        $owner = User::factory()->create(['role' => Role::Owner]);
        $admin = User::factory()->create(['role' => Role::Admin]);
        $teacher = User::factory()->create(['role' => Role::Teacher, 'name' => 'أحمد الحربي']);

        // Teacher cannot access admin reviews panel
        $this->actingAs($teacher)->get('/admin/reviews')->assertForbidden();

        // Teacher submits a review (pending approval initially)
        $this->actingAs($teacher)->post('/teacher/reviews', [
            'author_role' => 'معلم تقنية رقمية',
            'rating' => 5,
            'body' => 'منصة ممتازة ومنظمة جدًا ساعدتني في كل دروس الفصل.',
        ])->assertRedirect('/teacher/reviews');

        $review = Testimonial::firstOrFail();
        $this->assertFalse($review->is_approved);
        $this->assertSame('أحمد الحربي', $review->author_name);

        // Not yet visible on public home page before approval
        auth()->logout();
        $this->get('/')->assertOk()->assertDontSee('منصة ممتازة ومنظمة جدًا');

        // Admin approves the review
        $this->actingAs($admin)->get('/admin/reviews')->assertOk()->assertSee('أحمد الحربي');
        $this->put('/admin/reviews/'.$review->id.'/toggle')->assertRedirect();
        $this->assertTrue($review->refresh()->is_approved);

        // Now visible on both teacher reviews page and public landing page
        $this->actingAs($teacher)->get('/teacher/reviews')->assertOk()
            ->assertSee('منصة ممتازة ومنظمة جدًا');

        auth()->logout();
        $this->get('/')->assertOk()
            ->assertSee('آراء العملاء')
            ->assertSee('أحمد الحربي')
            ->assertSee('منصة ممتازة ومنظمة جدًا');

        // Admin can also add, edit, and delete reviews directly
        $this->actingAs($owner)->post('/admin/reviews', [
            'author_name' => 'أ. سارة العتيبي',
            'author_role' => 'معلمة مهارات رقمية',
            'rating' => 5,
            'body' => 'العروض وأوراق العمل رائعة ومرتبة.',
            'is_approved' => 1,
            'is_featured' => 1,
        ])->assertRedirect('/admin/reviews');

        $created = Testimonial::where('author_name', 'أ. سارة العتيبي')->firstOrFail();
        $this->assertTrue($created->is_approved);
        $this->assertTrue($created->is_featured);

        $this->delete('/admin/reviews/'.$created->id)->assertRedirect('/admin/reviews');
        $this->assertDatabaseMissing('testimonials', ['id' => $created->id]);
    }
}

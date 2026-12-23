<?php

namespace Tests\Feature;

use App\Models\NewsCategory;
use App\Models\NewsPost;
use App\Models\User;
use App\Role;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SiteNewsTest extends TestCase
{
    use RefreshDatabase;

    public function test_content_staff_can_manage_news_categories_and_posts(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create(['role' => Role::Admin]);
        $teacher = User::factory()->create(['role' => Role::Teacher]);

        $this->actingAs($teacher)->get('/admin/news')->assertForbidden();
        $this->actingAs($teacher)->get('/admin/news/categories')->assertForbidden();

        // Create category
        $this->actingAs($admin)->post('/admin/news/categories', [
            'name' => 'تحديثات المقررات',
            'position' => 1,
            'is_active' => 1,
        ])->assertRedirect('/admin/news/categories');

        $category = NewsCategory::firstOrFail();
        $this->assertSame('تحديثات المقررات', $category->name);

        // Update category
        $this->put('/admin/news/categories/'.$category->id, [
            'name' => 'أخبار المقررات',
            'position' => 2,
            'is_active' => 1,
        ])->assertRedirect('/admin/news/categories');
        $this->assertSame('أخبار المقررات', $category->refresh()->name);

        // Create published post with cover & draft post
        $cover = UploadedFile::fake()->image('cover.png', 400, 200);
        $this->post('/admin/news', [
            'title' => 'إطلاق عروض الفصل الأول',
            'news_category_id' => $category->id,
            'excerpt' => 'ملخص سريع لتحديثات المقررات.',
            'body' => 'تفاصيل كاملة عن العروض والاختبارات الجديدة.',
            'cover' => $cover,
            'is_published' => 1,
            'is_pinned' => 1,
        ])->assertRedirect('/admin/news');

        $published = NewsPost::where('title', 'إطلاق عروض الفصل الأول')->firstOrFail();
        $this->assertNotNull($published->cover_path);
        Storage::disk('local')->assertExists($published->cover_path);

        $this->post('/admin/news', [
            'title' => 'مسودة خبر داخلي',
            'body' => 'محتوى غير منشور بعد.',
        ])->assertRedirect('/admin/news');
        $draft = NewsPost::where('title', 'مسودة خبر داخلي')->firstOrFail();
        $this->assertFalse($draft->is_published);

        // Admin index shows both
        $this->get('/admin/news')->assertOk()
            ->assertSee('إطلاق عروض الفصل الأول')
            ->assertSee('مسودة خبر داخلي')
            ->assertSee('أخبار المقررات');

        // Teacher sees only published news & can read full post and load cover
        $this->actingAs($teacher)->get('/teacher/news')->assertOk()
            ->assertSee('إطلاق عروض الفصل الأول')
            ->assertDontSee('مسودة خبر داخلي');

        $this->get('/teacher/news/'.$published->id)->assertOk()
            ->assertSee('تفاصيل كاملة عن العروض والاختبارات الجديدة.');
        $this->get('/news/'.$published->id.'/cover')->assertOk();
        $this->get('/teacher/news/'.$draft->id)->assertNotFound();

        // Admin deletes post and category cleanly
        $this->actingAs($admin)->delete('/admin/news/'.$published->id)->assertRedirect('/admin/news');
        $this->assertDatabaseMissing('news_posts', ['id' => $published->id]);

        $this->delete('/admin/news/categories/'.$category->id)->assertRedirect('/admin/news/categories');
        $this->assertDatabaseMissing('news_categories', ['id' => $category->id]);
    }
}

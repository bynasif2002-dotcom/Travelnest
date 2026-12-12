<?php

namespace Tests\Feature;

use App\Models\HomeContent;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AdminCmsWorkflowTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_and_update_home_content_for_the_first_time(): void
    {
        $this->actingAs(User::factory()->create([
            'role' => 'admin',
            'is_admin' => true,
        ]));

        $this->put(route('admin.home-content.update'), [
            'hero_badge' => 'Discover',
            'hero_title' => 'First CMS title',
            'hero_subtitle' => 'First CMS subtitle',
            'hero_image_url' => 'https://example.test/hero.jpg',
            'hero_cta_text' => 'Explore',
            'hero_cta_url' => '/packages',
        ])->assertRedirect(route('admin.home-content.edit'))
            ->assertSessionHas('success');

        $this->assertDatabaseHas('home_contents', [
            'hero_title' => 'First CMS title',
            'hero_subtitle' => 'First CMS subtitle',
            'hero_image_url' => 'https://example.test/hero.jpg',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('First CMS title')
            ->assertSee('First CMS subtitle');

        $this->put(route('admin.home-content.update'), [
            'hero_badge' => 'Updated',
            'hero_title' => 'Updated CMS title',
            'hero_subtitle' => 'Updated CMS subtitle',
            'hero_image_url' => 'https://example.test/updated-hero.jpg',
            'hero_cta_text' => 'View packages',
            'hero_cta_url' => '/packages',
        ])->assertRedirect(route('admin.home-content.edit'))
            ->assertSessionHas('success');

        $this->assertSame(1, HomeContent::query()->count());
        $this->assertDatabaseHas('home_contents', [
            'hero_title' => 'Updated CMS title',
            'hero_subtitle' => 'Updated CMS subtitle',
            'hero_image_url' => 'https://example.test/updated-hero.jpg',
        ]);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('Updated CMS title')
            ->assertDontSee('First CMS title');
    }
}

<?php

namespace Tests\Feature;

use App\Models\Post;
use App\Support\Media;
use Tests\TestCase;

class MediaUrlTest extends TestCase
{
    public function test_admin_uses_the_bundled_copy_of_website_images(): void
    {
        $bundled = '/images/blog/lfp-battery-12v-100ah.webp';
        $this->assertFileExists(public_path(Media::BUNDLE_DIR.$bundled), 'Run: php artisan website:bundle-images');

        $this->assertSame(asset('website'.$bundled), Media::forAdmin($bundled));
        $this->assertSame(asset('website'.$bundled), (new Post(['image' => $bundled]))->imageUrl());
    }

    public function test_unbundled_website_images_fall_back_to_the_website(): void
    {
        config(['thor.frontend_url' => 'https://www.example.com']);

        $this->assertSame('https://www.example.com/images/new-photo.webp', Media::forAdmin('/images/new-photo.webp'));
    }

    public function test_the_website_still_gets_relative_paths(): void
    {
        $this->assertSame('/images/blog/lfp-battery-12v-100ah.webp', Media::forWebsite('/images/blog/lfp-battery-12v-100ah.webp'));
    }
}

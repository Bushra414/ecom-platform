<?php

namespace Tests\Feature\Store;

use App\Services\ProductImageResolver;
use Tests\TestCase;

class ProductImageResolverTest extends TestCase
{
    public function test_resolves_null_as_fallback(): void
    {
        $url = ProductImageResolver::resolve(null);
        $this->assertNotEmpty($url);
        $this->assertStringContainsString('shaabyati-logo.svg', $url);
    }

    public function test_resolves_absolute_http_urls_directly(): void
    {
        $input = 'https://example.com/images/product.jpg';
        $url = ProductImageResolver::resolve($input);
        $this->assertEquals($input, $url);
    }

    public function test_resolves_storage_prefix_correctly(): void
    {
        $input = 'storage/listings/product-1.jpg';
        $url = ProductImageResolver::resolve($input);
        $this->assertStringContainsString('storage/listings/product-1.jpg', $url);
    }

    public function test_unwraps_storage_url_wrapping_absolute_url(): void
    {
        $input = 'storage/https://images.unsplash.com/photo-1234';
        $url = ProductImageResolver::resolve($input);
        $this->assertEquals('https://images.unsplash.com/photo-1234', $url);

        $inputWithSlash = '/storage/https://images.unsplash.com/photo-1234';
        $urlWithSlash = ProductImageResolver::resolve($inputWithSlash);
        $this->assertEquals('https://images.unsplash.com/photo-1234', $urlWithSlash);
    }
}

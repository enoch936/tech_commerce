<?php

namespace Tests\Feature;

use App\Exceptions\ImageProcessingUnavailableException;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class ImageProcessingAvailabilityTest extends TestCase
{
    public function test_missing_image_processing_support_is_a_friendly_web_error(): void
    {
        Route::middleware('web')->get('/_test/image-processing-unavailable', function () {
            throw new ImageProcessingUnavailableException;
        });

        $this->from('/admin/products/1/edit')
            ->get('/_test/image-processing-unavailable')
            ->assertRedirect('/admin/products/1/edit')
            ->assertSessionHas('error', ImageProcessingUnavailableException::MESSAGE);
    }

    public function test_missing_image_processing_support_returns_service_unavailable_for_json(): void
    {
        Route::middleware('web')->get('/_test/image-processing-unavailable-json', function () {
            throw new ImageProcessingUnavailableException;
        });

        $this->getJson('/_test/image-processing-unavailable-json')
            ->assertServiceUnavailable()
            ->assertJsonPath('error', 'image_processing_unavailable');
    }
}

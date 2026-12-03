<?php
namespace App\Http\Controllers;

use App\Models\HomepageCarouselCard;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\Response;

class HomepageCarouselImageController extends Controller
{
    public function show(HomepageCarouselCard $card, string $kind)
    {
        abort_unless($card->is_active, 404);
        $path = $kind === 'mobile' ? $card->mobile_image_path : $card->image_path;
        abort_unless($path && str_starts_with($path, 'homepage-carousel/'), 404);
        $disk = Storage::disk(config('filesystems.homepage_carousel_disk', 'public'));
        abort_unless($disk->exists($path), 404);
        return $disk->response($path, null, [
            'Cache-Control' => 'public, max-age=300',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}

<?php
namespace App\Http\Controllers;

use App\Models\Webinar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class WebinarController extends Controller
{
    private function disk(): string
    {
        return config('filesystems.webinars_disk', config('filesystems.default', 'private'));
    }

    public function index()
    {
        $webinars = Webinar::published()->orderByDesc('starts_at')->orderByDesc('id')->paginate(12);
        return view('webinars.index', compact('webinars'));
    }

    public function show(Webinar $webinar)
    {
        abort_unless($webinar->status === 'published', 404);
        return view('webinars.show', compact('webinar'));
    }

    public function flyer(Webinar $webinar)
    {
        abort_unless($webinar->status === 'published' && $webinar->flyer_path, 404);
        $disk = Storage::disk($this->disk());
        abort_unless($disk->exists($webinar->flyer_path), 404);
        return $disk->response($webinar->flyer_path, null, ['Cache-Control'=>'public, max-age=3600']);
    }

    public function recording(Webinar $webinar)
    {
        abort_unless($webinar->status === 'published' && $webinar->video_path, 404);
        $disk = Storage::disk($this->disk());
        abort_unless($disk->exists($webinar->video_path), 404);
        return $disk->response($webinar->video_path, null, ['Content-Disposition'=>'inline']);
    }
}

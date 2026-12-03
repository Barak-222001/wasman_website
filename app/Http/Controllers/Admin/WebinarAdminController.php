<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Webinar;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class WebinarAdminController extends Controller
{
    private function disk(): string
    {
        return config('filesystems.webinars_disk', config('filesystems.default', 'private'));
    }

    public function index()
    {
        $webinars = Webinar::orderByDesc('created_at')->paginate(20);
        return view('admin.webinars.index', compact('webinars'));
    }

    private function rules(bool $creating): array
    {
        return [
            'title'=>[$creating?'required':'sometimes','string','max:255'],
            'summary'=>['nullable','string','max:5000'],
            'speaker'=>['nullable','string','max:255'],
            'starts_at'=>['nullable','date'],
            'status'=>['required',Rule::in(['draft','published'])],
            'is_featured'=>['nullable','boolean'],
            'flyer'=>[$creating?'required':'nullable','image','mimes:jpg,jpeg,png,webp','max:8192'],
            'video'=>['nullable','file','mimes:mp4,webm,mov','max:51200'],
            'video_url'=>['nullable','url','starts_with:https://','max:2048'],
            'join_url'=>['nullable','url','starts_with:https://','max:2048'],
            'remove_video'=>['nullable','boolean'],
        ];
    }

    private function uniqueSlug(string $title, ?int $id = null): string
    {
        $base = Str::slug($title) ?: 'webinar';
        $slug = $base;
        $n = 2;
        while (Webinar::where('slug',$slug)->when($id, fn($q)=>$q->where('id','!=',$id))->exists()) {
            $slug = $base.'-'.$n++;
        }
        return $slug;
    }

    public function store(Request $request)
    {
        $v=$request->validate($this->rules(true), [
            'video.uploaded' => 'Video upload failed. Check PHP upload_max_filesize and post_max_size, or use an external video link for larger recordings.',
            'video.mimes' => 'Upload an MP4, WebM, or MOV recording, or use an external video link.',
            'video.max' => 'The video must not exceed 50 MB. Use an external video link for larger recordings.',
        ]);
        $disk=$this->disk(); $new=[];
        try {
            $new['flyer_path']=$request->file('flyer')->store('webinars/flyers',$disk);
            if (! $new['flyer_path']) { throw new \RuntimeException('Webinar flyer could not be stored.'); }
            if ($request->hasFile('video')) {
                $new['video_path']=$request->file('video')->store('webinars/videos',$disk);
                if (! $new['video_path']) { throw new \RuntimeException('Webinar video could not be stored.'); }
            }
            $featured=$request->boolean('is_featured') && $v['status'] === 'published';
            $created = Webinar::create(array_merge([
                'title'=>$v['title'], 'slug'=>$this->uniqueSlug($v['title']),
                'summary'=>$v['summary']??null,'speaker'=>$v['speaker']??null,
                'starts_at'=>$v['starts_at']??null,'status'=>$v['status'],
                'video_url'=>$v['video_url']??null,'join_url'=>$v['join_url']??null,
                'is_featured'=>$featured,'featured_at'=>$featured?now():null,
            ],$new));
            if ($featured) {
                Webinar::where('id', '!=', $created->id)->where('is_featured', true)
                    ->update(['is_featured' => false, 'featured_at' => null]);
            }
        } catch (\Throwable $e) {
            foreach ($new as $path) Storage::disk($disk)->delete($path);
            throw $e;
        }
        return back()->with('success','Webinar created.');
    }

    public function update(Request $request, Webinar $webinar)
    {
        $v=$request->validate($this->rules(false), [
            'video.uploaded' => 'Video upload failed. Check PHP upload_max_filesize and post_max_size, or use an external video link for larger recordings.',
            'video.mimes' => 'Upload an MP4, WebM, or MOV recording, or use an external video link.',
            'video.max' => 'The video must not exceed 50 MB. Use an external video link for larger recordings.',
        ]);
        $disk=$this->disk();$new=[]; $old=[];
        try {
            if ($request->hasFile('flyer')) {
                $new['flyer_path']=$request->file('flyer')->store('webinars/flyers',$disk);
            if (! $new['flyer_path']) { throw new \RuntimeException('Webinar flyer could not be stored.'); }
                if($webinar->flyer_path) $old[]=$webinar->flyer_path;
            }
            if ($request->hasFile('video')) {
                $new['video_path']=$request->file('video')->store('webinars/videos',$disk);
                if (! $new['video_path']) { throw new \RuntimeException('Webinar video could not be stored.'); }
                if($webinar->video_path) $old[]=$webinar->video_path;
            } elseif ($request->boolean('remove_video')) {
                $new['video_path']=null;
                if($webinar->video_path) $old[]=$webinar->video_path;
            }
            $featured=$request->boolean('is_featured') && $v['status'] === 'published';
            $update=[
                'title'=>$v['title']??$webinar->title,
                'summary'=>$v['summary']??null,'speaker'=>$v['speaker']??null,
                'starts_at'=>$v['starts_at']??null,'status'=>$v['status'],
                'is_featured'=>$featured,
                'featured_at'=>$featured?($webinar->featured_at??now()):null,
                'video_url'=>$v['video_url']??null, 'join_url'=>$v['join_url']??null,
            ];
            if (($v['title']??$webinar->title)!==$webinar->title) {
                $update['slug']=$this->uniqueSlug($v['title'],$webinar->id);
            }
            $webinar->update(array_merge($update,$new));
            if ($featured) {
                Webinar::where('id', '!=', $webinar->id)->where('is_featured', true)
                    ->update(['is_featured' => false, 'featured_at' => null]);
            }
            foreach($old as $path) Storage::disk($disk)->delete($path);
        } catch (\Throwable $e) {
            foreach($new as $path) if($path) Storage::disk($disk)->delete($path);
            throw $e;
        }
        return back()->with('success','Webinar updated.');
    }

    public function destroy(Webinar $webinar)
    {
        $paths=array_filter([$webinar->flyer_path,$webinar->video_path]);
        $webinar->delete();
        if ($paths) Storage::disk($this->disk())->delete($paths);
        return back()->with('success','Webinar deleted.');
    }
}

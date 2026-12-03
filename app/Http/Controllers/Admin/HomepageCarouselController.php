<?php
namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\HomepageCarouselCard;
use App\Models\HomepageCarouselCardVersion;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class HomepageCarouselController extends Controller
{
    private function disk(): string
    {
        return config('filesystems.homepage_carousel_disk', 'public');
    }

    public function index()
    {
        return view('admin.homepage-carousel.index', [
            'cards' => HomepageCarouselCard::with(['versions' => fn($q) => $q->orderByDesc('id')])->orderBy('display_order')->orderBy('id')->get(),
        ]);
    }

    private const VERSION_FIELDS = [
        'kicker','title','description','image_path','mobile_image_path','image_alt',
        'link_url','link_label','link_new_tab','overlay_position','is_logo_card','is_active',
    ];

    private function snapshot(HomepageCarouselCard $card): array
    {
        return $card->only(self::VERSION_FIELDS);
    }

    private function saveVersion(HomepageCarouselCard $card, string $kind): void
    {
        $card->versions()->create(['kind'=>$kind,'snapshot'=>$this->snapshot($card)]);
    }

    private function safeSnapshot(HomepageCarouselCard $card, array $snapshot): array
    {
        $data = array_intersect_key($snapshot, array_flip(self::VERSION_FIELDS));
        // Avoid restoring a file that no longer exists; static files are served from public/.
        $disk = Storage::disk($this->disk());
        foreach (['image_path','mobile_image_path'] as $field) {
            $path = $data[$field] ?? null;
            if ($path && str_starts_with($path, 'homepage-carousel/') && !$disk->exists($path)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'restore' => 'The saved '.($field === 'image_path' ? 'desktop' : 'mobile').' image is unavailable. No changes were made.',
                ]);
            }
        }
        if (empty($data['image_path'])) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'restore'=>'This version has no desktop image. No changes were made.',
            ]);
        }
        return $data;
    }

    public function restoreDefault(HomepageCarouselCard $card)
    {
        $default = $card->versions()->where('kind','default')->oldest('id')->firstOrFail();
        $values = $this->safeSnapshot($card, $default->snapshot);
        DB::transaction(function () use ($card,$values) {
            $this->saveVersion($card,'previous');
            $card->update($values);
        });
        return redirect()->route('admin.carousel.index')->with('status', 'Card '.$card->id.' restored to its saved default. Other cards were not changed.');
    }

    public function restoreVersion(HomepageCarouselCard $card, HomepageCarouselCardVersion $version)
    {
        abort_unless($version->homepage_carousel_card_id === $card->id && $version->kind === 'previous', 404);
        $values = $this->safeSnapshot($card, $version->snapshot);
        DB::transaction(function () use ($card,$values) {
            $this->saveVersion($card,'previous');
            $card->update($values);
        });
        return redirect()->route('admin.carousel.index')->with('status', 'Earlier version restored for Card '.$card->id.'. Other cards were not changed.');
    }

    private function rules(bool $creating): array
    {
        return [
            'kicker' => ['nullable','string','max:200'],
            'title' => ['nullable','string','max:255'],
            'description' => ['nullable','string','max:3000'],
            'image' => [$creating ? 'required' : 'nullable','image','mimes:jpg,jpeg,png,webp','max:8192'],
            'mobile_image' => ['nullable','image','mimes:jpg,jpeg,png,webp','max:8192'],
            'remove_mobile_image' => ['nullable','boolean'],
            'image_alt' => ['nullable','string','max:255'],
            'link_url' => ['nullable','url','max:1500', 'regex:/^https?:\/\//i'],
            'link_label' => ['nullable','string','max:120'],
            'link_new_tab' => ['nullable','boolean'],
            'overlay_position' => ['required', Rule::in(['left','right'])],
            'is_logo_card' => ['nullable','boolean'],
            'is_active' => ['nullable','boolean'],
        ];
    }

    private function fields(Request $request): array
    {
        return [
            'kicker' => $request->input('kicker'),
            'title' => $request->input('title'),
            'description' => $request->input('description'),
            'image_alt' => $request->input('image_alt'),
            'link_url' => $request->input('link_url'),
            'link_label' => $request->input('link_label'),
            'link_new_tab' => $request->boolean('link_new_tab'),
            'overlay_position' => $request->input('overlay_position','left'),
            'is_logo_card' => $request->boolean('is_logo_card'),
            'is_active' => $request->boolean('is_active'),
        ];
    }

    public function store(Request $request)
    {
        $request->validate($this->rules(true));
        $disk = $this->disk();
        $paths = [];
        try {
            $paths['image_path'] = $request->file('image')->store('homepage-carousel/desktop', $disk);
            if (!$paths['image_path']) throw new \RuntimeException('The image could not be stored.');
            if ($request->hasFile('mobile_image')) {
                $paths['mobile_image_path'] = $request->file('mobile_image')->store('homepage-carousel/mobile', $disk);
                if (!$paths['mobile_image_path']) throw new \RuntimeException('The mobile image could not be stored.');
            }
            DB::transaction(function () use ($request, $paths) {
                $card = HomepageCarouselCard::create(array_merge($this->fields($request), $paths, [
                    'display_order' => ((int) HomepageCarouselCard::max('display_order')) + 1,
                ]));
                $this->saveVersion($card,'default');
            });
        } catch (\Throwable $e) {
            foreach ($paths as $path) if ($path) Storage::disk($disk)->delete($path);
            report($e);
            return back()->withInput()->withErrors(['image'=>'Unable to save the card. Verify the upload size and storage configuration.']);
        }
        return redirect()->route('admin.carousel.index')->with('status','Carousel card added.');
    }

    public function update(Request $request, HomepageCarouselCard $card)
    {
        $request->validate($this->rules(false));
        $disk = $this->disk();
        $new = [];
        $old = [];
        try {
            foreach (['image' => 'image_path', 'mobile_image' => 'mobile_image_path'] as $input => $column) {
                if ($request->hasFile($input)) {
                    $new[$column] = $request->file($input)->store('homepage-carousel/'.($input === 'image' ? 'desktop' : 'mobile'), $disk);
                    if (!$new[$column]) throw new \RuntimeException('Image storage failed.');
                    // Keep the previous uploaded image for card version restoration.
                }
            }
            if ($request->boolean('remove_mobile_image') && !isset($new['mobile_image_path'])) {
                // Retain the previous image for version restoration.
                $new['mobile_image_path'] = null;
            }
            DB::transaction(function () use ($card,$request,$new) {
                $this->saveVersion($card,'previous');
                $card->update(array_merge($this->fields($request), $new));
            });
        } catch (\Throwable $e) {
            foreach ($new as $path) if ($path) Storage::disk($disk)->delete($path);
            report($e);
            return back()->withInput()->withErrors(['image'=>'Could not update this card. Your original images remain intact.']);
        }
        // Uploaded images retained in old versions remain available to restore.
        return redirect()->route('admin.carousel.index')->with('status','Card '.$card->id.' updated; other cards were not changed.');
    }

    public function move(HomepageCarouselCard $card, Request $request)
    {
        $data = $request->validate(['direction'=>['required', Rule::in(['up','down'])]]);
        $cards = HomepageCarouselCard::orderBy('display_order')->orderBy('id')->get();
        $index = $cards->search(fn($item) => $item->id === $card->id);
        $other = $data['direction'] === 'up' ? $index - 1 : $index + 1;
        if ($index !== false && $other >= 0 && $other < $cards->count()) {
            DB::transaction(function () use ($cards,$index,$other) {
                $a = $cards[$index]; $b = $cards[$other];
                $position = $a->display_order;
                $a->update(['display_order'=>$b->display_order]);
                $b->update(['display_order'=>$position]);
            });
        }
        return back()->with('status','Carousel order updated.');
    }

    public function destroy(HomepageCarouselCard $card)
    {
        // Delete uploaded files owned by this card, including those retained in history.
        // Static original assets (pics_vids/...) are never deleted.
        $paths = [$card->image_path, $card->mobile_image_path];
        foreach ($card->versions as $version) {
            $data = $version->snapshot;
            $paths[] = $data['image_path'] ?? null;
            $paths[] = $data['mobile_image_path'] ?? null;
        }
        $paths = array_values(array_unique(array_filter($paths,
            fn($path) => is_string($path) && str_starts_with($path, 'homepage-carousel/'))));
        DB::transaction(fn() => $card->delete());
        // Do not delete a file still referenced by another card or its history.
        foreach ($paths as $path) {
            $used = HomepageCarouselCard::where('image_path',$path)->orWhere('mobile_image_path',$path)->exists();
            if (!$used) Storage::disk($this->disk())->delete($path);
        }
        return redirect()->route('admin.carousel.index')->with('status','Selected carousel card and its history deleted.');
    }
}

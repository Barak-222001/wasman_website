<div class="cc-fields">
    <label>Small heading / kicker <input type="text" name="kicker" value="{{ old('kicker', $card?->kicker) }}" maxlength="200"></label>
    <label>Card title <input type="text" name="title" value="{{ old('title', $card?->title) }}" maxlength="255"></label>
    <label class="cc-span">Card description <textarea name="description" maxlength="3000">{{ old('description', $card?->description) }}</textarea></label>
    <label>Desktop image (JPG/PNG/WebP, up to 8 MB) <input type="file" name="image" accept="image/jpeg,image/png,image/webp" {{ $card ? '' : 'required' }}></label>
    <label>Optional mobile image <input type="file" name="mobile_image" accept="image/jpeg,image/png,image/webp"></label>
    <label class="cc-span">Image description for accessibility <input type="text" name="image_alt" value="{{ old('image_alt', $card?->image_alt) }}" maxlength="255"></label>
    <label>Optional card link (full HTTPS address) <input type="url" name="link_url" value="{{ old('link_url', $card?->link_url) }}" placeholder="https://wasman.org/..."></label>
    <label>Link button text <input type="text" name="link_label" value="{{ old('link_label', $card?->link_label) }}" placeholder="Learn more"></label>
    <label>Text position <select name="overlay_position"><option value="left" @selected(old('overlay_position',$card?->overlay_position ?? 'left') === 'left')>Left</option><option value="right" @selected(old('overlay_position',$card?->overlay_position) === 'right')>Right</option></select></label>
    <div><input type="hidden" name="is_active" value="0"><label class="cc-check"><input type="checkbox" name="is_active" value="1" @checked(old('is_active',$card?->is_active ?? true))> Display on homepage</label>
    <input type="hidden" name="is_logo_card" value="0"><label class="cc-check"><input type="checkbox" name="is_logo_card" value="1" @checked(old('is_logo_card',$card?->is_logo_card ?? false))> Logo/banner card (no text overlay, show full image)</label>
    <input type="hidden" name="link_new_tab" value="0"><label class="cc-check"><input type="checkbox" name="link_new_tab" value="1" @checked(old('link_new_tab',$card?->link_new_tab ?? false))> Open link in new tab</label>
    @if($card)<label class="cc-check"><input type="checkbox" name="remove_mobile_image" value="1"> Remove existing mobile-specific image</label>@endif</div>
</div>
@if($card)<p class="cc-grid-help">Leave image uploads blank to retain this card's current images. Editing this card does not change other cards.</p>@endif

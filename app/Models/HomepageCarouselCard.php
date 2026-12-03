<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class HomepageCarouselCard extends Model
{
    protected $fillable = [
        'kicker','title','description','image_path','mobile_image_path','image_alt',
        'link_url','link_label','link_new_tab','overlay_position','is_logo_card',
        'display_order','is_active'
    ];

    public function versions() { return $this->hasMany(HomepageCarouselCardVersion::class); }

    protected $casts = [
        'link_new_tab' => 'boolean',
        'is_logo_card' => 'boolean',
        'is_active' => 'boolean',
        'display_order' => 'integer',
    ];
}

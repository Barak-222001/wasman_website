<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;

class HomepageCarouselCardVersion extends Model
{
    protected $fillable = ['homepage_carousel_card_id','kind','snapshot'];
    protected $casts = ['snapshot'=>'array'];
    public function card() { return $this->belongsTo(HomepageCarouselCard::class, 'homepage_carousel_card_id'); }
}

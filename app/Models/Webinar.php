<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Builder;

class Webinar extends Model
{
    protected $fillable = [
        'title','slug','summary','speaker','starts_at','status','is_featured',
        'featured_at','flyer_path','video_path','video_url','join_url'
    ];

    protected $casts = ['starts_at'=>'datetime','is_featured'=>'boolean','featured_at'=>'datetime'];

    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    public function hasRecording(): bool
    {
        return (bool) ($this->video_path || $this->video_url);
    }
}

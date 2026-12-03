<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgeBiteCategory extends Model
{
    protected $fillable = ['name', 'slug', 'display_order'];

    public function bites()
    {
        return $this->hasMany(KnowledgeBite::class, 'category', 'name');
    }
}

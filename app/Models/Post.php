<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Post extends Model
{
    public function attachment()
    {
        return $this->hasOne(MessageAttachment::class);
    }

    public const CATEGORIES = ['Curhat', 'Bucin', 'Tanya Tugas', 'Random'];
    protected $guarded = ['id'];

    public function author()
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    public function likes()
    {
        return $this->hasMany(Reaction::class);
    }
}

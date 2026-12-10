<?php
namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AvatarExpression extends Model
{
    protected $guarded = ['id'];

    public function imageUrl(): ?string
    {
        return $this->image_path
            ? route('avatar.image', [$this, basename($this->image_path)])
            : null;
    }
}

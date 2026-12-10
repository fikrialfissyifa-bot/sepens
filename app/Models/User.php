<?php
namespace App\Models;

use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class User extends Authenticatable
{
    protected $attributes = ['status' => 'pending', 'is_admin' => false];
    protected $guarded = ['id'];
    protected $hidden = ['password', 'remember_token', 'real_name', 'ktm', 'email', 'nrp'];

    public function canParticipate(): bool
    {
        return $this->is_admin || $this->status === 'approved';
    }

    public function isApprovedMember(): bool
    {
        return !$this->is_admin && $this->status === 'approved';
    }

    public function needsWelcome(): bool
    {
        return $this->isApprovedMember() && $this->welcome_completed_at === null;
    }

    public function appreciationTag(): BelongsTo
    {
        return $this->belongsTo(AppreciationTag::class);
    }

    protected function casts(): array
    {
        return ['password' => 'hashed', 'is_admin' => 'boolean'];
    }
}

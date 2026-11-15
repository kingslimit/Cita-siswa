<?php

namespace App\Models;

use App\Models\Concerns\HasExpiry;
use App\Models\Concerns\HasVisibility;
use Illuminate\Database\Eloquent\Model;

class Competition extends Model
{
    use HasExpiry;
    use HasVisibility;

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'is_sample' => 'boolean',
            'is_visible' => 'boolean',
            'last_checked_at' => 'date',
            'ends_on' => 'date',
        ];
    }

    public function officialUrl(): ?string
    {
        return \App\Support\Url::official($this->website);
    }
}

<?php

namespace App\Models;

use App\Models\Concerns\HasExpiry;
use App\Models\Concerns\HasVisibility;
use App\Support\ScholarshipOptions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Scholarship extends Model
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

    /** @return list<string> Daftar jenjang, mis. ['S1', 'S2']. */
    public function levelTokens(): array
    {
        return ScholarshipOptions::levelTokens($this->level);
    }

    /** "S1, S2, S3" untuk ditampilkan, atau null kalau belum diisi. */
    public function levelLabel(): ?string
    {
        $tokens = $this->levelTokens();

        return $tokens === [] ? null : implode(', ', $tokens);
    }

    /**
     * Alumni yang pernah mendapat beasiswa ini (ditautkan admin).
     * Alumni yang disembunyikan otomatis tidak ikut (global scope HasVisibility).
     */
    public function alumni(): BelongsToMany
    {
        return $this->belongsToMany(MentorProfile::class, 'mentor_profile_scholarship')
            ->orderBy('mentor_profiles.nama');
    }

    /** Link resmi dengan skema http(s), atau null kalau belum diisi. */
    public function officialUrl(): ?string
    {
        return \App\Support\Url::official($this->website);
    }
}

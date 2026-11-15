<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Builder;

/**
 * Tanggal berakhir (kolom ends_on).
 *
 * - ends_on kosong            : tampil terus.
 * - ends_on >= hari ini (WIB) : tampil. Berlaku sampai akhir hari itu.
 * - ends_on < hari ini (WIB)  : hilang dari halaman siswa (daftar, Beranda, detail jadi 404).
 *
 * Datanya TIDAK dihapus. Seperti HasVisibility, ini global scope, jadi tempat yang harus
 * tetap melihat data berakhir (admin, Riwayat, pengajuan mentor) memakai withoutGlobalScopes().
 * Hari ini dihitung eksplisit di zona Asia/Jakarta, tidak bergantung pada APP_TIMEZONE.
 */
trait HasExpiry
{
    public const EXPIRY_TIMEZONE = 'Asia/Jakarta';

    private const MONTHS = ['Jan', 'Feb', 'Mar', 'Apr', 'Mei', 'Jun', 'Jul', 'Agu', 'Sep', 'Okt', 'Nov', 'Des'];

    protected static function bootHasExpiry(): void
    {
        static::addGlobalScope('not_expired', function (Builder $builder) {
            $column = $builder->getModel()->getTable().'.ends_on';

            $builder->where(function (Builder $w) use ($column) {
                $w->whereNull($column)->orWhere($column, '>=', static::todayInJakarta());
            });
        });
    }

    /** Tanggal hari ini (Y-m-d) menurut waktu Jakarta. */
    public static function todayInJakarta(): string
    {
        return now(self::EXPIRY_TIMEZONE)->toDateString();
    }

    /**
     * Hanya yang sudah berakhir. Dipakai bersama withoutGlobalScopes():
     * Model::withoutGlobalScopes()->expired()
     */
    public function scopeExpired(Builder $query): Builder
    {
        return $query->whereNotNull($this->getTable().'.ends_on')
            ->where($this->getTable().'.ends_on', '<', static::todayInJakarta());
    }

    public function isExpired(): bool
    {
        return $this->ends_on !== null
            && $this->ends_on->format('Y-m-d') < static::todayInJakarta();
    }

    /** "30 Nov 2026", atau null kalau tanggalnya kosong. */
    public function endsOnText(): ?string
    {
        if ($this->ends_on === null) {
            return null;
        }

        return $this->ends_on->format('j').' '.self::MONTHS[(int) $this->ends_on->format('n') - 1].' '.$this->ends_on->format('Y');
    }

    /** "Berakhir 30 Nov 2026", atau null kalau tanggalnya kosong. */
    public function endsLabel(): ?string
    {
        $text = $this->endsOnText();

        return $text === null ? null : 'Berakhir '.$text;
    }
}

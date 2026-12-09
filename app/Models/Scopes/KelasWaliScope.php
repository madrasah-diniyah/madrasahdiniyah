<?php

namespace App\Models\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;
use Illuminate\Support\Facades\Auth;

/**
 * Pembatasan data siswa per kelas di level query.
 *
 * Bila yang login adalah Wali Kelas, SEMUA query model Siswa (termasuk route-model
 * binding, relasi, whereHas, import/export) otomatis dibatasi ke satu kelas
 * (tingkat + rombel) yang ditugaskan kepadanya. Wali Kelas yang belum ditugaskan
 * ke kelas mana pun tidak mendapat data apa pun.
 *
 * Admin, proses konsol, dan seeder (tanpa user login) tidak dibatasi.
 */
class KelasWaliScope implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $user = Auth::user();

        if (! $user || ! method_exists($user, 'isWaliKelas') || ! $user->isWaliKelas()) {
            return;
        }

        $kelas = $user->kelasDitugaskan;

        if (! $kelas) {
            $builder->whereRaw('1 = 0');

            return;
        }

        $builder
            ->where($model->qualifyColumn('kelas'), $kelas->tingkat)
            ->where($model->qualifyColumn('rombel'), $kelas->rombel);
    }
}

<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class KbbMissingSchoolsSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();

        $schools = [
            [
                'npsn' => '20280027',
                'name' => 'MAN BANDUNG BARAT',
                'school_level' => 'sma',
                'school_status' => 'negeri',
                'province_id' => '32',
                'city_id' => '32.17',
                'address' => 'Jl. Raya Cililin Utara No. 03, Desa Cililin, Kec. Cililin',
                'dataset_year' => 2026,
                'source' => 'kemendikdasmen',
            ],
            [
                'npsn' => '20252563',
                'name' => 'SMKN 1 CIHAMPELAS',
                'school_level' => 'smk',
                'school_status' => 'negeri',
                'province_id' => '32',
                'city_id' => '32.17',
                'address' => 'Jl. Raya Sayuran No. 39, Desa Mekarmukti, Kec. Cihampelas',
                'dataset_year' => 2026,
                'source' => 'kemendikdasmen',
            ],
            [
                'npsn' => '20279928',
                'name' => 'SMKN 1 CIPEUNDEUY',
                'school_level' => 'smk',
                'school_status' => 'negeri',
                'province_id' => '32',
                'city_id' => '32.17',
                'address' => 'Jl. Cirata Margalaksana, Desa Margalaksana, Kec. Cipeundeuy',
                'dataset_year' => 2026,
                'source' => 'kemendikdasmen',
            ],
            [
                'npsn' => '69967710',
                'name' => 'SMKN 1 CIPONGKOR',
                'school_level' => 'smk',
                'school_status' => 'negeri',
                'province_id' => '32',
                'city_id' => '32.17',
                'address' => 'Jl. PLTA Saguling, Kp. Pasarlama, Desa Citalem, Kec. Cipongkor',
                'dataset_year' => 2026,
                'source' => 'kemendikdasmen',
            ],
            [
                'npsn' => '20206224',
                'name' => 'SMKN 4 PADALARANG',
                'school_level' => 'smk',
                'school_status' => 'negeri',
                'province_id' => '32',
                'city_id' => '32.17',
                'address' => 'Jl. Raya Padalarang No. 451, Desa Kertajaya, Kec. Padalarang',
                'dataset_year' => 2026,
                'source' => 'kemendikdasmen',
            ],
            [
                'npsn' => '20267759',
                'name' => 'SMKN PETERNAKAN LEMBANG',
                'school_level' => 'smk',
                'school_status' => 'negeri',
                'province_id' => '32',
                'city_id' => '32.17',
                'address' => 'Jl. Raya Tangkuban Perahu Km. 22, Cikole, Kec. Lembang',
                'dataset_year' => 2026,
                'source' => 'kemendikdasmen',
            ],
        ];

        foreach ($schools as $school) {
            DB::table('schools')->updateOrInsert(
                ['npsn' => $school['npsn']],
                $school + ['created_at' => $now, 'updated_at' => $now]
            );
        }
    }
}

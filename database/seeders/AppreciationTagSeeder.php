<?php
namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class AppreciationTagSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            1 => ['teduhkata', 'Untuk member yang kata-katanya membuat orang lain merasa didengar dan ditemani.'],
            2 => ['temansejalan', 'Untuk member yang ringan tangan membantu teman saat buntu soal tugas atau urusan kampus.'],
            3 => ['nyalasua', 'Untuk member yang membuka percakapan dan mengajak orang lain ikut berbagi cerita.'],
            4 => ['informan', 'Untuk member yang rajin membawa kabar berguna dari berbagai sudut kampus.'],
            5 => ['arunika', 'Untuk member yang kerap menyapa lebih dulu, menyambut pendatang baru, atau membalas menfess yang masih sepi.'],
            6 => ['selatawa', 'Untuk member yang menyelipkan humor dan membuat hari terasa lebih ringan.'],
            7 => ['amerta', 'Untuk member paling aktif yang rutin hadir, ikut berdiskusi, dan menghidupkan Sepens.'],
        ];

        $time = now();
        foreach ($defaults as $id => [$name, $description]) {
            DB::table('appreciation_tags')->insertOrIgnore([
                'id' => $id,
                'name' => $name,
                'description' => $description,
                'created_at' => $time,
                'updated_at' => $time,
            ]);
        }
    }
}

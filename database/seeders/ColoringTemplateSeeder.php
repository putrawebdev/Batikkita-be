<?php

namespace Database\Seeders;

use App\Models\ColoringTemplate;
use App\Models\Motif;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

class ColoringTemplateSeeder extends Seeder
{
    public function run(): void
    {
        $templates = [
            ['file' => 'kawung', 'motif' => 'batik-kawung', 'name' => 'Kawung Klasik',
             'description' => 'Pola elips simetris terinspirasi Kawung. Cocok untuk pemula.'],
            ['file' => 'parang', 'motif' => 'batik-parang', 'name' => 'Parang Diagonal',
             'description' => 'Pita diagonal dengan ornamen oval terinspirasi Parang.'],
            ['file' => 'truntum', 'motif' => 'batik-truntum', 'name' => 'Truntum Bintang',
             'description' => 'Bunga bintang bertebaran terinspirasi Truntum.'],
            ['file' => 'sidomukti', 'motif' => 'batik-sidomukti', 'name' => 'Sidomukti Sejahtera',
             'description' => 'Ornamen simetris yang terinspirasi Sidomukti, penuh harapan sejahtera.'],
            ['file' => 'sekar-jagad', 'motif' => 'batik-sekar-jagad', 'name' => 'Sekar Jagad Nusantara',
             'description' => 'Bidang mosaik beragam ornamen terinspirasi Sekar Jagad.'],
            ['file' => 'lasem', 'motif' => 'batik-lasem', 'name' => 'Lasem Pesisir',
             'description' => 'Pola flora pesisir bergaya Lasem dengan aksen merah khas.'],
        ];

        foreach ($templates as $t) {
            $source = database_path("seeders/assets/templates/{$t['file']}.svg");
            $path = "templates/{$t['file']}.svg";

            Storage::disk('public')->put($path, file_get_contents($source));

            ColoringTemplate::updateOrCreate(
                ['name' => $t['name']],
                [
                    'motif_id' => Motif::where('slug', $t['motif'])->value('id'),
                    'description' => $t['description'],
                    'category' => 'Geometris',
                    'svg_path' => $path,
                    'preview_image' => $path, // SVG yang sama dipakai sebagai pratinjau
                    'status' => 'published',
                ]
            );
        }
    }
}

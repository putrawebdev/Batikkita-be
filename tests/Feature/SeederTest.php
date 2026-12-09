<?php

namespace Tests\Feature;

use App\Models\ColoringTemplate;
use App\Models\LearningMaterial;
use App\Models\Motif;
use App\Models\Quiz;
use App\Models\Tutorial;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class SeederTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('public'); // jangan menulis ke storage asli saat tes
        $this->seed();
    }

    public function test_data_dasar_terisi(): void
    {
        $this->assertSame(6, Motif::published()->count());
        $this->assertSame(6, Motif::where('is_featured', true)->count());
        $this->assertSame(6, LearningMaterial::published()->count());
        $this->assertSame(5, Tutorial::published()->count());
        $this->assertSame(5, Quiz::published()->count());
        $this->assertSame(3, ColoringTemplate::published()->count());
        $this->assertSame('admin', User::where('email', 'admin@batikkita.test')->value('role'));
    }

    public function test_seeder_aman_dijalankan_dua_kali(): void
    {
        $this->seed();
        $this->assertSame(6, Motif::count());
        $this->assertSame(5, Quiz::count());
        $this->assertSame(2, User::count());
    }

    public function test_motif_seeder_tidak_mengganti_foto_utama_yang_sudah_diunggah(): void
    {
        $motif = Motif::where('slug', 'batik-kawung')->firstOrFail();
        $motif->images()->where('is_primary', true)->firstOrFail()
            ->update(['image_path' => 'motifs/uploaded-kawung.jpg']);

        $this->seed(MotifSeeder::class);

        $this->assertSame(
            'motifs/uploaded-kawung.jpg',
            $motif->fresh()->primaryImage->image_path
        );
    }

    public function test_setiap_soal_punya_tepat_satu_jawaban_benar(): void
    {
        foreach (Quiz::with('questions.options')->get() as $quiz) {
            $this->assertGreaterThanOrEqual(5, $quiz->questions->count(), $quiz->title);
            foreach ($quiz->questions as $question) {
                $this->assertCount(4, $question->options, $question->question);
                $this->assertSame(1, $question->options->where('is_correct', true)->count(), $question->question);
                $this->assertNotEmpty($question->explanation);
            }
        }
    }

    public function test_tutorial_punya_langkah_berurutan(): void
    {
        $tulis = Tutorial::where('slug', 'proses-membatik-tulis')->first();
        $this->assertSame([1, 2, 3, 4, 5], $tulis->steps->pluck('step_number')->all());
    }

    public function test_svg_template_valid_dan_id_region_unik(): void
    {
        foreach (ColoringTemplate::all() as $template) {
            Storage::disk('public')->assertExists($template->svg_path);
            $svg = Storage::disk('public')->get($template->svg_path);

            $dom = new \DOMDocument();
            $this->assertTrue($dom->loadXML($svg), "SVG tidak valid: {$template->name}");

            preg_match_all('/id="(region-\d+)"/', $svg, $m);
            $this->assertGreaterThan(30, count($m[1]));
            $this->assertSame(count($m[1]), count(array_unique($m[1])), "ID region ganda: {$template->name}");
        }
    }

    public function test_template_kawung_tidak_menghitung_area_geometri_yang_bertumpuk(): void
    {
        $dom = new \DOMDocument();
        $svg = file_get_contents(database_path('seeders/assets/templates/kawung.svg'));
        $this->assertTrue($dom->loadXML($svg));

        $geometries = [];
        foreach ($dom->getElementsByTagName('*') as $element) {
            if (! preg_match('/^region-\d+$/', $element->getAttribute('id'))) {
                continue;
            }

            $attributes = [];
            foreach ($element->attributes as $attribute) {
                if (! in_array($attribute->name, ['id', 'fill'], true)) {
                    $attributes[$attribute->name] = $attribute->value;
                }
            }
            ksort($attributes);

            $geometry = $element->localName . ':' . json_encode($attributes);
            $this->assertArrayNotHasKey($geometry, $geometries, 'Kawung memiliki area yang tertutup duplikat.');
            $geometries[$geometry] = true;
        }
    }

    public function test_template_terhubung_ke_motif_dan_materi_ke_motif(): void
    {
        $this->assertSame('Batik Kawung', ColoringTemplate::where('name', 'Kawung Klasik')->first()->motif->name);
        $this->assertGreaterThan(0, LearningMaterial::where('slug', 'sejarah-batik-di-indonesia')->first()->motifs->count());
    }
}

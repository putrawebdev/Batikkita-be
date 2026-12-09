<?php

namespace Tests\Feature;

use App\Models\Artwork;
use App\Models\ColoringTemplate;
use App\Models\LearningCategory;
use App\Models\LearningMaterial;
use App\Models\Motif;
use App\Models\Quiz;
use App\Models\QuizAttempt;
use App\Models\QuizCategory;
use App\Models\Tutorial;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ModelRelationsTest extends TestCase
{
    use RefreshDatabase;

    private function motif(array $extra = []): Motif
    {
        return Motif::create($extra + [
            'name' => 'Batik Kawung',
            'slug' => 'batik-kawung',
            'region' => 'Jawa Tengah',
            'category' => 'Batik Solo',
            'traditional_colors' => ['#4B2E1F', '#D5B184'],
            'status' => 'published',
        ]);
    }

    public function test_motif_punya_gambar_template_dan_scope_published(): void
    {
        $motif = $this->motif();
        $this->motif(['name' => 'Draft', 'slug' => 'draft', 'status' => 'draft']);

        $motif->images()->create(['image_path' => 'a.jpg', 'is_primary' => true, 'order' => 1]);
        $motif->coloringTemplates()->create(['name' => 'Kawung', 'svg_path' => 'k.svg']);

        $this->assertSame('a.jpg', $motif->fresh()->primaryImage->image_path);
        $this->assertCount(1, $motif->coloringTemplates);
        $this->assertSame(['#4B2E1F', '#D5B184'], $motif->fresh()->traditional_colors);
        $this->assertSame(1, Motif::published()->count());
    }

    public function test_gambar_kartu_memakai_gambar_pertama_jika_belum_ada_gambar_utama(): void
    {
        $motif = $this->motif();
        $first = $motif->images()->create(['image_path' => 'first.jpg', 'is_primary' => false, 'order' => 1]);
        $second = $motif->images()->create(['image_path' => 'second.jpg', 'is_primary' => false, 'order' => 2]);

        $this->assertSame($first->id, $motif->fresh()->primaryImage->id);

        $second->update(['is_primary' => true]);
        $this->assertSame($second->id, $motif->fresh()->primaryImage->id);
    }

    public function test_materi_berelasi_dengan_kategori_dan_motif(): void
    {
        $cat = LearningCategory::create(['name' => 'Sejarah Batik', 'slug' => 'sejarah-batik']);
        $material = LearningMaterial::create([
            'category_id' => $cat->id, 'title' => 'Sejarah', 'slug' => 'sejarah', 'content' => 'isi',
        ]);
        $material->motifs()->attach($this->motif());

        $this->assertSame('Sejarah Batik', $material->category->name);
        $this->assertCount(1, $material->motifs);
        $this->assertCount(1, $cat->materials);
    }

    public function test_tutorial_langkah_terurut(): void
    {
        $t = Tutorial::create([
            'title' => 'Batik Tulis', 'slug' => 'batik-tulis', 'category' => 'Batik Tulis',
            'tools' => ['Canting'], 'materials' => ['Malam'],
        ]);
        $t->steps()->create(['title' => 'B', 'description' => 'x', 'step_number' => 2]);
        $t->steps()->create(['title' => 'A', 'description' => 'x', 'step_number' => 1]);

        $this->assertSame(['A', 'B'], $t->steps->pluck('title')->all());
        $this->assertSame(['Canting'], $t->fresh()->tools);
    }

    public function test_quiz_attempt_punya_uuid_dan_jawaban(): void
    {
        $cat = QuizCategory::create(['name' => 'Sejarah', 'slug' => 'sejarah']);
        $quiz = Quiz::create(['category_id' => $cat->id, 'title' => 'Quiz 1', 'slug' => 'quiz-1']);
        $q = $quiz->questions()->create(['question' => 'Apa?', 'order' => 1]);
        $opt = $q->options()->create(['option_text' => 'A', 'is_correct' => true]);

        $attempt = QuizAttempt::create(['quiz_id' => $quiz->id, 'total_questions' => 1]);
        $attempt->answers()->create([
            'question_id' => $q->id, 'selected_option_id' => $opt->id, 'is_correct' => true,
        ]);

        $this->assertNotEmpty($attempt->uuid);
        $this->assertNull($attempt->user_id); // guest
        $this->assertTrue($attempt->answers->first()->selectedOption->is_correct);
    }

    public function test_artwork_model_dapat_dibuat_sebagai_karya_privat(): void
    {
        $tpl = ColoringTemplate::create(['name' => 'T', 'svg_path' => 't.svg']);
        Artwork::create(['template_id' => $tpl->id, 'title' => 'Privat', 'coloring_data' => ['region-1' => '#fff']]);
    }
}

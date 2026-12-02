<?php
namespace Tests\Feature;
use App\Services\NLP\TextProcessor;
use Database\Seeders\NlpSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
class NlpProcessorTest extends TestCase {
 use RefreshDatabase;
 public function test_example_and_negation(): void {$this->seed(NlpSeeder::class);$p=app(TextProcessor::class);$r=$p->process('Como faço pra cadastar um imóvel novo?');$this->assertSame('cadastrar imovel novo',$r['terms']);$this->assertSame('cadastrar imovel',$r['intent']);$this->assertNull($p->process('Não cadastrar imóvel')['intent']);}
}

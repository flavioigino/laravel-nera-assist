<?php

namespace Tests\Unit;

use App\Services\Search\EditDistance;
use PHPUnit\Framework\TestCase;

class EditDistanceTest extends TestCase
{
    public function test_distances(): void
    {
        $this->assertSame(0, EditDistance::osa('cadastrar', 'cadastrar'));
        $this->assertSame(1, EditDistance::osa('cadsatrar', 'cadastrar')); // transposição
        $this->assertSame(1, EditDistance::osa('imovl', 'imovel'));        // omissão
        $this->assertSame(1, EditDistance::osa('imovell', 'imovel'));      // letra extra
        $this->assertSame(1, EditDistance::osa('imivel', 'imovel'));       // troca
        $this->assertSame(3, EditDistance::osa('abc', 'xyz'));
        $this->assertSame(4, EditDistance::osa('', 'casa'));
    }
}

<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Services\Cognition\Algorithms;
class CognitionAlgorithmsTest extends TestCase {public function testCosine():void {$this->assertEqualsWithDelta(1,Algorithms::cosine([1,2],[1,2]),0.00001);$this->assertSame(0.0,Algorithms::cosine([1,0],[0,1]));}public function testChunks():void {$this->assertCount(2,Algorithms::chunks(str_repeat('word ',201)));}public function testDependencies():void {$this->assertSame(['a','b'],Algorithms::dependencies(['b'=>['a']]));}public function testCycle():void {$this->expectException(\RuntimeException::class);Algorithms::dependencies(['a'=>['b'],'b'=>['a']]);}}

<?php
namespace Tests\Unit;
use PHPUnit\Framework\TestCase;
use App\Services\Learning\ConfidenceCalibrator;
class ConfidenceCalibratorTest extends TestCase {
 public function test_penalty_requires_independent_votes(): void {
  $this->assertSame(0.0,ConfidenceCalibrator::penalty(4,4));
  $this->assertSame(0.0,ConfidenceCalibrator::penalty(10,3));
  $this->assertSame(0.05,ConfidenceCalibrator::penalty(5,3));
 }
 public function test_scope_isolated(): void {
  $a=ConfidenceCalibrator::key(1,null,'1',2,'answer');
  $this->assertNotSame($a,ConfidenceCalibrator::key(1,null,'2',2,'answer'));
  $this->assertNotSame($a,ConfidenceCalibrator::key(1,null,'1',2,'changed'));
  $this->assertNotSame($a,ConfidenceCalibrator::key(1,3,'1',2,'answer'));
 }
}

<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ProductModule extends Model {protected $fillable=['name', 'product_id']; public function product(){return $this->belongsTo(Product::class);} public function categories(){return $this->hasMany(KnowledgeCategory::class);}}

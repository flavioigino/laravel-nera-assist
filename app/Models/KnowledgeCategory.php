<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class KnowledgeCategory extends Model {protected $fillable=['name', 'product_module_id']; public function module(){return $this->belongsTo(ProductModule::class,"product_module_id");} public function articles(){return $this->hasMany(KnowledgeArticle::class);}}

<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class KnowledgeArticle extends Model {protected $fillable=['title', 'answer', 'status', 'priority', 'version', 'knowledge_category_id', 'user_id']; public function category(){return $this->belongsTo(KnowledgeCategory::class,"knowledge_category_id");} public function questions(){return $this->hasMany(KnowledgeQuestion::class);} public function keywords(){return $this->hasMany(KnowledgeKeyword::class);} public function tags(){return $this->belongsToMany(KnowledgeTag::class,"knowledge_article_tag");} public function revisions(){return $this->hasMany(KnowledgeRevision::class);}}

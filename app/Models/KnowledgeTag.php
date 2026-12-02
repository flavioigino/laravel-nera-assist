<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class KnowledgeTag extends Model {protected $fillable=['name']; public function articles(){return $this->belongsToMany(KnowledgeArticle::class,"knowledge_article_tag");}}

<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class KnowledgeRevision extends Model {protected $fillable=['snapshot', 'user_id']; protected $casts=["snapshot"=>"array"];}

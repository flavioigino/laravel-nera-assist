<?php
namespace App\Http\Controllers;
use App\Services\Learning\LearningEngine;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\DB;
class LearningController extends Controller {
 public function suggestions(\Illuminate\Http\Request $request){
  Gate::authorize('learning.suggestions');
  $type=$request->validate(['type'=>'nullable|in:gap,alternative,review,synonym'])['type']??null;
  $rows=DB::table('learning_suggestions')->when($type,fn($q)=>$q->where('type',$type))->orderByDesc('occurrences')->orderByDesc('id')->paginate(30)->withQueryString();
  return view('learning.suggestions',compact('rows','type'));
 }
 public function index(LearningEngine $engine){
  Gate::authorize('learning.index');
  $stats=$engine->analyze((int)config('nera-learning.days',30),(int)config('nera-learning.sample_size',500));
  $runs=DB::table('learning_runs')->orderByDesc('id')->limit(20)->get();
  return view('learning.index',compact('stats','runs'));
 }
}

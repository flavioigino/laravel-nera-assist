<?php
namespace Database\Seeders;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
class NlpSeeder extends Seeder {
 public function run(): void {
 $sets=['vocabulary'=>['imovel'=>'','cadastrar'=>'','excluir'=>'','atualizar'=>''],'synonyms'=>['adicionar'=>'cadastrar','incluir'=>'cadastrar','deletar'=>'excluir','editar'=>'atualizar'],'dictionary_entries'=>['imovel'=>'Bem imóvel cadastrado no sistema.'],'stop_words'=>array_fill_keys(['oi','ola','como','faco','para','um','uma','o','a','de','do','da','eu','voce','que','por','favor','no','na','os','as'],''),'abbreviations'=>['pra'=>'para','vc'=>'voce'],'spelling_corrections'=>['cadastar'=>'cadastrar','imvel'=>'imovel','exluir'=>'excluir'],'intents'=>['cadastrar imovel'=>'Cadastrar imóvel','excluir imovel'=>'Excluir imóvel','atualizar imovel'=>'Atualizar imóvel'],'intent_patterns'=>['cadastrar imovel'=>'cadastrar imovel','excluir imovel'=>'excluir imovel','atualizar imovel'=>'atualizar imovel']];
 foreach($sets as $table=>$rules)foreach($rules as $term=>$value){if(!DB::table($table)->whereNull('product_id')->where('term',$term)->exists())DB::table($table)->insert(['product_id'=>null,'term'=>$term,'value'=>$value,'is_active'=>true,'created_at'=>now(),'updated_at'=>now()]);}
 }
}

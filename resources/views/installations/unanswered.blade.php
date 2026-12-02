@extends('layouts.app')
@section('title','Perguntas sem resposta')
@section('content')
<div class="table-responsive"><table class="table"><thead><tr><th>Instalação</th><th>Pergunta</th><th>Status</th><th>Data</th></tr></thead><tbody>@foreach($messages as $m)<tr><td>{{ $m->name }}</td><td>{{ $m->question }}</td><td>{{ $m->status }}</td><td>{{ $m->created_at }}</td></tr>@endforeach</tbody></table></div>{{ $messages->links() }}
@endsection

@auth
<div id="na-chat" data-ask="{{ route('nera-assist.ask') }}" data-feedback="{{ route('nera-assist.feedback') }}" data-reset="{{ route('nera-assist.reset') }}" data-csrf="{{ csrf_token() }}">
<button type="button" id="na-open" aria-expanded="false" aria-controls="na-panel">Ajuda</button>
<section id="na-panel" hidden aria-label="Nera Assist">
<header><strong>Nera Assist</strong><button type="button" id="na-reset">Nova conversa</button><button type="button" id="na-close" aria-label="Fechar">×</button></header>
<div id="na-log" role="log" aria-live="polite"><p>Olá! Como posso ajudar?</p></div>
<form id="na-form"><label for="na-question">Sua pergunta</label><textarea class="form-control" id="na-question" maxlength="1000" required rows="2"></textarea><button type="submit">Enviar</button></form>
@if(preg_match('/^[0-9]{10,15}$/', (string) config('nera-assist.whatsapp')))
<a id="na-support" href="https://wa.me/{{ config('nera-assist.whatsapp') }}" target="_blank" rel="noopener noreferrer">Atendimento humano pelo WhatsApp</a>
@endif
</section></div>
<script src="{{ asset('nera-assist/chat.js') }}" defer></script>
@endauth

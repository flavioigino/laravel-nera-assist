<?php

namespace App\Services\Search;

/**
 * Conceitos de ação e de contexto (cadastrar ~ adicionar ~ colocar, editar ~ alterar ~ mudar...).
 * Funciona com conjugações por radical, sem dicionário externo nem modelo de terceiros.
 * Vocabulário específico de um produto (casa -> imovel, dono -> proprietario) vive na tabela
 * de sinônimos do NLP, editável pelo painel.
 */
class Concepts
{
    private const GROUPS = [
        'cadastrar' => ['cadastro', 'registrar', 'registro', 'incluir', 'inclusao', 'adicionar', 'adicao', 'criar', 'criacao', 'inserir', 'insercao', 'colocar', 'anotar'],
        'editar' => ['edicao', 'alterar', 'alteracao', 'modificar', 'modificacao', 'atualizar', 'atualizacao', 'mudar', 'mudanca', 'trocar', 'troca', 'ajustar', 'corrigir', 'personalizar', 'mexer', 'renovar', 'renovacao', 'configurar'],
        'excluir' => ['exclusao', 'remover', 'remocao', 'apagar', 'deletar', 'eliminar', 'tirar', 'retirar'],
        'consultar' => ['consulta', 'ver', 've', 'vejo', 'veja', 'fica', 'ficam', 'visualizar', 'visualizacao', 'abrir', 'acessar', 'mostrar', 'exibir', 'listar', 'buscar', 'pesquisar', 'localizar', 'encontrar'],
        'duplicar' => ['duplicacao', 'clonar', 'copiar', 'copia', 'replicar', 'repetir'],
        'mover' => ['arrastar', 'mudar'],
        'gerenciar' => ['gerenciamento', 'administrar', 'controlar', 'mexer', 'editar', 'lancar'],
        'conferir' => ['verificar', 'checar'],
        'importar' => ['importacao'],
        'converter' => ['conversao', 'transformar'],
        'desativar' => ['inativar', 'desligar', 'desabilitar'],
        'ativar' => ['reativar', 'ligar', 'habilitar'],
        'ordenar' => ['reordenar', 'organizar', 'ordem'],
        'variavel' => ['variaveis', 'campo', 'campos'],
        'permissao' => ['quem', 'permitir', 'autorizar', 'acesso'],
        'log' => ['historico', 'auditoria'],
    ];

    /** Palavras sem peso semântico numa pergunta. */
    private const IGNORE = [
        'como', 'qual', 'quais', 'onde', 'quando', 'por', 'que', 'porque', 'tem', 'ter', 'posso', 'pode', 'podem',
        'consigo', 'consegue', 'conseguir', 'usar', 'utilizar', 'empregar', 'sao', 'ser', 'significa', 'significam', 'dizer', 'dar', 'texto', 'informacao', 'informacoes', 'funciona', 'funcionar', 'funcionam', 'outra', 'outro', 'outras', 'outros', 'tenho', 'estou', 'duvida', 'duvidas', 'sei', 'saber', 'explicar', 'explicando', 'entendo', 'entendi', 'resposta', 'aprender', 'faco', 'fazer', 'preciso', 'precisa', 'precisar', 'quero', 'querer',
        'gostaria', 'ajuda', 'sistema', 'novo', 'nova', 'novos', 'novas', 'um', 'uma', 'uns', 'umas', 'de', 'do',
        'da', 'dos', 'das', 'no', 'na', 'nos', 'nas', 'em', 'para', 'pra', 'pro', 'com', 'e', 'ou', 'o', 'a', 'os',
        'as', 'ao', 'aos', 'meu', 'minha', 'meus', 'minhas', 'seu', 'sua', 'eu', 'me', 'se', 'ja', 'aqui', 'la',
        'mais', 'muito', 'existe', 'existem', 'isso', 'esse', 'essa', 'este', 'esta', 'tela',
        'pagina', 'sobre', 'qualquer', 'algum', 'alguma', 'todo', 'toda', 'todos', 'todas', 'mesmo', 'mesma',
        'ainda', 'so', 'apenas', 'tambem', 'voce', 'vc', 'favor', 'oi', 'ola',
    ];

    public const NEGATIONS = ['nao', 'sem', 'nem', 'nunca', 'jamais'];

    private static ?array $index = null;

    /** Radical aproximado para conjugações: adiciono/adicionar -> adicion. */
    public static function root(string $word): string
    {
        foreach (['ando', 'endo', 'indo', 'amos', 'emos', 'imos', 'ado', 'ido', 'ar', 'er', 'ir', 'am', 'em', 'ou', 'ei', 'as', 'es', 'o', 'a', 'e', 's'] as $suffix) {
            if (strlen($word) - strlen($suffix) >= 3 && str_ends_with($word, $suffix)) {
                return substr($word, 0, -strlen($suffix));
            }
        }

        return $word;
    }

    private static function index(): array
    {
        if (self::$index !== null) {
            return self::$index;
        }
        $index = ['w' => [], 'r' => []];
        foreach (self::GROUPS as $group => $members) {
            foreach (array_merge([$group], $members) as $word) {
                $index['w'][$word][$group] = true;
                $index['r'][self::root($word)][$group] = true;
            }
        }

        return self::$index = $index;
    }

    /** @return string[] grupos (na ordem de GROUPS) a que o termo pertence */
    private static function groupsOf(string $token): array
    {
        $index = self::index();
        $found = $index['w'][$token] ?? $index['w'][Stemmer::stem($token)] ?? null;
        if ($found === null && strlen($token) >= 4) {
            $found = $index['r'][self::root($token)] ?? null;
        }
        if ($found === null) {
            return [];
        }

        return array_values(array_filter(array_keys(self::GROUPS), fn ($g) => isset($found[$g])));
    }

    /**
     * Conjunto de conceitos de uma lista de tokens.
     * $multi=true (perguntas): palavras ambíguas geram todos os conceitos possíveis.
     * $multi=false (rótulos): só o primeiro, para não inflar o rótulo.
     *
     * $extraIgnore: palavras sem peso e $aliases (palavra => palavra equivalente) vêm das configurações do produto
     * (products.nlp_settings), nunca do motor.
     *
     * @param string[] $tokens
     * @return string[]
     */
    public static function of(array $tokens, bool $multi = false, array $extraIgnore = [], array $aliases = []): array
    {
        $out = [];
        foreach ($tokens as $token) {
            if (!is_string($token) || $token === '' || in_array($token, self::IGNORE, true) || in_array($token, self::NEGATIONS, true) || in_array($token, $extraIgnore, true)) {
                continue;
            }
            $token = $aliases[$token] ?? $token;
            $groups = self::groupsOf($token);
            if ($groups) {
                foreach ($multi ? $groups : [$groups[0]] as $g) {
                    $out['g:' . $g] = true;
                }
                continue;
            }
            $out[Stemmer::stem($token)] = true;
        }

        return array_map('strval', array_keys($out));
    }

    /** Palavra reconhecida (de grupo ou sem peso): nunca deve ser tratada como erro de digitação. */
    public static function knows(string $token): bool
    {
        return in_array($token, self::IGNORE, true) || in_array($token, self::NEGATIONS, true) || self::groupsOf($token) !== [];
    }

    /** Palavras equivalentes aos grupos presentes na pergunta (para ampliar a busca de candidatos). */
    public static function expand(array $tokens): array
    {
        $words = [];
        foreach ($tokens as $token) {
            if (!is_string($token)) {
                continue;
            }
            foreach (self::groupsOf($token) as $g) {
                $words[] = $g;
                array_push($words, ...self::GROUPS[$g]);
            }
        }

        return array_values(array_unique($words));
    }
}

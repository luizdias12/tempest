<?php

namespace App\Service;

use App\Core\ApiException;
use RuntimeException;

class TrocaUsuarioService
{
    private const SESSAO_ORIGINAL = 'auth_original';
    private const SESSAO_TROCA = 'auth_troca';

    public static function podeTrocar(?string $chaveAdmin = null): bool
    {
        if (self::chaveAdminValida($chaveAdmin)) {
            return true;
        }

        $user = AuthService::getUser();

        if (empty($user)) {
            return false;
        }

        if (AuthService::hasPermission('ti') || AuthService::isOwner()) {
            return true;
        }

        $cpf = (string) ($user['cpf'] ?? '');

        return $cpf !== '' && UsuarioService::getAdmin($cpf) === 'S';
    }

    public static function trocarPorChapa(string $chapa, ?string $chaveAdmin = null): array
    {
        self::iniciarSessao();

        if (!self::podeTrocar($chaveAdmin)) {
            throw new RuntimeException('Usuário sem permissão para trocar o usuário vigente.');
        }

        $chapa = trim($chapa);

        if ($chapa === '') {
            throw new RuntimeException('Informe a chapa do usuário.');
        }

        try {
            $funcionario = FuncionarioService::findByChapa($chapa);
        } catch (ApiException $e) {
            throw new RuntimeException("Funcionário não encontrado para a chapa {$chapa}.", 404, $e);
        }

        if (empty($funcionario) || empty($funcionario['cpf'])) {
            throw new RuntimeException("Funcionário não encontrado para a chapa {$chapa}.", 404);
        }

        $novo = self::montarSessao($funcionario);
        $atual = $_SESSION['auth'] ?? null;

        LogService::store([
            'nivel' => 'INFO',
            'tipo' => 'TROCA_USUARIO',
            'modulo' => 'auth',
            'acao' => 'trocar_usuario_vigente',
            'usuario_id' => $atual['id'] ?? null,
            'chapa' => $atual['chapa'] ?? null,
            'usuario_nome' => $atual['name'] ?? $atual['username'] ?? null,
            'mensagem' => "Usuário vigente alterado para {$novo['name']} (chapa {$novo['chapa']})",
            'contexto' => [
                'chapa_anterior' => $atual['chapa'] ?? null,
                'chapa_nova' => $novo['chapa'],
                'cpf_novo' => $novo['cpf'],
            ],
        ]);

        if ($atual !== null && empty($_SESSION[self::SESSAO_ORIGINAL])) {
            $_SESSION[self::SESSAO_ORIGINAL] = $atual;
        }

        $_SESSION['auth'] = $novo;
        $_SESSION[self::SESSAO_TROCA] = [
            'chapa' => $novo['chapa'],
            'cpf' => $novo['cpf'],
            'nome' => $novo['name'],
            'trocado_em' => date('Y-m-d H:i:s'),
            'trocado_por' => $atual['username'] ?? null,
        ];

        return $novo;
    }

    public static function restaurar(): bool
    {
        self::iniciarSessao();

        if (empty($_SESSION[self::SESSAO_ORIGINAL])) {
            return false;
        }

        $original = $_SESSION[self::SESSAO_ORIGINAL];
        $trocado = $_SESSION['auth'] ?? null;

        $_SESSION['auth'] = $original;
        unset($_SESSION[self::SESSAO_ORIGINAL], $_SESSION[self::SESSAO_TROCA]);

        LogService::store([
            'nivel' => 'INFO',
            'tipo' => 'TROCA_USUARIO',
            'modulo' => 'auth',
            'acao' => 'restaurar_usuario_vigente',
            'usuario_id' => $original['id'] ?? null,
            'chapa' => $original['chapa'] ?? null,
            'usuario_nome' => $original['name'] ?? $original['username'] ?? null,
            'mensagem' => "Usuário vigente restaurado para {$original['name']} (chapa " . ($original['chapa'] ?? '-') . ')',
            'contexto' => [
                'chapa_anterior' => $trocado['chapa'] ?? null,
                'chapa_restaurada' => $original['chapa'] ?? null,
            ],
        ]);

        return true;
    }

    public static function estaTrocado(): bool
    {
        self::iniciarSessao();

        return !empty($_SESSION[self::SESSAO_ORIGINAL]);
    }

    public static function usuarioOriginal(): ?array
    {
        self::iniciarSessao();

        return $_SESSION[self::SESSAO_ORIGINAL] ?? null;
    }

    public static function infoTroca(): ?array
    {
        self::iniciarSessao();

        return $_SESSION[self::SESSAO_TROCA] ?? null;
    }

    private static function montarSessao(array $funcionario): array
    {
        $cpf = (string) $funcionario['cpf'];
        $dados = UsuarioService::dadosLogin($cpf) ?? [];

        $admin = in_array($dados['admin'] ?? '', ['S', 's'], true) ? 'S' : 'N';
        $suporte = in_array($dados['suporte'] ?? '', ['S', 's'], true);

        $permissoes = [];
        if ($suporte || $admin === 'S') {
            $permissoes[] = 'ti';
        }

        $username = (string) ($dados['usuario'] ?? '') ?: (string) $funcionario['chapa'];

        return [
            'username' => $username,
            'sub' => $username,
            'name' => (string) ($funcionario['nome'] ?? $username),
            'nomesocial' => (string) ($funcionario['nomesocial'] ?? ''),
            'email' => (string) ($dados['email'] ?? ''),
            'logged_in_at' => date('Y-m-d H:i:s'),
            'chapa' => $funcionario['chapa'] ?? null,
            'cpf' => $cpf,
            'codfuncao' => $funcionario['codfuncao'] ?? null,
            'funcao' => $funcionario['funcao'] ?? null,
            'secao' => $funcionario['secao'] ?? null,
            'permissoes' => $permissoes,
            'suporte' => $suporte,
            'admin' => $admin,
            'externo' => false,
        ];
    }

    private static function chaveAdminValida(?string $chaveAdmin): bool
    {
        $esperada = trim((string) ($_ENV['DEBUG_ADMIN_KEY'] ?? getenv('DEBUG_ADMIN_KEY') ?: ''));

        return $esperada !== ''
            && $chaveAdmin !== null
            && $chaveAdmin !== ''
            && hash_equals($esperada, $chaveAdmin);
    }

    private static function iniciarSessao(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
    }
}

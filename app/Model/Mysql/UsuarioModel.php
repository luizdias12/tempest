<?php

namespace App\Model\Mysql;

use App\Core\DB;
use App\Core\QueryBuilder;

class UsuarioModel
{
    public static function all(): array|null
    {
        return QueryBuilder::table('usuario', 'mysql')
            ->select('cpf', 'nome')
            ->orderBy('nome', 'ASC')
            ->get();
    }

    public static function getAdmin(string $cpf): string|null
    {
        $admin = QueryBuilder::table('usuarios', 'mysql')
            ->select('IFNULL(admin, "N") as admin')
            ->where('cpf', $cpf)
            ->first();
        return $admin['admin'] ?? '';
    }

    public static function existe(string $cpf): bool
    {
        $row = QueryBuilder::table('usuarios', 'mysql')
            ->select('cpf')
            ->where('cpf', $cpf)
            ->first();
        return $row !== null;
    }

    public static function getUsuario(string $cpf): array|null
    {
        return QueryBuilder::table('usuarios', 'mysql')
            ->select('usuario')
            ->where('cpf', $cpf)
            ->first();
    }

    public static function getDadosLogin(string $cpf): array|null
    {
        return QueryBuilder::table('usuarios', 'mysql')
            ->select('usuario', 'email', 'admin', 'suporte', 'ativo', 'bloqueado')
            ->where('cpf', $cpf)
            ->first();
    }

    public static function perfil(string $cpf): array|null
    {
        return QueryBuilder::table('usuarios', 'mysql')
            ->leftJoin('setor', 'setor.id', '=', 'usuarios.id_setor')
            ->leftJoin('func f', 'f.cpf', '=', 'usuarios.cpf')
            ->select(
                'usuarios.cpf',
                'usuarios.usuario',
                'usuarios.email',
                'usuarios.ramal',
                'usuarios.corporativo',
                'usuarios.id_setor',
                'usuarios.filial_cad',
                'usuarios.foto',
                'setor.setor',
                'f.dataadmissao'
            )
            ->where('usuarios.cpf', $cpf)
            ->first();
    }

    public static function atualizarPerfil(string $cpf, array $data): bool
    {
        return DB::update('usuarios', 'cpf', $cpf, $data, 'mysql');
    }

    public static function getFoto(string $cpf): ?string
    {
        $row = QueryBuilder::table('usuarios', 'mysql')
            ->select('foto')
            ->where('cpf', $cpf)
            ->first();

        return $row['foto'] ?? null;
    }

    public static function atualizarFoto(string $cpf, string $foto): bool
    {
        return DB::update('usuarios', 'cpf', $cpf, ['foto' => $foto], 'mysql');
    }

    public static function existeLogin(string $usuario): bool
    {
        $row = QueryBuilder::table('usuarios', 'mysql')
            ->select('usuario')
            ->where('usuario', $usuario)
            ->first();
        return $row !== null;
    }

    public static function criar(array $data): bool
    {
        return DB::insert(
            'usuarios',
            array_merge([
                'admin' => 'N',
                'ativo' => 'S',
                'bloqueado' => 'N',
                'errosenha' => 0,
            ], $data),
            'mysql'
        ) !== null;
    }

    public static function redefinirSenha(string $cpf, string $senhaMd5): bool
    {
        return DB::update('usuarios', 'cpf', $cpf, ['senha' => $senhaMd5, 'data_alter' => date('Y-m-d H:i:s')], 'mysql');
    }
}

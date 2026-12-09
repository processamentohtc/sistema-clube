<?php

declare(strict_types=1);

/**
 * Um envio VÁLIDO por rota de escrita deste módulo: [conta que age, campos, redireciona?].
 * Cada campo é atacado sozinho por EntradasHostisTest (ADR 0006). As respostas de quem não
 * redireciona têm testes próprios (AcessoTest, AdministracaoDeContasTest).
 */
$admin = 'admin@clube.test';

return [
    'POST /esqueci' => [null, ['email' => 'admin@clube.test']],
    'POST /entrar' => [null, ['meio' => 'senha', 'email' => 'ninguem@clube.test', 'senha' => 'errada', 'para' => '/portal'], false],
    'POST /entrar/continuar' => [null, ['meio' => 'senha', 'senha' => 'errada'], false],
    'POST /conta/senha' => ['carlos@clube.test', [
        'senha' => 'portal123',
        'senha_nova' => 'saque e voleio',
        'senha_repetida' => 'saque e voleio',
    ], false],
    'POST /senha/{chave:[a-f0-9]{64}}' => [null, ['senha_nova' => 'saque e voleio', 'senha_repetida' => 'saque e voleio']],
    'POST /gestao/usuarios' => [$admin, ['nome' => "Ana D'Ávila", 'email' => 'ana@clube.test', 'papeis' => ['2']]],
    'POST /gestao/usuarios/{id:\d+}' => [$admin, ['nome' => "Ana D'Ávila", 'email' => $admin, 'papeis' => []]],
    'POST /gestao/usuarios/{id:\d+}/situacao' => [$admin, ['situacao' => 'desativada'], false], // a própria conta: recusa
    'POST /gestao/usuarios/{id:\d+}/link' => [$admin, ['senha' => 'admin123'], false],
    'POST /gestao/usuarios/{id:\d+}/administrador' => [$admin, ['acesso' => 'comum', 'senha' => 'admin123'], false],
    'POST /gestao/associados/{id:\d+}/acesso' => [$admin, ['email' => 'novo@clube.test'], false], // já tem acesso
    'POST /gestao/papeis' => [$admin, ['nome' => "Bar D'Ávila", 'descricao' => 'Atende no bar', 'permissoes' => ['eventos.ver']]],
    'POST /gestao/papeis/{id:\d+}' => [$admin, ['nome' => 'Secretaria', 'descricao' => 'Atende', 'permissoes' => ['eventos.ver']], false],
    'POST /gestao/papeis/{id:\d+}/excluir' => [$admin, []],
];

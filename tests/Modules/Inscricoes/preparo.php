<?php

declare(strict_types=1);

use Clube\Modules\Eventos\Domain\EventoRepository;
use Clube\Modules\Inscricoes\Domain\DadosConvidado;
use Clube\Modules\Inscricoes\Domain\Inscricao;
use Clube\Modules\Inscricoes\Domain\InscricaoRepository;
use Clube\Modules\Inscricoes\Domain\SituacaoInscricao;
use Clube\Shared\Dinheiro;
use Psr\Container\ContainerInterface;

/**
 * O que os testes de todas as rotas precisam deste módulo: cria os registros e devolve um
 * valor válido para cada parâmetro de endereço que não seja {id}.
 */
return static function (ContainerInterface $c): array {
    $convite = 'cvt_00000000000000000000000000000001';
    $codigo = 'ins_00000000000000000000000000000001';

    $c->get(EventoRepository::class)->definirTokenConvite(1, $convite);
    $c->get(InscricaoRepository::class)->salvar(new Inscricao(
        id: null,
        eventoId: 1,
        associadoId: null,
        valor: new Dinheiro(8000),
        situacao: SituacaoInscricao::Pendente,
        convidado: new DadosConvidado('Roberto Lima'),
        codigo: $codigo,
    ));

    return ['token' => $convite, 'codigo' => $codigo];
};

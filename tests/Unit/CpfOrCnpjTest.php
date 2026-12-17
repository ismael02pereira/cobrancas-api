<?php

use App\Rules\CpfOrCnpj;

it('aceita documentos válidos', function (string $document) {
    expect(CpfOrCnpj::isCpf($document) || CpfOrCnpj::isCnpj($document))->toBeTrue();
})->with([
    'CPF' => '52998224725',
    'CNPJ numérico' => '11222333000181',
    'CNPJ alfanumérico' => '12ABC34501DE35',
]);

it('recusa documentos inválidos', function (string $document) {
    expect(CpfOrCnpj::isCpf($document) || CpfOrCnpj::isCnpj($document))->toBeFalse();
})->with([
    'dígito errado no CPF' => '52998224724',
    'dígito errado no CNPJ' => '11222333000182',
    'dígito errado no CNPJ alfanumérico' => '12ABC34501DE36',
    'dígitos repetidos' => '11111111111',
    'tamanho errado' => '123',
]);

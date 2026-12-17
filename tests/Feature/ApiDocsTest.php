<?php

use Dedoc\Scramble\Generator;
use Dedoc\Scramble\Scramble;

it('gera a documentação OpenAPI com as rotas da API', function () {
    $document = app(Generator::class)(Scramble::getGeneratorConfig('default'));

    expect($document['paths'])->toHaveKeys(['/login', '/customers', '/charges', '/installments', '/webhooks/payments']);
});

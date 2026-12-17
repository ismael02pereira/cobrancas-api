# API de Cobranças

[![CI](https://github.com/ismael02pereira/cobrancas-api/actions/workflows/ci.yml/badge.svg)](https://github.com/ismael02pereira/cobrancas-api/actions/workflows/ci.yml)

API REST em **Laravel 13** e **PostgreSQL** para cobranças parceladas: cria as parcelas, calcula multa e juros por atraso e dá baixa pelo webhook do gateway de pagamento.

> Projeto de portfólio, com domínio simplificado e dados fictícios. Não contém código de nenhum empregador ou cliente.

## Problema que resolve

Receber parcelado parece simples, mas alguns detalhes costumam gerar diferença no caixa:

- **Centavos perdidos** na divisão das parcelas.
- **Webhook repetido:** gateways reenviam o mesmo evento, e a baixa não pode acontecer duas vezes.
- **Atraso calculado errado** por causa do fuso horário ou da demora da fila.

## Funcionalidades

- Cadastro e login com token (Laravel Sanctum) e limite de tentativas.
- Clientes com validação de CPF e CNPJ, incluindo o CNPJ alfanumérico.
- Cobranças de 1 a 60 parcelas mensais.
- Multa e juros por dia de atraso, configuráveis por cobrança.
- Webhook de pagamento com assinatura HMAC, processado em fila.
- Rotina diária que marca as parcelas vencidas.
- Documentação OpenAPI (Swagger) gerada a partir do código.

## Stack

PHP 8.4 · Laravel 13 · PostgreSQL 16 · Laravel Sanctum · Pest · Pint · Docker · GitHub Actions

## Arquitetura

```mermaid
flowchart LR
    Cliente[Cliente da API] -->|token| API[API Laravel]
    Gateway[Gateway de pagamento] -->|webhook assinado| API
    API --> DB[(PostgreSQL)]
    API -->|evento gravado| Fila[Fila]
    Fila --> Worker[Worker]
    Worker -->|baixa da parcela| DB
    Agendador[Agendador diário] -->|marca vencidas| DB
```

| Pasta | Responsabilidade |
|---|---|
| `app/Http` | Controllers, validação, respostas e assinatura do webhook |
| `app/Services` | Regras de negócio: parcelas, multa, juros e criação da cobrança |
| `app/Jobs` | Processamento do pagamento em fila |
| `app/Policies` | Isolamento dos dados entre contas |

## Decisões técnicas

- **Dinheiro em centavos inteiros.** Nenhum cálculo usa `float`, e a sobra da divisão vai para a última parcela. Percentuais usam pontos-base (200 = 2%).
- **Webhook idempotente.** O `event_id` é único no banco, e o job trava o evento e a parcela (`SELECT ... FOR UPDATE`) antes da baixa.
- **O atraso usa a data do pagamento**, e não a do processamento. Um atraso na fila não gera multa.
- **Eventos recusados ficam registrados** com o motivo, como valor insuficiente ou referência desconhecida.
- **404 para dados de outra conta**, para não revelar que o registro existe.
- **Testes em PostgreSQL**, o mesmo banco da aplicação, e não em SQLite.

## Como rodar

Você só precisa do Docker.

```bash
git clone https://github.com/ismael02pereira/cobrancas-api.git
cd cobrancas-api
cp .env.example .env   # preencha PAYMENT_WEBHOOK_SECRET

docker compose build
docker compose run --rm app composer install
docker compose run --rm app php artisan key:generate
docker compose run --rm app php artisan migrate --seed
docker compose up -d
```

- **Documentação interativa:** http://localhost:8000/docs/api
- **Usuário de teste:** `demo@example.com`, senha `password`

Se a porta 8000 estiver em uso, rode `APP_PORT=8080 docker compose up -d`.

### Testes e padrão de código

```bash
docker compose run --rm app composer test
docker compose run --rm app composer lint
```

## Endpoints

| Método | Rota | Descrição |
|---|---|---|
| POST | `/api/register` | Cria a conta e devolve o token |
| POST | `/api/login` | Devolve um token |
| POST | `/api/logout` | Invalida o token atual |
| GET, POST | `/api/customers` | Lista e cadastra clientes |
| GET, PUT | `/api/customers/{id}` | Mostra e atualiza um cliente |
| GET, POST | `/api/charges` | Lista e cria cobranças |
| GET | `/api/charges/{id}` | Mostra a cobrança com as parcelas |
| GET | `/api/installments?status=overdue` | Lista parcelas (`pending`, `overdue` ou `paid`) |
| POST | `/api/webhooks/payments` | Recebe a confirmação de pagamento |

### Simulando um pagamento

O header `X-Signature` é o HMAC-SHA256 do corpo da requisição. Use a `reference` de uma parcela:

```bash
SECRET="o mesmo valor de PAYMENT_WEBHOOK_SECRET"
BODY='{"event_id":"evt_1","type":"payment.confirmed","data":{"reference":"UUID-DA-PARCELA","paid_cents":50000,"paid_at":"2026-01-10T10:00:00-03:00"}}'
SIGNATURE=$(printf '%s' "$BODY" | openssl dgst -sha256 -hmac "$SECRET" | sed 's/^.* //')

curl -X POST http://localhost:8000/api/webhooks/payments \
  -H "Content-Type: application/json" -H "Accept: application/json" \
  -H "X-Signature: $SIGNATURE" -d "$BODY"
```

## O que eu melhoraria

- Pagamento parcial: hoje um valor menor que o devido é recusado e registrado.
- Estorno e cancelamento de cobrança.
- Integração com um gateway real em ambiente de testes.
- Avisos por e-mail antes do vencimento.

## Licença

[MIT](LICENSE)

# MGFormValidation

Biblioteca PHP para validação de formulários com processamento assíncrono (AJAX), sem necessidade de redirecionamento da página.

Oferece validação de campos em tempo real, validação individual, proteção CSRF e retorno de mensagens em JSON.

---

## 📦 Instalação

### Via Composer (recomendado)

```bash
composer require profmugomes/mgformvalidation
```

### Manual

Copie o arquivo `mgformvalidation.php` para o seu projeto e inclua-o utilizando `require`.

```php
require 'src/mgformvalidation.php';

use MGFormValidation\mgformvalidation;
```

---

## 🚀 Exemplo de utilização

O exemplo abaixo demonstra como configurar a validação de um formulário, processar os dados enviados e apresentar mensagens de sucesso ou erro sem recarregar a página.

```php
<?php

use MGFormValidation\mgformvalidation;

session_name('exemplo');
session_start();

require(__DIR__) . '/vendor/autoload.php';

mgformvalidation::showError();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mgformvalidation = new mgformvalidation();

    $mgformvalidation->rules([
        'nome'  => 'required|min:3|max:100',
        'email' => 'required|email'
    ])->json();

    $mgformvalidation->success(function () {
        $nome = filter_input(INPUT_POST, 'nome');

        echo json_encode([
            'success' => 'Olá, ' . htmlspecialchars($nome ?? '', ENT_QUOTES, 'UTF-8') . '! Formulário enviado com sucesso.'
        ], JSON_UNESCAPED_UNICODE);
    });
}

echo '<style>
.mgformvalidation-error {
    color: #ef4444;
    font-size: 14px;
    margin-top: 4px;
}

.mgformvalidation-success {
    color: #22c55e;
    margin-top: 15px;
    text-align: center;
}
</style>';

echo mgformvalidation::form('post', '');

echo '<h2>Contato</h2>';

echo '<input type="text" name="nome" placeholder="Nome">';
echo mgformvalidation::dataError('mgformvalidation-error', 'nome');

echo '<input type="email" name="email" placeholder="E-mail">';
echo mgformvalidation::dataError('mgformvalidation-error', 'email');

echo '<button type="submit">Enviar</button>';

echo mgformvalidation::dataSuccess('mgformvalidation-success');

echo mgformvalidation::endForm();

echo mgformvalidation::scripts();
```

---

## 📋 Regras de validação

As regras são definidas pelo método `rules()`, utilizando um array associativo no qual a chave representa o nome do campo e o valor contém as regras de validação.

As regras podem ser combinadas utilizando o caractere `|`.

### Regras disponíveis

| Regra | Descrição | Exemplo |
|---|---|---|
| `required` | Verifica se o campo foi preenchido. | `required` |
| `email` | Verifica se o conteúdo corresponde a um endereço de e-mail válido. | `email` |
| `min` | Define a quantidade mínima de caracteres. | `min:3` |
| `max` | Define a quantidade máxima de caracteres. | `max:100` |

### Exemplos

Campo obrigatório:

```php
'nome' => 'required'
```

Mínimo de caracteres:

```php
'nome' => 'min:3'
```

Máximo de caracteres:

```php
'nome' => 'max:100'
```

Validação de e-mail:

```php
'email' => 'required|email'
```

Combinando regras:

```php
'nome' => 'required|min:3|max:100'
```

**Observação:** as regras `min`, `max` e `email` não geram erros quando o campo está vazio. Para exigir o preenchimento, utilize `required`.

---

## 🔄 Validação em tempo real

A biblioteca permite validar os campos individualmente enquanto o usuário preenche o formulário.

Por padrão, a validação acontece através do evento `input`, com um intervalo de 250 milissegundos após a última alteração.

```html
<input type="text" name="nome" placeholder="Nome">

<div class="mgformvalidation-error" data-error="nome"></div>
```

### Eventos disponíveis

É possível configurar o evento JavaScript utilizado para iniciar a validação:

```html
<input type="text" name="sobrenome" mgformvalidation-live="change">
```

- `input`: valida conforme o usuário digita.
- `change`: valida quando o valor do campo é alterado e confirmado.
- `blur`: valida quando o campo perde o foco.

O evento `blur` também é registrado automaticamente pela biblioteca, independentemente do evento configurado em `mgformvalidation-live`.

---

## ⚡ Validação individual de campos

O método `check()` permite validar individualmente um campo através de uma requisição AJAX.

Essa funcionalidade é utilizada internamente pelo JavaScript da biblioteca para realizar a validação em tempo real.

Também é possível utilizá-la diretamente no processamento da requisição:

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mgformvalidation = new mgformvalidation();

    $mgformvalidation->rules([
        'nome' => 'required|min:3'
    ]);

    $mgformvalidation->check('nome');
}
```

O método encerra a execução utilizando `exit` e retorna uma resposta JSON.

Exemplo de retorno quando existe um erro:

```json
{
    "field": "nome",
    "error": "O campo deve ter no mínimo 3 caracteres."
}
```

Exemplo de retorno quando a validação é aprovada:

```json
{
    "field": "nome",
    "error": null
}
```

---

## 📤 Processamento de dados

O método `json()` executa a validação dos campos definidos em `rules()` e retorna os erros encontrados em formato JSON.

```php
$mgformvalidation = new mgformvalidation();

$mgformvalidation->rules([
    'nome'  => 'required|min:3',
    'email' => 'required|email'
])->json();
```

Quando existem erros, a resposta segue o formato:

```json
{
    "errors": {
        "nome": "O campo é obrigatório.",
        "email": "O campo deve ser um e-mail válido."
    }
}
```

Se não houver erros, a execução continua, permitindo realizar o processamento dos dados através de `success()`.

---

## ✅ Processamento após validação

O método `success()` recebe uma função anônima (`callable`) que será executada após a verificação do token CSRF.

```php
$mgformvalidation->success(function () {
    $nome = filter_input(INPUT_POST, 'nome');

    echo json_encode([
        'success' => 'Dados enviados com sucesso!'
    ]);
});
```

O método verifica o token recebido pelo formulário utilizando `hash_equals()`.

Caso a verificação seja aprovada, a sessão é regenerada através de `session_regenerate_id(true)` e a função informada é executada.

Caso contrário, é retornada uma mensagem de erro.

**Importante:** inicie a sessão com `session_start()` antes de utilizar a biblioteca e antes de gerar o formulário.

---

## 🔐 Proteção CSRF

A biblioteca gera automaticamente um token CSRF durante a criação do formulário.

```php
echo mgformvalidation::form('post', '');
```

O token é armazenado na sessão e inserido no formulário como um campo oculto:

```html
<input name="__token" type="hidden" value="TOKEN_GERADO">
```

Durante o processamento, o método `success()` compara o token enviado com aquele armazenado na sessão.

A comparação utiliza `hash_equals()` para evitar comparações inseguras de valores sensíveis e evitar ataque por tempo.

**Atenção:** a biblioteca disponibiliza a geração e a verificação do token CSRF, mas a aplicação deve manter a sessão corretamente configurada e garantir que o processamento passe pelo método `success()`.

---

## 🧩 Métodos auxiliares

### `form()`

Cria a abertura do formulário HTML e adiciona automaticamente o token CSRF.

```php
echo mgformvalidation::form('post', '', 'form-contato', 'form-contato');
```

Parâmetros:

| Parâmetro | Descrição |
|---|---|
| `$method` | Método HTTP do formulário. |
| `$action` | Destino do envio dos dados. |
| `$id` | Identificador HTML do formulário (opcional). |
| `$name` | Nome do formulário (opcional). |

### `dataError()`

Cria um elemento HTML destinado à apresentação de erros de validação.

```php
echo mgformvalidation::dataError('mgformvalidation-error', 'nome');
```

O resultado será:

```html
<div class="mgformvalidation-error" data-error="nome"></div>
```

### `dataSuccess()`

Cria um elemento HTML destinado à apresentação de mensagens de sucesso.

```php
echo mgformvalidation::dataSuccess('mgformvalidation-success');
```

O resultado será:

```html
<div class="mgformvalidation-success" data-success></div>
```

### `endForm()`

Finaliza o formulário HTML.

```php
echo mgformvalidation::endForm();
```

### `scripts()`

Retorna o JavaScript responsável pela validação AJAX, atualização das mensagens e processamento do formulário.

```php
echo mgformvalidation::scripts();
```

Recomenda-se adicionar esse método após o formulário HTML.

---

## ⚙️ Configurações adicionais

### showError

Habilita a apresentação de detalhes do erro ocorrido durante a requisição AJAX.

```php
mgformvalidation::showError();
```

Quando habilitado, o texto apresentado em caso de falha inclui o conteúdo da exceção capturada pelo JavaScript.

### jsonSuccessHTML

Permite interpretar a mensagem de sucesso recebida em JSON como HTML.

```php
mgformvalidation::jsonSuccessHTML();
```

Por padrão, a mensagem de sucesso é inserida utilizando `innerText`, tratando o conteúdo como texto simples.

Quando `jsonSuccessHTML()` é habilitado, a biblioteca utiliza `innerHTML`.

**Atenção:** utilize essa opção somente quando o HTML retornado for confiável e controlado pela aplicação. Não insira conteúdo fornecido diretamente pelo usuário sem sanitização adequada.

---

## 📥 Fontes de dados

O construtor permite receber dados de diferentes fontes.

### POST (padrão)

```php
$mgformvalidation = new mgformvalidation();
```

Por padrão, os dados são obtidos de `$_POST`.

Também é possível especificar explicitamente:

```php
$mgformvalidation = new mgformvalidation(mgformvalidation::METHOD_POST);
```

### GET

```php
$mgformvalidation = new mgformvalidation(mgformvalidation::METHOD_GET);
```

Nesse caso, os dados são obtidos de `$_GET`.

### Array personalizado

Também é possível fornecer diretamente um array:

```php
$dados = [
    'nome' => 'Nome',
    'email' => 'email@example.com'
];

$mgformvalidation = new mgformvalidation($dados);
```

Essa opção permite utilizar a biblioteca com dados provenientes de outras fontes, desde que sejam fornecidos no formato esperado.

---

## 📌 Considerações importantes

- A validação deve ser realizada no servidor, mesmo quando existe validação em tempo real no navegador.
- O JavaScript facilita a experiência do usuário, mas não substitui as validações do PHP.
- A biblioteca atualmente trabalha com os métodos HTTP POST e GET como fontes de dados.
- A proteção CSRF depende de sessões PHP corretamente configuradas.
- Os campos devem possuir atributos `name` correspondentes às chaves definidas em `rules()`.
- Para apresentar mensagens de erro, utilize `dataError()` com o nome correspondente ao campo.
- Para apresentar mensagens de sucesso, utilize `dataSuccess()`.
- A biblioteca utiliza `mb_strlen()` nas regras `min` e `max`, portanto a extensão `mbstring` do PHP deve estar habilitada.

---

## 👤 Autor

**Murilo Gomes**

🔗 [https://www.profmugomes.com.br](https://www.profmugomes.com.br)

📺 [https://youtube.com/@profmugomes](https://youtube.com/@profmugomes)

---

## 🤝 Support

* GitHub Sponsors: [https://github.com/sponsors/profmugomes](https://github.com/sponsors/profmugomes)

---

## License

Copyright (c) 2025-2026 Murilo Gomes <profmugomes.com.br>. All Rights Reserved.

This project is licensed under the PolyForm Perimeter License 1.0.1.

### Summary

This software is available for commercial and noncommercial use, subject to the terms of the PolyForm Perimeter License 1.0.1.

You may:

* ✔ Use the software for commercial and noncommercial purposes.
* ✔ Inspect and study the source code.
* ✔ Modify the software.
* ✔ Create derivative works based on the software.
* ✔ Redistribute the software and permitted modifications.

You may not:

* ✖ Provide a product that competes with the software.

See the full license terms at LICENSE.md.

This summary is provided for convenience only and does not replace or modify the full license terms.

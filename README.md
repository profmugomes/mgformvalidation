# MGFormValidation

Biblioteca PHP para validação de formulários com processamento assíncrono (AJAX), sem necessidade de redirecionamento da página.

Oferece validação de campos em tempo real, validação individual, proteção CSRF, limitação de requisições (rate limiting), acessibilidade e retorno de mensagens em JSON.

---

## 📦 Instalação

### Via Composer (recomendado)

```bash
composer require profmugomes/mgformvalidation
```

### Manual

Copie o arquivo `src/MGFormValidation.php` e o arquivo `assets/mgformvalidation.js`, mantendo a estrutura relativa de diretórios (`src/` e `assets/`), e inclua o PHP com `require`.

```php
require 'src/MGFormValidation.php';

use MGFormValidation\MGFormValidation;
```

A estrutura relativa é necessária para o modo padrão de `scripts()`, que lê o arquivo `assets/mgformvalidation.js`. Alternativamente, informe a URL pública do arquivo ao método `scripts('/assets/mgformvalidation.js')`.

---

## 🚀 Exemplo de utilização

O exemplo abaixo demonstra como configurar a validação de um formulário, processar os dados enviados e apresentar mensagens de sucesso ou erro sem recarregar a página.

```php
<?php

use MGFormValidation\MGFormValidation;

session_name('exemplo');
session_start();

require(__DIR__) . '/vendor/autoload.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mgformvalidation = new MGFormValidation();

    $mgformvalidation->rules([
        'nome'  => 'required|min:3|max:100',
        'email' => 'required|email'
    ])->json();

    $mgformvalidation->success(function () {
        $nome = filter_input(INPUT_POST, 'nome');

        echo json_encode([
            'success' => 'Olá, ' . ($nome ?? '') . '! Formulário enviado com sucesso.'
        ], JSON_UNESCAPED_UNICODE);
    });
}

echo MGFormValidation::styles();

echo MGFormValidation::form('post', '');

echo '<h2>Contato</h2>';

echo '<input type="text" name="nome" placeholder="Nome">';
echo MGFormValidation::dataError('mgformvalidation-error', 'nome');

echo '<input type="email" name="email" placeholder="E-mail">';
echo MGFormValidation::dataError('mgformvalidation-error', 'email');

echo '<button type="submit">Enviar</button>';

echo MGFormValidation::dataSuccess('mgformvalidation-success');

echo MGFormValidation::endForm();

echo MGFormValidation::scripts();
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
| `url` | Verifica se o conteúdo é uma URL válida com esquema `http` ou `https`. | `url` |
| `numeric` | Verifica se o conteúdo é um número (inteiro ou decimal, inclusive notação científica). | `numeric` |
| `integer` | Verifica se o conteúdo é um número inteiro, com sinal opcional (`+` ou `-`). | `integer` |
| `float` | Verifica se o conteúdo é um número decimal com ponto (aceita também inteiros). | `float` |
| `alpha` | Verifica se o conteúdo contém apenas letras (incluindo caracteres Unicode acentuados). | `alpha` |
| `alphanumeric` | Verifica se o conteúdo contém apenas letras e dígitos (Unicode). | `alphanumeric` |
| `digits` | Verifica se o conteúdo contém apenas dígitos. Com `digits:N`, exige exatamente `N` dígitos. | `digits` ou `digits:6` |
| `date` | Verifica se o conteúdo é uma data válida no formato `Y-m-d`. Opcionalmente aceita outro formato: `date:formato`. | `date` ou `date:d/m/Y` |
| `ip` | Verifica se o conteúdo é um endereço IP válido (IPv4 ou IPv6). | `ip` |
| `in` | Verifica se o valor está entre os itens informados, separados por vírgula (comparação estrita). | `in:azul,verde,vermelho` |
| `not_in` | Verifica se o valor não está entre os itens informados, separados por vírgula. | `not_in:admin,root` |
| `min_value` | Verifica se o valor numérico é maior ou igual ao mínimo informado. | `min_value:18` |
| `max_value` | Verifica se o valor numérico é menor ou igual ao máximo informado. | `max_value:120` |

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

URL, números e documentos:

```php
'site'   => 'url',
'idade'  => 'integer|min_value:18|max_value:120',
'preco'  => 'numeric|min_value:0',
'codigo' => 'digits:6',
```

Datas em formatos diferentes:

```php
'data'   => 'date',                // Y-m-d
'dia'    => 'date:d/m/Y',          // dia/mês/ano
'evento' => "date:'Y-m-d H:i'",    // data e hora (o parâmetro pode conter ':')
```

Listas de valores permitidos:

```php
'cor'     => 'in:azul,verde,vermelho',
'usuario' => 'not_in:admin,root',
```

Letras e letras/números:

```php
'nome'  => 'alpha',
'login' => 'alphanumeric',
```

**Observação:** as regras `email`, `min`, `max`, `url`, `numeric`, `integer`, `float`, `alpha`, `alphanumeric`, `digits`, `date`, `ip`, `in`, `not_in`, `min_value` e `max_value` não geram erros quando o campo está vazio. Para exigir o preenchimento, utilize `required`.

**Observação:** apenas valores escalares (string, número ou booleano) são validados. Se o campo chegar como array (por exemplo, `nome[]` ou um `<select multiple>`), ele é tratado como vazio, evitando avisos do PHP e o bypass indevido das regras.

**Observação:** a regra `url` aceita somente URLs com esquema `http` ou `https`.

**Observação:** `min_value` e `max_value` validam campos numéricos: se o valor não for numérico, retornam `O campo deve ser um número.`. Parâmetros não numéricos são ignorados, desativando a regra. Para números inteiros, combine com `integer`.

**Observação:** a regra `date` usa `Y-m-d` quando nenhum formato é informado. Formatos inválidos ou datas inexistentes (como `2024-02-30`) são rejeitados. O formato pode ser passado após `date:`, inclusive com `:` (ex.: `date:Y-m-d H:i` ou `date:'Y-m-d H:i'`).

**Observação:** `digits:N` exige exatamente `N` dígitos, com `N` inteiro positivo. Sem parâmetro válido, exige apenas que o valor contenha somente dígitos.

---

## 🔄 Validação em tempo real

A biblioteca permite validar os campos individualmente enquanto o usuário preenche o formulário.

Por padrão, a validação acontece através do evento `input`, com um intervalo de 250 milissegundos após a última alteração.

```html
<input type="text" name="nome" placeholder="Nome">

<div class="mgformvalidation-error" data-error="nome" role="alert"></div>
```

### Configuração por atributos `data-*`

No elemento `<form>`:

- `data-mgformvalidation-event`: define o evento padrão usado na validação em tempo real. Padrão: `input`.
- `data-mgformvalidation-debounce`: intervalo em milissegundos entre a última alteração e a requisição de validação. Padrão: `250`. Valores negativos ou inválidos são ignorados, mantendo o padrão.

```html
<form method="post" action="" data-mgformvalidation
      data-mgformvalidation-event="change"
      data-mgformvalidation-debounce="500">
```

Por campo:

- `data-mgformvalidation-live` (ou o atributo legado `mgformvalidation-live`): define o evento específico daquele campo, sobrescrevendo o evento padrão do formulário.

```html
<input type="text" name="sobrenome" data-mgformvalidation-live="change">
```

Eventos suportados:

- `input`: valida conforme o usuário digita.
- `change`: valida quando o valor do campo é alterado e confirmado.
- `blur`: valida quando o campo perde o foco.

O evento `blur` também é registrado automaticamente pela biblioteca, independentemente do evento configurado; quando o evento configurado já é `blur`, não há registro duplicado. A validação no evento `blur` é executada imediatamente, sem o intervalo de debounce.

---

## ⚡ Validação individual de campos

O método `check()` permite validar individualmente um campo através de uma requisição AJAX.

Essa funcionalidade é utilizada internamente pelo JavaScript da biblioteca para realizar a validação em tempo real.

Também é possível utilizá-la diretamente no processamento da requisição:

```php
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $mgformvalidation = new MGFormValidation();

    $mgformvalidation->rules([
        'nome' => 'required|min:3'
    ]);

    $mgformvalidation->check('nome');
}
```

O método encerra a execução utilizando `die` e retorna uma resposta JSON.

**Importante:** o método `check()` exige o token CSRF (`__token`) na fonte de dados configurada no construtor (POST por padrão). O JavaScript da biblioteca já envia esse token automaticamente. Ao utilizar `check()` diretamente, garanta que o campo `__token` gerado por `form()` esteja presente na requisição.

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

Códigos de status possíveis:

- `403`: token CSRF ausente, inválido ou expirado.
- `429`: limite de requisições excedido (quando o rate limiting está habilitado).

---

## 📤 Processamento de dados

O método `json()` executa a validação dos campos definidos em `rules()` e retorna os erros encontrados em formato JSON.

```php
$mgformvalidation = new MGFormValidation();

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

O método também é utilizado internamente pela validação em tempo real, quando o campo `_mgformvalidation_field` é enviado. Nesse caso, o parâmetro recebe o nome do campo a ser validado individualmente. Se esse parâmetro não for uma string não vazia, a resposta é `400` com `errors._mgformvalidation_field`.

Códigos de status possíveis:

- `400`: parâmetro interno `_mgformvalidation_field` inválido.
- `403`: token CSRF ausente, inválido ou expirado.
- `429`: limite de requisições excedido (quando o rate limiting está habilitado).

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

Caso a verificação seja aprovada, a sessão é regenerada através de `session_regenerate_id(true)`, o token CSRF é rotacionado, a função informada é executada e a execução é encerrada com `die`.

Caso contrário, é retornada uma mensagem de erro em JSON:

- `403`: `{"errors":{"__token":"Não foi possível enviar os dados do formulário!"}}` — token CSRF ausente, inválido ou expirado.
- `429`: `{"errors":{"_rate":"Muitas requisições. Tente novamente mais tarde."}}` — limite de requisições excedido (quando o rate limiting está habilitado).

**Observação:** em versões anteriores, `success()` retornava `errors` como uma string. A partir desta versão, `errors` é um objeto cuja chave (`__token` ou `_rate`) identifica a causa, no mesmo formato de `json()`.

**Importante:** inicie a sessão com `session_start()` antes de utilizar a biblioteca e antes de gerar o formulário.

**Importante:** evite enviar qualquer saída antes de chamar `success()`. O novo token CSRF é devolvido ao navegador pelo cabeçalho `X-CSRF-Token`; como o envio do cabeçalho só ocorre quando `headers_sent()` é falso, uma saída antecipada impede a atualização do token no cliente.

---

## 🔐 Proteção CSRF

A biblioteca gera automaticamente um token CSRF durante a criação do formulário.

```php
echo MGFormValidation::form('post', '');
```

O token é armazenado na sessão, juntamente com o instante de geração, e inserido no formulário como um campo oculto:

```html
<input name="__token" type="hidden" value="TOKEN_GERADO">
```

### Fonte do token

A verificação lê o token da mesma fonte de dados configurada no construtor (`POST` por padrão, `GET` ou array personalizado).

Ainda assim, **recomenda-se utilizar o método POST**:

- evita o envio do token em URLs, históricos e logs;
- é necessário para o envio AJAX da biblioteca, que utiliza o corpo da requisição.

### Comparação e validade

Durante o processamento, os métodos `check()`, `json()` e `success()` comparam o token enviado com aquele armazenado na sessão. Em caso de token inválido, a requisição é rejeitada com status HTTP `403`.

A comparação utiliza `hash_equals()` para evitar comparações inseguras de valores sensíveis e mitigar ataques de temporização.

O token possui validade limitada pela constante pública `MGFormValidation::TOKEN_TTL` (padrão `7200` segundos, ou seja, 2 horas).

- Em `form()`, um novo token é gerado quando o token ainda não existe, quando o instante de geração não está registrado ou quando o token expirou.
- Em `verifyCsrfToken()`, a requisição é rejeitada quando o token está ausente, quando o instante de geração não existe ou quando o token expirou.

### Rotação do token

Após a execução bem-sucedida de `success()`, a biblioteca:

1. regenera o ID da sessão com `session_regenerate_id(true)`;
2. gera um novo token CSRF;
3. atualiza o instante de geração;
4. envia o novo token no cabeçalho HTTP `X-CSRF-Token` (quando `headers_sent()` é falso).

O JavaScript da biblioteca lê o cabeçalho `X-CSRF-Token` da resposta e atualiza o campo oculto `input[name="__token"]` do formulário, permitindo novos envios sem recarregar a página.

**Observação:** a rotação do token invalida tokens de outras abas ou páginas abertas simultaneamente; elas passarão a receber `403` até recarregarem o formulário.

### Códigos de status

- `400`: parâmetro interno `_mgformvalidation_field` inválido no método `json()`.
- `403`: token CSRF ausente, inválido ou expirado.
- `429`: limite de requisições excedido (rate limiting).

---

## 🧱 Configuração segura de sessão

A biblioteca depende de sessões PHP corretamente configuradas. Configure os parâmetros do cookie de sessão antes de chamar `session_start()`:

```php
session_set_cookie_params([
    'httponly' => true,
    'samesite' => 'Lax',
    'secure' => true,
]);
session_start();
```

**Observação:** `'secure' => true` exige HTTPS. Em ambiente local sem HTTPS, ajuste essa opção somente para desenvolvimento, mantendo-a habilitada em produção.

A biblioteca não inicia a sessão automaticamente; essa responsabilidade é da aplicação.

---

## 🚦 Limitação de requisições (rate limiting)

O rate limiting é opcional e desabilitado por padrão. Para habilitar, utilize o método fluente `rateLimit()`:

```php
$mgformvalidation = new MGFormValidation();

$mgformvalidation
    ->rateLimit(10, 60) // no máximo 10 requisições em 60 segundos por sessão
    ->rules([
        'nome' => 'required|min:3'
    ])
    ->json();

$mgformvalidation->success(function () {
    echo json_encode(['success' => 'Enviado!'], JSON_UNESCAPED_UNICODE);
});
```

Parâmetros:

| Parâmetro | Descrição | Padrão |
|---|---|---|
| `$maxRequests` | Número máximo de requisições na janela. Valores menores ou iguais a zero desabilitam o limite. | — |
| `$windowSeconds` | Tamanho da janela em segundos. Valores menores ou iguais a zero usam `60`. | `60` |

O controle é feito na sessão do usuário (`$_SESSION['__mgfv_rate']`), armazenando os instantes das requisições. Requisições com instantes mais antigos que a janela são descartadas.

O limite é verificado no início de `check()`, `json()` e `success()`, antes da verificação CSRF. Ao exceder o limite:

- o status HTTP `429` é retornado;
- `check()` responde `{"field": "...", "error": "Muitas requisições. Tente novamente mais tarde."}`;
- `json()` e `success()` respondem `{"errors": {"_rate": "Muitas requisições. Tente novamente mais tarde."}}`.

**Observação:** o controle depende de sessão iniciada; o bucket é compartilhado entre os métodos dentro da mesma requisição/objeto. A validação em tempo real também consome o bucket, portanto dimensione o limite considerando o volume de requisições do formulário.

---

## 🧩 Front-end e JavaScript

### JavaScript inline (padrão) ou externo

O método `scripts()` retorna a configuração da biblioteca e o JavaScript responsável pela validação AJAX.

Modo inline (padrão): o conteúdo de `assets/mgformvalidation.js` é embutido na página.

```php
echo MGFormValidation::scripts();
```

Modo externo: informe a URL pública do arquivo. Nesse caso, o método inclui um script de configuração seguido de `<script src="..."></script>`.

```php
echo MGFormValidation::scripts('/assets/mgformvalidation.js');
```

Recomenda-se adicionar a chamada após o formulário HTML. O JavaScript funciona tanto quando carregado antes quanto depois do documento estar pronto.

**Importante:** o JavaScript incluído suporta apenas formulários com método `POST`, pois utiliza o corpo da requisição no `fetch`. Formulários `GET` não são compatíveis com a validação AJAX da biblioteca.

### Acessibilidade

- Os elementos gerados por `dataError()` possuem `role="alert"`.
- Ao exibir um erro, o campo recebe `aria-invalid="true"` e `aria-describedby` apontando para o elemento de erro (um `id` único é gerado automaticamente quando o elemento ainda não possui um).
- Ao limpar os erros, o atributo `aria-invalid` é removido.
- No envio do formulário, os erros são limpos e, após a resposta com erros, o foco é movido para o primeiro campo inválido visível (campos `type="hidden"`, como `__token`, não recebem `aria-invalid` nem foco).
- Erros globais sem campo correspondente (por exemplo, `__token` em CSRF inválido ou `_rate` em rate limiting) são exibidos em um elemento com o atributo `data-global-error`, quando presente no formulário; na ausência dele, o elemento `data-success` é usado como fallback.

### Loading e prevenção de duplo envio

Durante o envio:

- o formulário recebe `aria-busy="true"` e a classe `mgformvalidation-loading`;
- os botões `button[type="submit"]`, `button:not([type])` e `input[type="submit"]` são desabilitados;
- envios repetidos são ignorados enquanto a requisição está em andamento.

Ao final da requisição (sucesso, erro ou falha de rede), o estado dos botões, `aria-busy` e a classe são restaurados.

### Eventos customizados

Os eventos são disparados no formulário com `bubbles: true`:

| Evento | Quando é disparado | `detail` |
|---|---|---|
| `mgformvalidation:success` | Resposta sem erros de validação | JSON da resposta |
| `mgformvalidation:error` | Resposta com erros de validação | JSON da resposta |
| `mgformvalidation:networkerror` | Falha de rede/processamento da requisição | `{ error: e }` |

Exemplo:

```javascript
document.querySelector('form[data-mgformvalidation]').addEventListener('mgformvalidation:success', function (event) {
    console.log('Sucesso:', event.detail);
});
```

### Mensagem de erro de rede configurável

Por padrão, em falhas de rede é exibida a mensagem `Erro ao processar requisição.` no elemento `data-global-error` (ou em `data-success`, no envio do formulário, quando não houver aquele). Na validação em tempo real, essa mensagem só é exibida se o formulário possuir o elemento `data-global-error`. Ela pode ser alterada no formulário com `data-mgformvalidation-error-message`:

```html
<form method="post" action="" data-mgformvalidation
      data-mgformvalidation-error-message="Não foi possível conectar. Tente novamente.">
```

### CSS opcional

O método estático `styles()` retorna o CSS padrão das classes `.mgformvalidation-error` e `.mgformvalidation-success` dentro de uma tag `<style>`:

```php
echo MGFormValidation::styles();
```

O CSS é opcional; a biblioteca funciona sem ele, e os estilos podem ser personalizados na aplicação.

---

## 🧩 Métodos auxiliares

### `form()`

Cria a abertura do formulário HTML e adiciona automaticamente o token CSRF.

```php
echo MGFormValidation::form('post', '', 'form-contato', 'form-contato');
```

Parâmetros:

| Parâmetro | Descrição |
|---|---|
| `$method` | Método HTTP do formulário. |
| `$action` | Destino do envio dos dados. |
| `$id` | Identificador HTML do formulário (opcional). |
| `$name` | Nome do formulário (opcional). |

Os valores de `$method`, `$action`, `$id` e `$name` são escapados antes de serem inseridos no HTML.

### `dataError()`

Cria um elemento HTML destinado à apresentação de erros de validação.

```php
echo MGFormValidation::dataError('mgformvalidation-error', 'nome');
```

O resultado será:

```html
<div class="mgformvalidation-error" data-error="nome" role="alert"></div>
```

Os valores de `$classname` e `$field` são escapados antes de serem inseridos no HTML.

### `dataSuccess()`

Cria um elemento HTML destinado à apresentação de mensagens de sucesso.

```php
echo MGFormValidation::dataSuccess('mgformvalidation-success');
```

O resultado será:

```html
<div class="mgformvalidation-success" data-success></div>
```

O valor de `$classname` é escapado antes de ser inserido no HTML.

### `endForm()`

Finaliza o formulário HTML.

```php
echo MGFormValidation::endForm();
```

### `scripts()`

Retorna a configuração e o JavaScript responsável pela validação AJAX. Aceita uma URL opcional para carregar o script externo.

```php
echo MGFormValidation::scripts();
echo MGFormValidation::scripts('/assets/mgformvalidation.js');
```

Recomenda-se adicionar essa chamada após o formulário HTML.

### `styles()`

Retorna o CSS padrão da biblioteca dentro de `<style>...</style>`.

```php
echo MGFormValidation::styles();
```

---

## ⚙️ Configurações adicionais

### showError (obsoleto)

Método mantido apenas por compatibilidade.

```php
MGFormValidation::showError();
```

**Observação:** a partir desta versão, o método não expõe mais detalhes da exceção capturada pelo JavaScript ao usuário final, por questão de segurança. A mensagem padrão de falha é exibida.

### jsonSuccessHTML

Permite interpretar a mensagem de sucesso recebida em JSON como HTML.

```php
MGFormValidation::jsonSuccessHTML();
```

Por padrão, a mensagem de sucesso é inserida utilizando `innerText`, tratando o conteúdo como texto simples.

Quando `jsonSuccessHTML()` é habilitado, a biblioteca utiliza `innerHTML` (configuração exposta ao JavaScript via `window.MGFormValidation`). Chame `jsonSuccessHTML()` antes de `scripts()`, pois a configuração é lida no momento em que o script é gerado.

**Atenção:** utilize essa opção somente quando o HTML retornado for confiável e controlado pela aplicação. Não insira conteúdo fornecido diretamente pelo usuário sem sanitização adequada, pois o uso de `innerHTML` pode permitir execução de JavaScript arbitrário (XSS).

---

## 📥 Fontes de dados

O construtor permite receber dados de diferentes fontes.

### POST (padrão)

```php
$mgformvalidation = new MGFormValidation();
```

Por padrão, os dados são obtidos de `$_POST`.

Também é possível especificar explicitamente:

```php
$mgformvalidation = new MGFormValidation(MGFormValidation::METHOD_POST);
```

### GET

```php
$mgformvalidation = new MGFormValidation(MGFormValidation::METHOD_GET);
```

Nesse caso, os dados são obtidos de `$_GET`.

**Nota:** a verificação CSRF lê o token da mesma fonte configurada, portanto o token também deve ser enviado por GET. Ainda assim, recomenda-se POST, pois o token em URL fica exposto em logs/históricos e o envio AJAX da biblioteca utiliza o corpo da requisição. **Importante:** o JavaScript incluído só funciona com formulários `POST`; formulários `GET` não são compatíveis com a validação AJAX da biblioteca.

### Array personalizado

Também é possível fornecer diretamente um array:

```php
$dados = [
    'nome' => 'Nome',
    'email' => 'email@example.com'
];

$mgformvalidation = new MGFormValidation($dados);
```

Essa opção permite utilizar a biblioteca com dados provenientes de outras fontes, desde que sejam fornecidos no formato esperado, incluindo o campo `__token`.

---

## 📌 Considerações importantes

- A validação deve ser realizada no servidor, mesmo quando existe validação em tempo real no navegador.
- O JavaScript facilita a experiência do usuário, mas não substitui as validações do PHP.
- A biblioteca atualmente trabalha com os métodos HTTP POST e GET como fontes de dados. Recomenda-se POST para proteger o token CSRF e permitir o envio AJAX; o JavaScript incluído só suporta formulários POST.
- **Sessão PHP:** inicie a sessão com `session_start()` **antes** de utilizar a biblioteca e antes de gerar o formulário. Essa responsabilidade é do programador; a biblioteca não inicia a sessão automaticamente. Prefira configurar cookies de sessão com `HttpOnly`, `SameSite` e `Secure` (ver seção de configuração segura de sessão).
- A proteção CSRF depende de sessões PHP corretamente configuradas e da chamada obrigatória de `session_start()`.
- Os campos devem possuir atributos `name` correspondentes às chaves definidas em `rules()`.
- Para apresentar mensagens de erro, utilize `dataError()` com o nome correspondente ao campo.
- Para apresentar mensagens de sucesso, utilize `dataSuccess()`.
- A biblioteca utiliza `mb_strlen()` nas regras `min` e `max`, portanto a extensão `mbstring` do PHP deve estar habilitada.
- Ao utilizar `scripts()` no modo inline, o arquivo `assets/mgformvalidation.js` precisa estar acessível no caminho relativo esperado; no modo externo, a URL informada deve apontar para esse arquivo.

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

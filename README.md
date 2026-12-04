# Gerenciamento de Eventos Acadêmicos

Aplicação web para cadastrar, consultar, atualizar e excluir eventos acadêmicos, participantes e inscrições. O projeto usa PHP, PDO, MySQL, HTML e XAMPP.

## Como executar

1. Inicie o Apache e o MySQL pelo painel do XAMPP.
2. No phpMyAdmin, importe o arquivo [`eventosAcademicos.sql`](eventosAcademicos.sql). Ele cria o banco `eventosAcademicos`, suas tabelas e alguns registros iniciais de exemplo.
3. Confira em [`conexao.php`](conexao.php) se o host, a porta, o banco, o usuário e a senha correspondem à sua instalação. A configuração atual usa `localhost`, porta `3307`, banco `eventosAcademicos` e usuário `root` sem senha. A porta do MySQL no XAMPP pode ser diferente; nesse caso, ajuste `$porta`.
4. Abra `http://localhost/Gerenciamento_Eventos_Academicos/` no navegador.

## Estrutura dos dados

O banco possui três tabelas:

- **`eventos`**: `ID` é a chave primária numérica, gerada automaticamente; `nome` e `horario` são obrigatórios.
- **`participantes`**: `CPF` (guardado como texto de 11 caracteres) é a chave primária; `nome`, `email` e `tipo` são obrigatórios.
- **`inscricoes`**: `ID` é gerado automaticamente; `fkParticipante` referencia `participantes.CPF` e `fkEvento` referencia `eventos.ID`.

As chaves estrangeiras garantem que uma inscrição só possa apontar para um participante e um evento existentes. Elas também impedem que se apague um evento ou participante ainda referenciado por uma inscrição.

## Visão geral do fluxo

[`index.php`](index.php) é a página principal e também o ponto de entrada das operações:

1. Carrega [`conexao.php`](conexao.php), que cria a conexão PDO.
2. Em requisições `POST`, lê o campo oculto `acao` e encaminha `cadastrar`, `atualizar` ou `excluir` para [`salvar.php`](salvar.php), [`editar.php`](editar.php) ou [`excluir.php`](excluir.php).
3. Carrega [`listar.php`](listar.php), que executa as consultas e disponibiliza os resultados para a página.
4. Mostra uma mensagem de sucesso ou de erro na página.

Os formulários enviam dados usando `method="post"`. Assim, os dados da operação são enviados no corpo da requisição, e não como parâmetros visíveis na URL. Depois de uma alteração, os scripts usam `header('Location: index.php?...')` e `exit` para voltar à página principal e evitar que uma atualização do navegador repita o envio do formulário.

## C — Create (criar/cadastrar)

O cadastro começa nos formulários de `index.php`. Um campo oculto `acao` define a operação e outro, `tabela`, indica qual entidade será cadastrada. Por exemplo, o formulário de evento envia `acao=cadastrar`, `tabela=eventos`, `nome` e `horario`. O formulário de inscrição envia os identificadores do participante e do evento selecionados.

Em `index.php`, uma sequência de `if` e `elseif` encaminha cada ação para o arquivo correspondente. Em [`salvar.php`](salvar.php), a tabela também é conferida em condições explícitas antes de executar a operação.

O script valida e normaliza os dados antes de gravá-los:

- **Evento:** `trim()` remove espaços extras do nome. O horário recebido do campo HTML `datetime-local`, como `2026-10-10T08:00`, é convertido para o formato de banco (`2026-10-10 08:00:00`) por `str_replace()` e pela inclusão dos segundos quando necessário.
- **Participante:** `preg_match('/^[0-9]{11}$/', $cpf)` exige exatamente 11 algarismos; `trim()` limpa os textos; `filter_var($email, FILTER_VALIDATE_EMAIL)` verifica o formato do e-mail; e os campos obrigatórios não podem ficar vazios.
- **Inscrição:** `ctype_digit()` verifica se o identificador do evento contém apenas algarismos, e a validação do CPF verifica seus 11 algarismos. Os seletores HTML oferecem participantes e eventos já carregados, e as chaves estrangeiras no MySQL fazem a validação final da existência dos registros.

Exemplo da instrução preparada usada para criar um evento:

```php
$consulta = $pdo->prepare(
    'INSERT INTO eventos (nome, horario) VALUES (:nome, :horario)'
);
$consulta->execute(['nome' => $nome, 'horario' => $horario]);
```

`PDO::prepare()` prepara a instrução SQL e os marcadores `:nome` e `:horario` representam valores, que são fornecidos separadamente a `execute()`. Isso evita concatenar o conteúdo digitado pelo usuário diretamente no SQL. A mesma abordagem é usada para criar participantes e inscrições:

```sql
INSERT INTO participantes (CPF, nome, email, tipo)
VALUES (:cpf, :nome, :email, :tipo)

INSERT INTO inscricoes (fkParticipante, fkEvento)
VALUES (:cpf, :idEvento)
```

O banco gera automaticamente o `ID` de eventos e inscrições; por isso esses identificadores não são incluídos nos comandos `INSERT`. Após a execução, `salvar.php` redireciona para `index.php?resultado=cadastrado`.

## R — Read (ler/consultar)

A leitura ocorre sempre que a página principal é carregada. `index.php` inclui [`listar.php`](listar.php), onde cada tabela tem seu próprio comando SQL explícito. Por exemplo:

```php
$eventos = $pdo->query(
    'SELECT ID, nome, horario FROM eventos ORDER BY ID'
)->fetchAll();
```

O arquivo executa consultas equivalentes para participantes e inscrições, guardando os resultados nas variáveis `$participantes` e `$inscricoes`.

`SELECT` escolhe as colunas necessárias, `ORDER BY` mantém uma ordem previsível (por `ID` ou `CPF`), e `fetchAll()` retorna todas as linhas para a página. O modo padrão de busca PDO é `PDO::FETCH_ASSOC`, configurado em `conexao.php`; cada linha pode então ser acessada pelo nome da coluna, como `$registro['nome']`.

Os resultados são exibidos em tabelas HTML. A função `h()` de `index.php` aplica `htmlspecialchars()` aos valores antes de inseri-los no HTML:

```php
function h($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}
```

Isso codifica caracteres especiais no contexto de HTML e evita que conteúdo armazenado seja interpretado como marcação. Também é usada ao montar atributos de campos e opções de seleção. Para preencher o campo `datetime-local`, `index.php` usa `substr()` para limitar o horário à precisão aceita pelo controle e `str_replace()` para trocar o espaço por `T`.

## U — Update (atualizar)

Cada campo que pode ser editado tem um formulário explícito na tabela HTML. Ao clicar em **Salvar**, ele envia `acao=atualizar`, a tabela, a chave primária do registro, o nome do campo e o novo valor. Por exemplo, para alterar o nome de um evento, a requisição inclui `tabela=eventos`, `chave=<ID do evento>`, `campo=nome` e `valor=<novo nome>`.

Em [`editar.php`](editar.php), esses dados são validados antes do `UPDATE`:

1. A tabela, a chave, o campo e o valor devem ser textos válidos, e a chave e o valor não podem estar vazios.
2. Uma sequência explícita de condições reconhece as combinações de tabela e campo permitidas. Assim, apenas os campos mostrados nos formulários podem ser alterados e as chaves primárias não são editadas.
3. Horários recebem a mesma conversão de formato para MySQL usada no cadastro.

Exemplo do comando executado:

```php
$consulta = $pdo->prepare(
    'UPDATE eventos SET nome = :valor WHERE ID = :chave'
);
$consulta->execute(['valor' => $valor, 'chave' => $chave]);
```

O `WHERE` identifica o registro específico pela sua chave; sem ele, o `UPDATE` poderia modificar todas as linhas. Os valores do campo e da chave são enviados como parâmetros preparados. Cada comando SQL escreve diretamente o nome da tabela e da coluna, em vez de montar esses identificadores a partir de dados enviados pelo navegador. Após a execução, a página retorna com `resultado=atualizado`.

## D — Delete (excluir)

Cada linha exibida possui um formulário **Excluir linha**. Ele envia `acao=excluir`, o nome da tabela e a chave primária do registro. A exclusão é imediata ao enviar o formulário; a interface atual não pede confirmação adicional.

Em [`excluir.php`](excluir.php), uma sequência de condições escolhe um comando SQL explícito para cada tabela. A chave é enviada como parâmetro preparado. Por exemplo:

```php
$consulta = $pdo->prepare('DELETE FROM eventos WHERE ID = :chave');
$consulta->execute(['chave' => $chave]);
```

O `WHERE` limita a exclusão ao registro identificado. Após a operação, a página retorna com `resultado=excluido`.

Se a exclusão violar uma chave estrangeira — por exemplo, ao tentar remover um participante com inscrições existentes — o MySQL rejeita a operação. O `PDO` está configurado em `conexao.php` para lançar exceções (`PDO::ERRMODE_EXCEPTION`); `index.php` registra o detalhe técnico com `error_log()` e apresenta uma mensagem explicando que há uma relação entre registros a verificar.

## Validação, configuração e mensagens de erro

- `conexao.php` monta um DSN MySQL usando `utf8mb4`, adequado para armazenar e ler caracteres acentuados, e configura o PDO para lançar exceções e retornar linhas associativas.
- Os scripts de escrita rejeitam tabelas, campos e valores ausentes ou inválidos com `InvalidArgumentException`. `index.php` captura esses erros e mostra a mensagem correspondente.
- Erros de banco são capturados como `PDOException`. Os detalhes ficam no log do servidor; a página mostra uma mensagem simples, ou uma orientação sobre relações entre registros quando o código SQL indica violação de integridade.
- As mensagens de sucesso não aceitam texto livre da URL: `index.php` associa códigos conhecidos (`cadastrado`, `atualizado`, `excluido`) a textos fixos e passa as mensagens por `h()` ao exibi-las.

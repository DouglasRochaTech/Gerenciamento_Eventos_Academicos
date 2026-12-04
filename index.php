<?php
$mensagem = '';
$eventos = [];
$participantes = [];
$inscricoes = [];

//esta parte serve para converter caracteres especiais e evitar problemas de segurança!!! 
function h($valor)
{
    return htmlspecialchars((string) $valor, ENT_QUOTES, 'UTF-8');
}

try {
    require 'conexao.php';

    //checando se o usuário enviou algum formulário, verificando o tipo, e chamando o arquivo correspondente!!!
    if ($_SERVER['REQUEST_METHOD'] === 'POST') {
        $acao = $_POST['acao'] ?? ''; //checa se a variável ação foi enviada

        if ($acao === 'cadastrar') {
            require 'salvar.php';
        } elseif ($acao === 'atualizar') {
            require 'editar.php';
        } elseif ($acao === 'excluir') {
            require 'excluir.php';
        } else {
            throw new InvalidArgumentException('Ação inválida.');
        }
    }

    //tratando o resultado da ação (se houver!?!?!??!), e exibindo a mensagem correspondente na tela
    $resultados = [
        'cadastrado' => 'Cadastro realizado com sucesso!',
        'atualizado' => 'Campo atualizado com sucesso!',
        'excluido' => 'Registro excluído com sucesso!'
    ];
    $resultado = $_GET['resultado'] ?? '';
    if (is_string($resultado) && isset($resultados[$resultado])) {
        $mensagem = $resultados[$resultado];
    }

    //nas linhas abaixo: salvando mensagens de erro relacionadas ao banco de dados ou argumentos inválidos
} catch (InvalidArgumentException $erro) {
    $mensagem = $erro->getMessage();
} catch (PDOException $erro) {
    error_log($erro->getMessage());

    if ($erro->getCode() === '23000') {
        $mensagem = 'A operação viola uma relação entre registros!';
    } else {
        $mensagem = 'Não foi possível acessar ou alterar os dados do banco!';
    }
}

if (isset($pdo)) {
    try {
        require 'listar.php';
    } catch (PDOException $erro) {
        error_log($erro->getMessage());
        $mensagem = 'Não foi possível carregar os dados do banco!';
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Gerenciamento de eventos acadêmicos!!!</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <h1>Gerenciamento de eventos acadêmicos!!!</h1>

    <!--exibindo as mensagens de erro ou sucesso-->
    <?php if ($mensagem !== ''): ?>
        <p><?= h($mensagem) ?></p>
    <?php endif; ?>

    <!--FORMULARIO DE CADASTRO DE EVENTOS_______________________________________________________________________________________________________________________-->
    <h2>Eventos</h2>
    <form method="post" action="index.php">
        <input type="hidden" name="acao" value="cadastrar">
        <input type="hidden" name="tabela" value="eventos">
        <label>
            Nome:
            <input type="text" name="nome" maxlength="100" required>
        </label>
        <label>
            Horário:
            <input type="datetime-local" name="horario" required>
        </label>
        <button type="submit">Cadastrar evento</button>
    </form>

    <!--TABELA DE EVENTOS CADASTRADOS________________________________________________________________________________________________________________________-->
    <table border="1">
        <thead>
            <tr>
                <th>ID</th>
                <th>Nome</th>
                <th>Horário</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($eventos === []): ?>
                <tr><td colspan="4">Nenhum registro.</td></tr>
            <?php else: ?>
                <?php foreach ($eventos as $evento): ?>
                    <tr>
                        <td><?= h($evento['ID']) ?></td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="atualizar">
                                <input type="hidden" name="tabela" value="eventos">
                                <input type="hidden" name="chave" value="<?= h($evento['ID']) ?>">
                                <input type="hidden" name="campo" value="nome">
                                <input type="text" name="valor" value="<?= h($evento['nome']) ?>" required>
                                <button type="submit">Salvar</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="atualizar">
                                <input type="hidden" name="tabela" value="eventos">
                                <input type="hidden" name="chave" value="<?= h($evento['ID']) ?>">
                                <input type="hidden" name="campo" value="horario">
                                <input
                                    type="datetime-local"
                                    name="valor"
                                    value="<?= h(str_replace(' ', 'T', substr($evento['horario'], 0, 16))) ?>"
                                    required
                                >
                                <button type="submit">Salvar</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="tabela" value="eventos">
                                <input type="hidden" name="chave" value="<?= h($evento['ID']) ?>">
                                <button type="submit">Excluir linha</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!--FORMULÁRIO DE CADASTRO DE PARTICIPANTES________________________________________________________________________________________________________________________-->
    <h2>Participantes</h2>
    <form method="post" action="index.php">
        <input type="hidden" name="acao" value="cadastrar">
        <input type="hidden" name="tabela" value="participantes">
        <label>
            CPF (11 números):
            <input type="text" name="CPF" maxlength="11" pattern="[0-9]{11}" required>
        </label>
        <label>
            Nome:
            <input type="text" name="nome" maxlength="100" required>
        </label>
        <label>
            E-mail:
            <input type="email" name="email" maxlength="150" required>
        </label>
        <label>
            Tipo:
            <input type="text" name="tipo" maxlength="50" required>
        </label>
        <button type="submit">Cadastrar participante</button>
    </form>

    <!--TABELA DE PARTICIPANTES CADASTRADOS________________________________________________________________________________________________________________________-->
    <table border="1">
        <thead>
            <tr>
                <th>CPF</th>
                <th>Nome</th>
                <th>E-mail</th>
                <th>Tipo</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($participantes === []): ?>
                <tr><td colspan="5">Nenhum registro.</td></tr>
            <?php else: ?>
                <?php foreach ($participantes as $participante): ?>
                    <tr>
                        <td><?= h($participante['CPF']) ?></td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="atualizar">
                                <input type="hidden" name="tabela" value="participantes">
                                <input type="hidden" name="chave" value="<?= h($participante['CPF']) ?>">
                                <input type="hidden" name="campo" value="nome">
                                <input type="text" name="valor" value="<?= h($participante['nome']) ?>" required>
                                <button type="submit">Salvar</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="atualizar">
                                <input type="hidden" name="tabela" value="participantes">
                                <input type="hidden" name="chave" value="<?= h($participante['CPF']) ?>">
                                <input type="hidden" name="campo" value="email">
                                <input type="email" name="valor" value="<?= h($participante['email']) ?>" required>
                                <button type="submit">Salvar</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="atualizar">
                                <input type="hidden" name="tabela" value="participantes">
                                <input type="hidden" name="chave" value="<?= h($participante['CPF']) ?>">
                                <input type="hidden" name="campo" value="tipo">
                                <input type="text" name="valor" value="<?= h($participante['tipo']) ?>" required>
                                <button type="submit">Salvar</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="tabela" value="participantes">
                                <input type="hidden" name="chave" value="<?= h($participante['CPF']) ?>">
                                <button type="submit">Excluir linha</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>

    <!--FORMULÁRIO DE CADASTRO DE INSCRIÇÕES________________________________________________________________________________________________________________________-->
    <h2>Inscrições</h2>
    <form method="post" action="index.php">
        <input type="hidden" name="acao" value="cadastrar">
        <input type="hidden" name="tabela" value="inscricoes">
        <label>
            Participante:
            <select name="fkParticipante" required>
                <option value="">Selecione</option>
                <?php foreach ($participantes as $participante): ?>
                    <option value="<?= h($participante['CPF']) ?>">
                        <?= h($participante['nome']) ?> (<?= h($participante['CPF']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <label>
            Evento:
            <select name="fkEvento" required>
                <option value="">Selecione</option>
                <?php foreach ($eventos as $evento): ?>
                    <option value="<?= h($evento['ID']) ?>">
                        <?= h($evento['nome']) ?> (ID <?= h($evento['ID']) ?>)
                    </option>
                <?php endforeach; ?>
            </select>
        </label>
        <button type="submit">Cadastrar inscrição</button>
    </form>

    <!--TABELA DE INSCRIÇÕES CADASTRADAS_________________________________________________________________________________________________________________________-->
    <table border="1">
        <thead>
            <tr>
                <th>ID</th>
                <th>CPF do participante</th>
                <th>ID do evento</th>
                <th>Ações</th>
            </tr>
        </thead>
        <tbody>
            <?php if ($inscricoes === []): ?>
                <tr><td colspan="4">Nenhum registro.</td></tr>
            <?php else: ?>
                <?php foreach ($inscricoes as $inscricao): ?>
                    <tr>
                        <td><?= h($inscricao['ID']) ?></td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="atualizar">
                                <input type="hidden" name="tabela" value="inscricoes">
                                <input type="hidden" name="chave" value="<?= h($inscricao['ID']) ?>">
                                <input type="hidden" name="campo" value="fkParticipante">
                                <input type="text" name="valor" value="<?= h($inscricao['fkParticipante']) ?>" required>
                                <button type="submit">Salvar</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="atualizar">
                                <input type="hidden" name="tabela" value="inscricoes">
                                <input type="hidden" name="chave" value="<?= h($inscricao['ID']) ?>">
                                <input type="hidden" name="campo" value="fkEvento">
                                <input type="number" name="valor" min="1" value="<?= h($inscricao['fkEvento']) ?>" required>
                                <button type="submit">Salvar</button>
                            </form>
                        </td>
                        <td>
                            <form method="post" action="index.php">
                                <input type="hidden" name="acao" value="excluir">
                                <input type="hidden" name="tabela" value="inscricoes">
                                <input type="hidden" name="chave" value="<?= h($inscricao['ID']) ?>">
                                <button type="submit">Excluir linha</button>
                            </form>
                        </td>
                    </tr>
                <?php endforeach; ?>
            <?php endif; ?>
        </tbody>
    </table>
</body>
</html>

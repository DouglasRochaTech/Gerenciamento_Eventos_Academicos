<?php
$nomeTabela = $_POST['tabela'] ?? '';
$chave = $_POST['chave'] ?? '';

if (!is_string($nomeTabela) || !is_string($chave) || $chave === '') {
    throw new InvalidArgumentException('Tabela ou chave do registro inválida!');
}

if ($nomeTabela === 'eventos') {
    $sql = 'DELETE FROM eventos WHERE ID = :chave';
} elseif ($nomeTabela === 'participantes') {
    $sql = 'DELETE FROM participantes WHERE CPF = :chave';
} elseif ($nomeTabela === 'inscricoes') {
    $sql = 'DELETE FROM inscricoes WHERE ID = :chave';
} else {
    throw new InvalidArgumentException('Tabela inválida!');
}

$consulta = $pdo->prepare($sql);
$consulta->execute(['chave' => $chave]);

header('Location: index.php?resultado=excluido');
exit;

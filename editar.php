<?php
$nomeTabela = $_POST['tabela'] ?? '';
$chave = $_POST['chave'] ?? '';
$campo = $_POST['campo'] ?? '';
$valor = $_POST['valor'] ?? '';

if (!is_string($nomeTabela) || !is_string($chave) || $chave === '') {
    throw new InvalidArgumentException('Tabela ou chave do registro inválida!');
}

if (!is_string($campo) || !is_string($valor) || trim($valor) === '') {
    throw new InvalidArgumentException('Campo ou valor inválido!');
}

$sql = '';

if ($nomeTabela === 'eventos' && $campo === 'nome') {
    $sql = 'UPDATE eventos SET nome = :valor WHERE ID = :chave';
} elseif ($nomeTabela === 'eventos' && $campo === 'horario') {
    $valor = str_replace('T', ' ', $valor);
    if (strlen($valor) === 16) {
        $valor .= ':00';
    }
    $sql = 'UPDATE eventos SET horario = :valor WHERE ID = :chave';
} elseif ($nomeTabela === 'participantes' && $campo === 'nome') {
    $sql = 'UPDATE participantes SET nome = :valor WHERE CPF = :chave';
} elseif ($nomeTabela === 'participantes' && $campo === 'email') {
    $sql = 'UPDATE participantes SET email = :valor WHERE CPF = :chave';
} elseif ($nomeTabela === 'participantes' && $campo === 'tipo') {
    $sql = 'UPDATE participantes SET tipo = :valor WHERE CPF = :chave';
} elseif ($nomeTabela === 'inscricoes' && $campo === 'fkParticipante') {
    $sql = 'UPDATE inscricoes SET fkParticipante = :valor WHERE ID = :chave';
} elseif ($nomeTabela === 'inscricoes' && $campo === 'fkEvento') {
    $sql = 'UPDATE inscricoes SET fkEvento = :valor WHERE ID = :chave';
} else {
    throw new InvalidArgumentException('Tabela ou campo não editável.');
}

$consulta = $pdo->prepare($sql);
$consulta->execute(['valor' => $valor, 'chave' => $chave]);

header('Location: index.php?resultado=atualizado');
exit;

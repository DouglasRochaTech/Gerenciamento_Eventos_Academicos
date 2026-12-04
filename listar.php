<?php
$eventos = $pdo->query(
    'SELECT ID, nome, horario FROM eventos ORDER BY ID'
)->fetchAll();

$participantes = $pdo->query(
    'SELECT CPF, nome, email, tipo FROM participantes ORDER BY CPF'
)->fetchAll();

$inscricoes = $pdo->query(
    'SELECT ID, fkParticipante, fkEvento FROM inscricoes ORDER BY ID'
)->fetchAll();

//as variáveis aqui passam a fazer parte de index.php!!!!! &eventos, &participantes, &inscricoes são preenchidos com os dados do bd

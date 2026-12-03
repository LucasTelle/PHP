<?php

// Dados de conexão (padrão do XAMPP: usuário root, sem senha)
$host    = 'localhost';
$banco   = 'universidade_helion';
$usuario = 'root';
$senha   = '';
$charset = 'utf8mb4';

$dsn = "mysql:host=$host;dbname=$banco;charset=$charset";

$opcoes = [
    // Erros do banco viram exceções (PDOException), tratadas com try/catch
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    // fetch() e fetchAll() retornam arrays associativos ($linha['nome'])
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    // Prepared statements reais, feitos pelo servidor MySQL
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, $usuario, $senha, $opcoes);
} catch (PDOException $e) {
    // Detalhes técnicos vão para o log do servidor, nunca para o visitante
    error_log('Erro de conexão: ' . $e->getMessage());
    http_response_code(500);
    exit('Não foi possível conectar ao banco de dados. '
       . 'Verifique se o MySQL está ligado e se os dados em config/conexao.php estão corretos.');
}
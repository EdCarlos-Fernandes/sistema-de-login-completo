<?php

ini_set('display_errors', 0);
ini_set('display_startup_errors', 0);
error_reporting(E_ALL);

// auth_check.php abre a sessão, confere o token e cria a conexão PDO ($pdo)
include('../_config/auth_check.php');

header('Content-Type: application/json');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['status' => 'error', 'message' => 'Método de requisição inválido.']);
    exit;
}

$user_id = (int) $_SESSION['user_id'];
$transaction_date = $_POST['transaction_date'] ?? '';
$type = $_POST['transaction_type'] ?? '';
$value = str_replace(',', '.', $_POST['transaction_value'] ?? '');
$description = trim($_POST['transaction_description'] ?? '');

// Validação dos dados
$data = DateTime::createFromFormat('Y-m-d', $transaction_date);
if (!$data || $data->format('Y-m-d') !== $transaction_date) {
    echo json_encode(['status' => 'error', 'message' => 'Informe uma data válida.']);
    exit;
}
if (!in_array($type, ['income', 'expense'], true)) {
    echo json_encode(['status' => 'error', 'message' => 'Escolha se é receita ou despesa.']);
    exit;
}
if (!is_numeric($value) || (float) $value <= 0) {
    echo json_encode(['status' => 'error', 'message' => 'Informe um valor maior que zero.']);
    exit;
}

try {
    $stmt = $pdo->prepare(
        'INSERT INTO transactions (user_id, transaction_date, type, value, description)
         VALUES (:user_id, :transaction_date, :type, :value, :description)'
    );
    $stmt->execute([
        'user_id' => $user_id,
        'transaction_date' => $transaction_date,
        'type' => $type,
        'value' => round((float) $value, 2),
        'description' => $description !== '' ? $description : null,
    ]);
    echo json_encode(['status' => 'success', 'message' => 'Transação adicionada com sucesso!']);
} catch (PDOException $e) {
    error_log('add_transaction: ' . $e->getMessage());
    echo json_encode(['status' => 'error', 'message' => 'Erro ao adicionar a transação.']);
}

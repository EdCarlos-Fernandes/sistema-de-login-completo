<?php
include('../_config/auth_check.php');

$userId = (int) $_SESSION['user_id'];

function brl(float $valor): string
{
    return 'R$ ' . number_format($valor, 2, ',', '.');
}

// Totais do usuário
$stmt = $pdo->prepare(
    "SELECT COALESCE(SUM(CASE WHEN type = 'income' THEN value END), 0) AS receitas,
            COALESCE(SUM(CASE WHEN type = 'expense' THEN value END), 0) AS despesas
       FROM transactions WHERE user_id = :id"
);
$stmt->execute(['id' => $userId]);
$totais = $stmt->fetch(PDO::FETCH_ASSOC);
$receitas = (float) $totais['receitas'];
$despesas = (float) $totais['despesas'];
$saldo = $receitas - $despesas;

// Receitas e despesas por mês (últimos 6 meses) para o gráfico
$stmt = $pdo->prepare(
    "SELECT DATE_FORMAT(transaction_date, '%m/%Y') AS mes,
            SUM(CASE WHEN type = 'income' THEN value ELSE 0 END) AS receitas,
            SUM(CASE WHEN type = 'expense' THEN value ELSE 0 END) AS despesas
       FROM transactions
      WHERE user_id = :id AND transaction_date >= DATE_SUB(CURDATE(), INTERVAL 6 MONTH)
      GROUP BY DATE_FORMAT(transaction_date, '%Y-%m'), mes
      ORDER BY DATE_FORMAT(transaction_date, '%Y-%m')"
);
$stmt->execute(['id' => $userId]);
$porMes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Últimas transações
$stmt = $pdo->prepare(
    'SELECT transaction_date, type, value, description
       FROM transactions WHERE user_id = :id
      ORDER BY transaction_date DESC, id DESC LIMIT 5'
);
$stmt->execute(['id' => $userId]);
$ultimas = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="pt-br">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard</title>
    <link href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css" rel="stylesheet">
    <script src="https://cdn.jsdelivr.net/npm/chart.js@3.9.1/dist/chart.min.js"></script>
    <style>
        .section-header {
            margin-bottom: 30px;
            border-bottom: 2px solid #ddd;
            padding-bottom: 10px;
        }
        .card {
            margin-bottom: 20px;
        }
        .financial-summary {
            display: flex;
            justify-content: space-between;
            align-items: center;
        }
        .financial-summary div {
            flex: 1;
            text-align: center;
            padding: 10px;
            border: 1px solid #ddd;
            border-radius: 5px;
        }
        .chart-container {
            position: relative;
            height: 190px; /* Altura fixa para o gráfico */
            width: 100%;
        }
        #financialChart {
            height: 100%; /* Ajusta a altura do canvas para 100% do container */
            width: 100%; /* Ajusta a largura do canvas para 100% do container */
        }
        .modal-content {
            padding: 20px;
        }
        /* Celular: resumo financeiro empilhado e cabeçalho que quebra linha */
        @media (max-width: 576px) {
            .container.mt-5 {
                margin-top: 24px !important;
            }
            .section-header {
                flex-wrap: wrap;
                gap: 12px;
                align-items: center;
            }
            .section-header .btn {
                width: 100%;
            }
            .financial-summary {
                flex-direction: column;
                align-items: stretch;
                gap: 10px;
            }
            .chart-container {
                height: 240px;
            }
            .navbar {
                flex-wrap: nowrap;
            }
        }
    </style>
</head>
<body>
    <nav class="navbar navbar-expand-lg navbar-light bg-light">
        <!-- <a class="navbar-brand" href="#">Dashboard</a> -->
        <span class="navbar-text mr-3">Olá, <?php echo $username; ?></span>
        <div class="ml-auto">
            <a href="./logout.php" class="btn btn-danger">Sair</a>
        </div>
    </nav>

    <div class="container mt-5">
        <!-- Seção Visão Geral das Finanças -->
        <section class="d-flex justify-content-between section-header">
            <h2>Visão Geral das Finanças</h2>
            <button class="btn btn-primary" data-toggle="modal" data-target="#addTransactionModal">Adicionar Transação</button>
        </section>

        <!-- Modal Adicionar Transação -->
        <div class="modal fade" id="addTransactionModal" tabindex="-1" role="dialog" aria-labelledby="addTransactionModalLabel" aria-hidden="true">
            <div class="modal-dialog" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="addTransactionModalLabel">Adicionar Transação</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">

                    <form id="transactionForm">
                        <div class="form-group">
                            <label for="transactionDate">Data</label>
                            <input type="date" class="form-control" id="transactionDate" name="transaction_date" required>
                        </div>
                        <div class="form-group">
                            <label for="transactionType">Tipo</label>
                            <select class="form-control" id="transactionType" name="transaction_type" required>
                                <option value="income">Receita</option>
                                <option value="expense">Despesa</option>
                            </select>
                        </div>
                        <div class="form-group">
                            <label for="transactionValue">Valor</label>
                            <input type="number" class="form-control" id="transactionValue" name="transaction_value" step="0.01" required>
                        </div>
                        <div class="form-group">
                            <label for="transactionDescription">Descrição</label>
                            <textarea class="form-control" id="transactionDescription" name="transaction_description" rows="3"></textarea>
                        </div>
                        <button type="submit" class="btn btn-primary">Salvar Transação</button>
                    </form>

                    </div>
                </div>
            </div>
        </div>
        <!-- fim do Modal -->

        <section>
            <div class="mb-4">
                <div class="financial-summary">
                    <div>
                        <h5>Saldo Total</h5>
                        <p><?php echo brl($saldo); ?></p>
                    </div>
                    <div>
                        <h5>Receitas</h5>
                        <p><?php echo brl($receitas); ?></p>
                    </div>
                    <div>
                        <h5>Despesas</h5>
                        <p><?php echo brl($despesas); ?></p>
                    </div>
                </div>
            </div>

            <div class="card">
                <div class="card-body">
                    <h5 class="card-title">Gráfico de Receitas e Despesas</h5>
                    <div class="chart-container">
                        <canvas id="financialChart"></canvas>
                    </div>
                </div>
            </div>
        </section>

        <!-- Outras seções do dashboard -->
        <section class="section-header">
            <h2>Gerenciamento de Transações</h2>
        </section>
        <section class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Últimas transações</h5>
                        <?php if (!$ultimas): ?>
                            <p class="card-text text-muted">Nenhuma transação ainda. Use o botão Adicionar Transação.</p>
                        <?php else: ?>
                            <ul class="list-unstyled mb-0">
                                <?php foreach ($ultimas as $t): ?>
                                    <li class="d-flex justify-content-between border-bottom py-1">
                                        <span><?php echo date('d/m', strtotime($t['transaction_date'])); ?>
                                            <?php echo htmlspecialchars($t['description'] ?? '', ENT_QUOTES, 'UTF-8'); ?></span>
                                        <strong class="<?php echo $t['type'] === 'income' ? 'text-success' : 'text-danger'; ?>">
                                            <?php echo ($t['type'] === 'income' ? '+ ' : '- ') . brl((float) $t['value']); ?>
                                        </strong>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </section>

        <section class="section-header">
            <h2>Categorias de Despesas e Receitas</h2>
        </section>
        <section class="row">
            <div class="col-md-4">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Gerenciar Categorias</h5>
                        <button class="btn btn-secondary">Adicionar Categoria</button>
                    </div>
                </div>
            </div>
        </section>

        <section class="section-header">
            <h2>Orçamentos e Metas</h2>
        </section>
        <section class="row">
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Criar Orçamentos</h5>
                        <button class="btn btn-info">Criar Orçamento</button>
                    </div>
                </div>
            </div>
            <div class="col-md-6">
                <div class="card">
                    <div class="card-body">
                        <h5 class="card-title">Definir Metas Financeiras</h5>
                        <button class="btn btn-success">Definir Meta</button>
                    </div>
                </div>
            </div>
        </section>
    </div>


    <script src="https://code.jquery.com/jquery-3.5.1.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>
    <script>
        var ctx = document.getElementById('financialChart').getContext('2d');
        var financialChart = new Chart(ctx, {
            type: 'line',
            data: {
                labels: <?php echo json_encode(array_column($porMes, 'mes')); ?>,
                datasets: [
                    {
                        label: 'Receitas',
                        data: <?php echo json_encode(array_map('floatval', array_column($porMes, 'receitas'))); ?>,
                        borderColor: 'rgba(75, 192, 192, 1)',
                        borderWidth: 2,
                        fill: false
                    },
                    {
                        label: 'Despesas',
                        data: <?php echo json_encode(array_map('floatval', array_column($porMes, 'despesas'))); ?>,
                        borderColor: 'rgba(255, 99, 132, 1)',
                        borderWidth: 2,
                        fill: false
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                var label = context.dataset.label || '';
                                if (label) {
                                    label += ': R$' + context.raw.toFixed(2);
                                }
                                return label;
                            }
                            
                        },
                        intersect: false, // Mostra o tooltip ao passar o mouse sobre qualquer parte da área do gráfico
                        mode: 'index' // Exibe as informações para todos os datasets ao passar o mouse
                    }
                },
                scales: {
                    x: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Mês'
                        }
                    },
                    y: {
                        beginAtZero: true,
                        title: {
                            display: true,
                            text: 'Valor'
                        }
                    }
                }
            }
        });

        
    </script>
    <script>
        $(document).ready(function() {
            $('#transactionForm').on('submit', function(e) {
                e.preventDefault();

                $.ajax({
                    type: 'POST',
                    url: '../_config/add_transaction.php',
                    data: $(this).serialize(),
                    dataType: 'json',
                    success: function(response) {
                        console.log('Resposta:', response); // Adicione isto para verificar a resposta
                        if (response.status === 'success') {
                            $('#addTransactionModal').modal('hide');
                            location.reload(); // atualiza totais, gráfico e últimas transações
                        } else {
                            alert('Erro: ' + response.message);
                        }
                    },
                    error: function(xhr, status, error) {
                        console.error('Status:', status);
                        console.error('Error:', error);
                        alert('Erro na requisição.');
                    }
                });
            });
        });
    </script>


</body>
</html>

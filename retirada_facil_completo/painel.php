<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
require 'config/conexao.php';
$aviso = '';

if (isset($_GET['concluir_reserva'])) {
    $id_res = (int)$_GET['concluir_reserva'];
    $pdo->prepare("UPDATE VENDAS SET status_pedido = 'CONCLUIDA' WHERE id_venda = ?")->execute([$id_res]);
    $aviso = "<div class='alerta sucesso'>✅ Retirada do pedido #{$id_res} concluída no balcão!</div>";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && !empty($_POST['codigo_bipado'])) {
    $codigo = trim($_POST['codigo_bipado']);

    $stmt = $pdo->prepare("SELECT * FROM PRODUTOS WHERE codigo_barras = ?");
    $stmt->execute([$codigo]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$produto) {
        $aviso = "<div class='alerta erro'>❌ Código <strong>{$codigo}</strong> não encontrado no sistema!</div>";
    } elseif ($produto['estoque_atual'] <= 0) {
        $aviso = "<div class='alerta erro'>⚠️ O produto <strong>{$produto['nome']}</strong> está sem estoque!</div>";
    } else {
        $pdo->prepare("UPDATE PRODUTOS SET estoque_atual = estoque_atual - 1 WHERE id_produto = ?")->execute([$produto['id_produto']]);

        $venda = $pdo->prepare("INSERT INTO VENDAS (id_usuario, origem, forma_pagamento, status_pedido, valor_total) VALUES (?, 'BALCAO', 'PIX', 'CONCLUIDA', ?)");
        $venda->execute([$_SESSION['usuario_id'], $produto['preco_venda']]);
        $id_venda = $pdo->lastInsertId();

        $item = $pdo->prepare("INSERT INTO ITENS_VENDA (id_venda, id_produto, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, ?, ?)");
        $item->execute([$id_venda, $produto['id_produto'], $produto['preco_venda'], $produto['preco_venda']]);

        $aviso = "<div class='alerta sucesso'>✅ Venda bipada: <strong>{$produto['nome']} (Tam. {$produto['numeracao']})</strong> — Estoque atualizado!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Painel Operacional - Shoes Elton</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body>
    <header>
        <h2>📦 Painel de Bipagem e Gestão</h2>
        <div>
            <a href="cadastrar_produto.php">+ Cadastrar Produto</a>
            <a href="fiado.php">💳 Controle de Fiado</a>
            <a href="index.php">Ver Vitrine</a>
            <a href="logout.php" style="color: #f87171;">Sair</a>
        </div>
    </header>

    <div class="container">
        <?= $aviso ?>

        <div class="card">
            <h3>Leitor de Código de Barras (Baixa Automática)</h3>
            <p style="color:#64748b;">Clique no campo abaixo e passe o leitor na etiqueta para registrar a venda:</p>
            <form method="POST">
                <input type="text" name="codigo_bipado" class="input-bip" placeholder="Aguardando leitura do código de barras..." autofocus required>
            </form>
        </div>

        <div class="card">
            <h3>Reservas Aguardando Retirada (Feitas pelo Site)</h3>
            <table>
                <thead>
                    <tr>
                        <th>Pedido #</th>
                        <th>Cliente</th>
                        <th>WhatsApp</th>
                        <th>Valor Total</th>
                        <th>Data</th>
                        <th>Ação</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $reservas = $pdo->query("
                        SELECT v.id_venda, v.valor_total, v.data_venda, c.nome, c.telefone 
                        FROM VENDAS v 
                        LEFT JOIN CLIENTES c ON v.id_cliente = c.id_cliente 
                        WHERE v.status_pedido = 'AGUARDANDO_RETIRADA' 
                        ORDER BY v.id_venda DESC
                    ");
                    while ($r = $reservas->fetch(PDO::FETCH_ASSOC)):
                    ?>
                    <tr>
                        <td><strong>#<?= $r['id_venda'] ?></strong></td>
                        <td><?= htmlspecialchars($r['nome'] ?? 'Cliente Site') ?></td>
                        <td><?= htmlspecialchars($r['telefone'] ?? '-') ?></td>
                        <td><strong>R$ <?= number_format($r['valor_total'], 2, ',', '.') ?></strong></td>
                        <td><?= date('d/m/Y H:i', strtotime($r['data_venda'])) ?></td>
                        <td>
                            <a href="painel.php?concluir_reserva=<?= $r['id_venda'] ?>" class="btn" style="background:#16a34a; padding:6px 10px; font-size:0.85rem;">
                                Entregar / Baixar
                            </a>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

        <div class="card">
            <h3>Estoque Atual Cadastrado</h3>
            <table>
                <thead>
                    <tr>
                        <th>Cód. Barras</th>
                        <th>Produto</th>
                        <th>Categoria</th>
                        <th>Tam.</th>
                        <th>Preço</th>
                        <th>Estoque</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $stmt = $pdo->query("SELECT * FROM PRODUTOS ORDER BY id_produto DESC");
                    while ($p = $stmt->fetch(PDO::FETCH_ASSOC)):
                    ?>
                    <tr>
                        <td><?= htmlspecialchars($p['codigo_barras']) ?></td>
                        <td><?= htmlspecialchars($p['nome']) ?></td>
                        <td><?= htmlspecialchars($p['categoria']) ?></td>
                        <td><span class="badge-tam"><?= htmlspecialchars($p['numeracao']) ?></span></td>
                        <td>R$ <?= number_format($p['preco_venda'], 2, ',', '.') ?></td>
                        <td><strong><?= $p['estoque_atual'] ?> un.</strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

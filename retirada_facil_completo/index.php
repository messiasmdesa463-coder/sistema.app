<?php
require 'config/conexao.php';
$msg_reserva = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['id_produto'])) {
    $id_produto = (int)$_POST['id_produto'];
    $nome_cliente = trim($_POST['nome_cliente']);
    $telefone = trim($_POST['telefone']);

    $stmt = $pdo->prepare("SELECT * FROM PRODUTOS WHERE id_produto = ? AND estoque_atual > 0");
    $stmt->execute([$id_produto]);
    $prod = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($prod) {
        $cli = $pdo->prepare("INSERT INTO CLIENTES (nome, telefone) VALUES (?, ?)");
        $cli->execute([$nome_cliente, $telefone]);
        $id_cliente = $pdo->lastInsertId();

        $venda = $pdo->prepare("INSERT INTO VENDAS (id_cliente, origem, forma_pagamento, status_pedido, valor_total) VALUES (?, 'SITE_RETIRADA', 'PIX', 'AGUARDANDO_RETIRADA', ?)");
        $venda->execute([$id_cliente, $prod['preco_venda']]);
        $id_venda = $pdo->lastInsertId();

        $item = $pdo->prepare("INSERT INTO ITENS_VENDA (id_venda, id_produto, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, ?, ?)");
        $item->execute([$id_venda, $id_produto, $prod['preco_venda'], $prod['preco_venda']]);

        $upd = $pdo->prepare("UPDATE PRODUTOS SET estoque_atual = estoque_atual - 1 WHERE id_produto = ?");
        $upd->execute([$id_produto]);

        $msg_reserva = "✅ Reserva #{$id_venda} confirmada para {$nome_cliente}! Seu item ({$prod['nome']} - Tam. {$prod['numeracao']}) já está separado na loja.";
    }
}

$filtro_tam = isset($_GET['tam']) ? trim($_GET['tam']) : '';
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retirada Fácil | Shoes Elton & Moda</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body>
    <header>
        <h2>🛍️ Retirada Fácil | Shoes Elton</h2>
        <a href="login.php">Área da Loja</a>
    </header>

    <div class="container">
        <?php if ($msg_reserva): ?>
            <div class="alerta sucesso"><?= $msg_reserva ?></div>
        <?php endif; ?>

        <div class="card">
            <h3>Escolha seus produtos online e retire na loja sem fila</h3>
            <p style="color:#64748b; margin-top:4px;">Filtrar por numeração / tamanho disponível:</p>
            <div class="filtros">
                <a href="index.php" class="filtro-btn <?= $filtro_tam === '' ? 'ativo' : '' ?>">Todos</a>
                <?php
                $tamanhos = $pdo->query("SELECT DISTINCT numeracao FROM PRODUTOS WHERE estoque_atual > 0 ORDER BY numeracao ASC");
                while ($t = $tamanhos->fetch(PDO::FETCH_ASSOC)):
                ?>
                    <a href="index.php?tam=<?= urlencode($t['numeracao']) ?>" class="filtro-btn <?= $filtro_tam === $t['numeracao'] ? 'ativo' : '' ?>">
                        Tam. <?= htmlspecialchars($t['numeracao']) ?>
                    </a>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="grid-produtos">
            <?php
            if ($filtro_tam !== '') {
                $stmt = $pdo->prepare("SELECT * FROM PRODUTOS WHERE disponivel_online = 1 AND estoque_atual > 0 AND numeracao = ?");
                $stmt->execute([$filtro_tam]);
            } else {
                $stmt = $pdo->query("SELECT * FROM PRODUTOS WHERE disponivel_online = 1 AND estoque_atual > 0 ORDER BY id_produto DESC");
            }

            while ($prod = $stmt->fetch(PDO::FETCH_ASSOC)):
                $foto = !empty($prod['foto_url']) ? $prod['foto_url'] : 'https://images.unsplash.com/photo-1542291026-7eec264c27ff?w=500&q=80';
            ?>
            <div class="produto-card">
                <img src="<?= htmlspecialchars($foto) ?>" alt="<?= htmlspecialchars($prod['nome']) ?>" class="img-calcado">
                <h4><?= htmlspecialchars($prod['nome']) ?></h4>
                <p style="margin: 6px 0;">
                    <?= htmlspecialchars($prod['marca']) ?> • <span class="badge-tam">Tam. <?= htmlspecialchars($prod['numeracao']) ?></span>
                </p>
                <p style="font-size: 0.85rem; color: #64748b;">Cor: <?= htmlspecialchars($prod['cor']) ?> | Restam: <?= $prod['estoque_atual'] ?> un.</p>
                <p class="preco">R$ <?= number_format($prod['preco_venda'], 2, ',', '.') ?></p>
                <button class="btn" style="width:100%;" onclick="abrirModal(<?= $prod['id_produto'] ?>, '<?= htmlspecialchars($prod['nome']) ?> - Tam. <?= htmlspecialchars($prod['numeracao']) ?>')">
                    Reservar p/ Retirada
                </button>
            </div>
            <?php endwhile; ?>
        </div>
    </div>

    <div id="modalReserva" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); justify-content:center; align-items:center;">
        <div class="card" style="width:90%; max-width:400px;">
            <h3 style="margin-bottom:10px;">Confirmar Retirada na Loja</h3>
            <p id="tituloProdutoModal" style="color:#2563eb; font-weight:bold; margin-bottom:15px;"></p>
            <form method="POST">
                <input type="hidden" name="id_produto" id="inputIdProduto">
                <label>Seu Nome Completo:</label>
                <input type="text" name="nome_cliente" required>
                <label>Seu WhatsApp:</label>
                <input type="text" name="telefone" placeholder="(11) 99999-9999" required>
                <button type="submit" class="btn" style="width:100%;">Confirmar Reserva</button>
                <button type="button" onclick="document.getElementById('modalReserva').style.display='none'" style="width:100%; margin-top:8px; padding:10px; background:#e2e8f0; border:none; border-radius:6px; cursor:pointer; font-weight:bold;">Cancelar</button>
            </form>
        </div>
    </div>

    <script>
        function abrirModal(id, nome) {
            document.getElementById('inputIdProduto').value = id;
            document.getElementById('tituloProdutoModal').innerText = nome;
            document.getElementById('modalReserva').style.display = 'flex';
        }
    </script>
</body>
</html>

<?php
session_start();
require 'config/conexao.php';

if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}

$msg = '';

if (isset($_POST['acao']) && $_POST['acao'] === 'novo_cliente') {
    $nome = trim($_POST['nome']);
    $cpf = trim($_POST['cpf']);
    $telefone = preg_replace('/\D/', '', $_POST['telefone']);
    $limite = str_replace(',', '.', $_POST['limite_fiado']);

    $stmt = $pdo->prepare("INSERT INTO CLIENTES (nome, cpf, telefone, limite_fiado, saldo_devedor) VALUES (?, ?, ?, ?, 0.00)");
    $stmt->execute([$nome, $cpf, $telefone, $limite]);
    $msg = "<div class='alerta sucesso'>✅ Cliente <strong>{$nome}</strong> cadastrado com limite de R$ {$limite}!</div>";
}

if (isset($_POST['acao']) && $_POST['acao'] === 'movimentar') {
    $id_cliente = (int)$_POST['id_cliente'];
    $tipo = $_POST['tipo'];
    $valor = (float)str_replace(',', '.', $_POST['valor']);
    $obs = trim($_POST['observacao']);

    $cli = $pdo->prepare("SELECT * FROM CLIENTES WHERE id_cliente = ?");
    $cli->execute([$id_cliente]);
    $dados_cli = $cli->fetch(PDO::FETCH_ASSOC);

    if ($tipo === 'COMPRA_FIADO') {
        $novo_saldo = $dados_cli['saldo_devedor'] + $valor;
        if ($novo_saldo > $dados_cli['limite_fiado']) {
            $msg = "<div class='alerta erro'>❌ Bloqueado! Essa compra ultrapassa o limite de R$ " . number_format($dados_cli['limite_fiado'], 2, ',', '.') . " do cliente.</div>";
        } else {
            $pdo->prepare("UPDATE CLIENTES SET saldo_devedor = ? WHERE id_cliente = ?")->execute([$novo_saldo, $id_cliente]);
            $pdo->prepare("INSERT INTO MOVIMENTACOES_FIADO (id_cliente, tipo, valor, observacao) VALUES (?, 'COMPRA_FIADO', ?, ?)")->execute([$id_cliente, $valor, $obs]);
            $msg = "<div class='alerta sucesso'>✅ Compra fiado de R$ " . number_format($valor, 2, ',', '.') . " registrada!</div>";
        }
    } else {
        $novo_saldo = max(0, $dados_cli['saldo_devedor'] - $valor);
        $pdo->prepare("UPDATE CLIENTES SET saldo_devedor = ? WHERE id_cliente = ?")->execute([$novo_saldo, $id_cliente]);
        $pdo->prepare("INSERT INTO MOVIMENTACOES_FIADO (id_cliente, tipo, valor, observacao) VALUES (?, 'PAGAMENTO_PARCIAL', ?, ?)")->execute([$id_cliente, $valor, $obs]);
        $msg = "<div class='alerta sucesso'>✅ Pagamento de R$ " . number_format($valor, 2, ',', '.') . " abatido da dívida!</div>";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Controle de Fiado - Shoes Elton</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body>
    <header>
        <h2>💳 Controle de Crediário e Fiado</h2>
        <div>
            <a href="painel.php">← Voltar ao Painel</a>
            <a href="logout.php" style="color:#f87171;">Sair</a>
        </div>
    </header>

    <div class="container">
        <?= $msg ?>

        <div style="display:flex; gap:20px; flex-wrap:wrap;">
            <div class="card" style="flex:1; min-width:300px;">
                <h3 style="margin-bottom:12px;">+ Cadastrar Cliente Fiado</h3>
                <form method="POST">
                    <input type="hidden" name="acao" value="novo_cliente">
                    <label>Nome Completo:</label>
                    <input type="text" name="nome" required>
                    <label>CPF:</label>
                    <input type="text" name="cpf" placeholder="000.000.000-00">
                    <label>WhatsApp (com DDD):</label>
                    <input type="text" name="telefone" placeholder="11999998888" required>
                    <label>Limite de Crédito (R$):</label>
                    <input type="text" name="limite_fiado" value="300.00" required>
                    <button type="submit" class="btn" style="width:100%;">Salvar Cliente</button>
                </form>
            </div>

            <div class="card" style="flex:1; min-width:300px;">
                <h3 style="margin-bottom:12px;">Lançar Compra ou Pagamento</h3>
                <form method="POST">
                    <input type="hidden" name="acao" value="movimentar">
                    <label>Selecione o Cliente:</label>
                    <select name="id_cliente" required>
                        <?php
                        $lista = $pdo->query("SELECT * FROM CLIENTES ORDER BY nome ASC");
                        while ($c = $lista->fetch(PDO::FETCH_ASSOC)):
                        ?>
                        <option value="<?= $c['id_cliente'] ?>">
                            <?= htmlspecialchars($c['nome']) ?> (Deve: R$ <?= number_format($c['saldo_devedor'], 2, ',', '.') ?>)
                        </option>
                        <?php endwhile; ?>
                    </select>

                    <label>Tipo de Lançamento:</label>
                    <select name="tipo" required>
                        <option value="COMPRA_FIADO">➕ Nova Compra no Fiado (Aumenta Dívida)</option>
                        <option value="PAGAMENTO_PARCIAL">➖ Receber Pagamento (Abate Dívida)</option>
                    </select>

                    <label>Valor (R$):</label>
                    <input type="text" name="valor" placeholder="150.00" required>

                    <label>Observação (ex: Tênis Nike Tam 40):</label>
                    <input type="text" name="observacao">

                    <button type="submit" class="btn" style="width:100%; background:#16a34a;">Confirmar Lançamento</button>
                </form>
            </div>
        </div>

        <div class="card">
            <h3>Carteira de Clientes e Saldos</h3>
            <table>
                <thead>
                    <tr>
                        <th>Cliente</th>
                        <th>WhatsApp</th>
                        <th>Limite</th>
                        <th>Saldo Devedor</th>
                        <th>Cobrança Rápida</th>
                    </tr>
                </thead>
                <tbody>
                    <?php
                    $clientes = $pdo->query("SELECT * FROM CLIENTES ORDER BY saldo_devedor DESC");
                    while ($cli = $clientes->fetch(PDO::FETCH_ASSOC)):
                        $zap = preg_replace('/\D/', '', $cli['telefone']);
                        $texto_zap = urlencode("Olá {$cli['nome']}, aqui é da loja! Passando para lembrar do seu saldo em aberto de R$ " . number_format($cli['saldo_devedor'], 2, ',', '.') . ".");
                    ?>
                    <tr>
                        <td><strong><?= htmlspecialchars($cli['nome']) ?></strong></td>
                        <td><?= htmlspecialchars($cli['telefone']) ?></td>
                        <td>R$ <?= number_format($cli['limite_fiado'], 2, ',', '.') ?></td>
                        <td style="color: <?= $cli['saldo_devedor'] > 0 ? '#dc2626' : '#16a34a' ?>; font-weight:bold;">
                            R$ <?= number_format($cli['saldo_devedor'], 2, ',', '.') ?>
                        </td>
                        <td>
                            <?php if ($cli['saldo_devedor'] > 0): ?>
                                <a href="https://wa.me/55<?= $zap ?>?text=<?= $texto_zap ?>" target="_blank" class="btn" style="background:#25D366; padding:6px 12px; font-size:0.85rem;">
                                    Cobrar no WhatsApp
                                </a>
                            <?php else: ?>
                                <span style="color:#64748b;">Em dia ✅</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>

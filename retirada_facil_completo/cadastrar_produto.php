<?php
session_start();
if (!isset($_SESSION['usuario_id'])) {
    header("Location: login.php");
    exit;
}
require 'config/conexao.php';
$mensagem = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $codigo = trim($_POST['codigo_barras']);
    $nome = trim($_POST['nome']);
    $marca = trim($_POST['marca']);
    $categoria = trim($_POST['categoria']);
    $numeracao = trim($_POST['numeracao']);
    $cor = trim($_POST['cor']);
    $custo = str_replace(',', '.', $_POST['preco_custo']);
    $venda = str_replace(',', '.', $_POST['preco_venda']);
    $qtd = (int)$_POST['estoque_atual'];

    $foto_url = '';
    if (!empty($_FILES['foto']['name'])) {
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        $extensao = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nome_arquivo = 'uploads/' . uniqid('item_') . '.' . $extensao;
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $nome_arquivo)) {
            $foto_url = $nome_arquivo;
        }
    }

    $check = $pdo->prepare("SELECT id_produto FROM PRODUTOS WHERE codigo_barras = ?");
    $check->execute([$codigo]);
    $existe = $check->fetch();

    if ($existe) {
        $upd = $pdo->prepare("UPDATE PRODUTOS SET estoque_atual = estoque_atual + ? WHERE codigo_barras = ?");
        $upd->execute([$qtd, $codigo]);
        $mensagem = "✅ Produto já existia! Foram adicionadas +{$qtd} unidades ao estoque.";
    } else {
        $sql = "INSERT INTO PRODUTOS (codigo_barras, nome, marca, categoria, numeracao, cor, preco_custo, preco_venda, estoque_atual, foto_url) 
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([$codigo, $nome, $marca, $categoria, $numeracao, $cor, $custo, $venda, $qtd, $foto_url]);
        $mensagem = "✅ Novo produto cadastrado com sucesso!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Cadastrar Produto - Shoes Elton</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body>
    <header>
        <h2>🛍️ Cadastro de Estoque</h2>
        <a href="painel.php">← Voltar ao Painel</a>
    </header>

    <div class="container" style="max-width: 620px;">
        <div class="card">
            <?php if ($mensagem): ?>
                <div class="alerta sucesso"><?= $mensagem ?></div>
            <?php endif; ?>

            <form method="POST" enctype="multipart/form-data">
                <label>Código de Barras (Passe o leitor aqui):</label>
                <input type="text" name="codigo_barras" required autofocus>

                <label>Nome do Produto (Calçado, Roupa ou Acessório):</label>
                <input type="text" name="nome" placeholder="Ex: Tênis Runner Pro / Camiseta Oversized" required>

                <label>Foto do Produto (Opcional):</label>
                <input type="file" name="foto" accept="image/*" style="background:#f8fafc;">

                <div style="display:flex; gap:10px;">
                    <div style="flex:1;">
                        <label>Marca:</label>
                        <input type="text" name="marca" placeholder="Ex: Nike">
                    </div>
                    <div style="flex:1;">
                        <label>Categoria:</label>
                        <input type="text" name="categoria" placeholder="Calçados / Roupas / Variedades">
                    </div>
                </div>

                <div style="display:flex; gap:10px;">
                    <div style="flex:1;">
                        <label>Numeração / Tamanho:</label>
                        <input type="text" name="numeracao" placeholder="Ex: 40, P, M, G, GG" required>
                    </div>
                    <div style="flex:1;">
                        <label>Cor:</label>
                        <input type="text" name="cor" placeholder="Ex: Preto">
                    </div>
                </div>

                <div style="display:flex; gap:10px;">
                    <div style="flex:1;">
                        <label>Preço de Custo (R$):</label>
                        <input type="text" name="preco_custo" placeholder="90.00" required>
                    </div>
                    <div style="flex:1;">
                        <label>Preço de Venda (R$):</label>
                        <input type="text" name="preco_venda" placeholder="179.90" required>
                    </div>
                    <div style="flex:1;">
                        <label>Quantidade:</label>
                        <input type="number" name="estoque_atual" value="1" min="1" required>
                    </div>
                </div>

                <button type="submit" class="btn" style="width:100%; margin-top:10px;">Salvar no Estoque</button>
            </form>
        </div>
    </div>
</body>
</html>

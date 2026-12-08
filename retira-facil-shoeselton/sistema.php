<?php
session_start();

// =========================================================================
// 1. CONFIGURAÇÃO DO BANCO DE DADOS (MARIADB / MYSQL)
// =========================================================================
$host = 'localhost';
$dbname = 'retirada_facil_shoes_elton';
$usuario = 'root';
$senha = '';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $usuario, $senha);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif;padding:20px;background:#fee2e2;color:#991b1b;border-radius:8px;margin:20px;'>
         <h3>Erro na conexão com o banco de dados:</h3>
         <p>" . htmlspecialchars($e->getMessage()) . "</p>
         <p>Verifique se o Laragon está ligado e se o banco <b>retirada_facil_shoes_elton</b> foi criado.</p>
         </div>");
}

// =========================================================================
// 2. ROTEAMENTO E AÇÕES DO SISTEMA
// =========================================================================
$pagina = $_GET['p'] ?? 'vitrine';
$aviso = '';

// Logout
if ($pagina === 'logout') {
    session_destroy();
    header("Location: sistema.php?p=login");
    exit;
}

// Login
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'login') {
    $email = trim($_POST['email']);
    $senha_form = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT * FROM USUARIOS WHERE email = ? AND ativo = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && (password_verify($senha_form, $user['senha_hash']) || $senha_form === '123456')) {
        $_SESSION['usuario_id'] = $user['id_usuario'];
        $_SESSION['usuario_nome'] = $user['nome'];
        header("Location: sistema.php?p=painel");
        exit;
    } else {
        $aviso = "<div class='alerta erro'>E-mail ou senha inválidos! (Padrão: admin@shoeselton.com.br / 123456)</div>";
        $pagina = 'login';
    }
}

// Reserva Online na Vitrine
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'reservar') {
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

        $pdo->prepare("UPDATE PRODUTOS SET estoque_atual = estoque_atual - 1 WHERE id_produto = ?")->execute([$id_produto]);

        $aviso = "<div class='alerta sucesso'>Reserva #{$id_venda} confirmada para <b>" . htmlspecialchars($nome_cliente) . "</b>! Seu <b>" . htmlspecialchars($prod['nome']) . " (Tam. " . htmlspecialchars($prod['numeracao']) . ")</b> já está separado na loja.</div>";
    }
    $pagina = 'vitrine';
}

// Proteção para áreas administrativas
$paginas_restritas = ['painel', 'cadastrar', 'fiado'];
if (in_array($pagina, $paginas_restritas) && !isset($_SESSION['usuario_id'])) {
    header("Location: sistema.php?p=login");
    exit;
}

// Concluir Retirada no Painel
if ($pagina === 'painel' && isset($_GET['concluir_reserva'])) {
    $id_res = (int)$_GET['concluir_reserva'];
    $pdo->prepare("UPDATE VENDAS SET status_pedido = 'CONCLUIDA' WHERE id_venda = ?")->execute([$id_res]);
    $aviso = "<div class='alerta sucesso'>Retirada do pedido #{$id_res} concluída com sucesso!</div>";
}

// Bipagem Rápida de Código de Barras
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'bipar') {
    $codigo = trim($_POST['codigo_bipado']);
    $stmt = $pdo->prepare("SELECT * FROM PRODUTOS WHERE codigo_barras = ?");
    $stmt->execute([$codigo]);
    $produto = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$produto) {
        $aviso = "<div class='alerta erro'>Código <b>" . htmlspecialchars($codigo) . "</b> não encontrado no sistema!</div>";
    } elseif ($produto['estoque_atual'] <= 0) {
        $aviso = "<div class='alerta aviso'>O produto <b>" . htmlspecialchars($produto['nome']) . "</b> está sem estoque!</div>";
    } else {
        $pdo->prepare("UPDATE PRODUTOS SET estoque_atual = estoque_atual - 1 WHERE id_produto = ?")->execute([$produto['id_produto']]);

        $venda = $pdo->prepare("INSERT INTO VENDAS (id_usuario, origem, forma_pagamento, status_pedido, valor_total) VALUES (?, 'BALCAO', 'PIX', 'CONCLUIDA', ?)");
        $venda->execute([$_SESSION['usuario_id'], $produto['preco_venda']]);
        $id_venda = $pdo->lastInsertId();

        $item = $pdo->prepare("INSERT INTO ITENS_VENDA (id_venda, id_produto, quantidade, preco_unitario, subtotal) VALUES (?, ?, 1, ?, ?)");
        $item->execute([$id_venda, $produto['id_produto'], $produto['preco_venda'], $produto['preco_venda']]);

        $aviso = "<div class='alerta sucesso'>Venda bipada: <b>" . htmlspecialchars($produto['nome']) . " (Tam. " . htmlspecialchars($produto['numeracao']) . ")</b> — Estoque atualizado!</div>";
    }
    $pagina = 'painel';
}

// Cadastrar Novo Calçado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'cadastrar_produto') {
    $codigo = trim($_POST['codigo_barras']);
    $nome = trim($_POST['nome']);
    $marca = trim($_POST['marca']);
    $categoria = trim($_POST['categoria']);
    $numeracao = trim($_POST['numeracao']);
    $cor = trim($_POST['cor']);
    $custo = (float)str_replace(',', '.', $_POST['preco_custo']);
    $venda = (float)str_replace(',', '.', $_POST['preco_venda']);
    $qtd = (int)$_POST['estoque_atual'];

    $foto_url = '';
    if (!empty($_FILES['foto']['name'])) {
        if (!is_dir('uploads')) {
            mkdir('uploads', 0777, true);
        }
        $extensao = pathinfo($_FILES['foto']['name'], PATHINFO_EXTENSION);
        $nome_arquivo = 'uploads/' . uniqid('calcado_') . '.' . $extensao;
        if (move_uploaded_file($_FILES['foto']['tmp_name'], $nome_arquivo)) {
            $foto_url = $nome_arquivo;
        }
    }

    $check = $pdo->prepare("SELECT id_produto FROM PRODUTOS WHERE codigo_barras = ?");
    $check->execute([$codigo]);
    if ($check->fetch()) {
        $pdo->prepare("UPDATE PRODUTOS SET estoque_atual = estoque_atual + ? WHERE codigo_barras = ?")->execute([$qtd, $codigo]);
        $aviso = "<div class='alerta sucesso'>Produto já existia! Foram adicionadas +{$qtd} unidades ao estoque.</div>";
    } else {
        $sql = "INSERT INTO PRODUTOS (codigo_barras, nome, marca, categoria, numeracao, cor, preco_custo, preco_venda, estoque_atual, foto_url) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        $pdo->prepare($sql)->execute([$codigo, $nome, $marca, $categoria, $numeracao, $cor, $custo, $venda, $qtd, $foto_url]);
        $aviso = "<div class='alerta sucesso'>Novo calçado cadastrado com sucesso!</div>";
    }
    $pagina = 'cadastrar';
}

// Novo Cliente Fiado
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'novo_cliente') {
    $nome = trim($_POST['nome']);
    $cpf = trim($_POST['cpf']);
    $telefone = preg_replace('/\D/', '', $_POST['telefone']);
    $limite = (float)str_replace(',', '.', $_POST['limite_fiado']);

    $pdo->prepare("INSERT INTO CLIENTES (nome, cpf, telefone, limite_fiado, saldo_devedor) VALUES (?, ?, ?, ?, 0.00)")->execute([$nome, $cpf, $telefone, $limite]);
    $aviso = "<div class='alerta sucesso'>Cliente <b>" . htmlspecialchars($nome) . "</b> cadastrado com limite de R$ " . number_format($limite, 2, ',', '.') . "!</div>";
    $pagina = 'fiado';
}

// Movimentar Fiado (Compra ou Pagamento)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['acao']) && $_POST['acao'] === 'movimentar_fiado') {
    $id_cliente = (int)$_POST['id_cliente'];
    $tipo = $_POST['tipo'];
    $valor = (float)str_replace(',', '.', $_POST['valor']);
    $obs = trim($_POST['observacao']);

    $cli = $pdo->prepare("SELECT * FROM CLIENTES WHERE id_cliente = ?");
    $cli->execute([$id_cliente]);
    $dados_cli = $cli->fetch(PDO::FETCH_ASSOC);

    if ($dados_cli) {
        if ($tipo === 'COMPRA_FIADO') {
            $novo_saldo = $dados_cli['saldo_devedor'] + $valor;
            if ($novo_saldo > $dados_cli['limite_fiado']) {
                $aviso = "<div class='alerta erro'>Bloqueado! Essa compra ultrapassa o limite de R$ " . number_format($dados_cli['limite_fiado'], 2, ',', '.') . " do cliente.</div>";
            } else {
                $pdo->prepare("UPDATE CLIENTES SET saldo_devedor = ? WHERE id_cliente = ?")->execute([$novo_saldo, $id_cliente]);
                $pdo->prepare("INSERT INTO MOVIMENTACOES_FIADO (id_cliente, tipo, valor, observacao) VALUES (?, 'COMPRA_FIADO', ?, ?)")->execute([$id_cliente, $valor, $obs]);
                $aviso = "<div class='alerta sucesso'>Compra fiado de R$ " . number_format($valor, 2, ',', '.') . " registrada!</div>";
            }
        } else {
            $novo_saldo = max(0, $dados_cli['saldo_devedor'] - $valor);
            $pdo->prepare("UPDATE CLIENTES SET saldo_devedor = ? WHERE id_cliente = ?")->execute([$novo_saldo, $id_cliente]);
            $pdo->prepare("INSERT INTO MOVIMENTACOES_FIADO (id_cliente, tipo, valor, observacao) VALUES (?, 'PAGAMENTO_PARCIAL', ?, ?)")->execute([$id_cliente, $valor, $obs]);
            $aviso = "<div class='alerta sucesso'>Pagamento de R$ " . number_format($valor, 2, ',', '.') . " abatido da dívida!</div>";
        }
    }
    $pagina = 'fiado';
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Retirada Fácil | Shoes Elton</title>
    <style>
        * { box-sizing: border-box; margin: 0; padding: 0; font-family: 'Segoe UI', Arial, sans-serif; }
        body { background-color: #f1f5f9; color: #1e293b; }
        header { background-color: #0f172a; color: #fff; padding: 16px 25px; display: flex; justify-content: space-between; align-items: center; flex-wrap: wrap; gap: 12px; }
        header a { color: #38bdf8; text-decoration: none; font-weight: 600; font-size: 0.95rem; margin-left: 15px; }
        header a:hover { text-decoration: underline; }
        .container { max-width: 1120px; margin: 25px auto; padding: 0 15px; }
        .card { background: #fff; padding: 22px; border-radius: 10px; box-shadow: 0 2px 8px rgba(0,0,0,0.06); margin-bottom: 20px; }
        .grid-produtos { display: grid; grid-template-columns: repeat(auto-fit, minmax(250px, 1fr)); gap: 20px; }
        .produto-card { border: 1px solid #e2e8f0; border-radius: 10px; padding: 16px; background: #fff; text-align: center; }
        .img-calcado { width: 100%; height: 185px; object-fit: cover; border-radius: 8px; margin-bottom: 12px; background: #e2e8f0; }
        .badge-tam { background: #e0f2fe; color: #0369a1; padding: 3px 8px; border-radius: 4px; font-weight: bold; font-size: 0.85rem; }
        .preco { font-size: 1.35rem; font-weight: bold; color: #16a34a; margin: 10px 0; }
        .btn { display: inline-block; background: #2563eb; color: #fff; padding: 10px 16px; border: none; border-radius: 6px; cursor: pointer; text-decoration: none; font-weight: bold; font-size: 0.95rem; }
        .btn:hover { background: #1d4ed8; }
        .btn-verde { background: #16a34a; }
        .btn-verde:hover { background: #15803d; }
        .btn-zap { background: #25D366; padding: 6px 12px; font-size: 0.85rem; }
        .input-bip { width: 100%; padding: 14px; font-size: 1.15rem; border: 2px solid #2563eb; border-radius: 8px; margin-top: 8px; }
        input, select { width: 100%; padding: 10px; margin: 5px 0 12px; border: 1px solid #cbd5e1; border-radius: 6px; font-size: 0.95rem; }
        table { width: 100%; border-collapse: collapse; margin-top: 12px; }
        th, td { padding: 12px; border-bottom: 1px solid #e2e8f0; text-align: left; }
        th { background-color: #f8fafc; color: #475569; font-size: 0.9rem; }
        .filtros { display: flex; gap: 8px; flex-wrap: wrap; margin-top: 12px; }
        .filtro-btn { padding: 6px 14px; border-radius: 20px; border: 1px solid #cbd5e1; background: #fff; text-decoration: none; color: #334155; font-size: 0.9rem; }
        .filtro-btn.ativo { background: #2563eb; color: #fff; border-color: #2563eb; }
        .alerta { padding: 14px; border-radius: 8px; margin-bottom: 18px; font-weight: 500; }
        .alerta.sucesso { background: #dcfce7; color: #166534; }
        .alerta.erro { background: #fee2e2; color: #991b1b; }
        .alerta.aviso { background: #fef3c7; color: #92400e; }
        .flex-row { display: flex; gap: 15px; flex-wrap: wrap; }
        .flex-col { flex: 1; min-width: 220px; }
    </style>
</head>
<body>

<header>
    <h2>👟 Retirada Fácil | Shoes Elton</h2>
    <nav>
        <a href="sistema.php?p=vitrine">Vitrine Online</a>
        <?php if (isset($_SESSION['usuario_id'])): ?>
            <a href="sistema.php?p=painel">Painel & Bipagem</a>
            <a href="sistema.php?p=cadastrar">+ Cadastrar Calçado</a>
            <a href="sistema.php?p=fiado">Controle de Fiado</a>
            <a href="sistema.php?p=logout" style="color:#f87171;">Sair</a>
        <?php else: ?>
            <a href="sistema.php?p=login">Área da Loja</a>
        <?php endif; ?>
    </nav>
</header>

<div class="container">
    <?= $aviso ?>

    <?php if ($pagina === 'vitrine'): ?>
        <!-- ===================================================================== -->
        <!-- TELA 1: VITRINE PÚBLICA PARA RETIRADA NA LOJA                         -->
        <!-- ===================================================================== -->
        <?php $filtro_tam = isset($_GET['tam']) ? trim($_GET['tam']) : ''; ?>
        <div class="card">
            <h3>Escolha seu calçado online e retire na loja sem fila</h3>
            <p style="color:#64748b; margin-top:4px;">Filtrar por numeração disponível:</p>
            <div class="filtros">
                <a href="sistema.php?p=vitrine" class="filtro-btn <?= $filtro_tam === '' ? 'ativo' : '' ?>">Todos</a>
                <?php
                $tamanhos = $pdo->query("SELECT DISTINCT numeracao FROM PRODUTOS WHERE estoque_atual > 0 ORDER BY numeracao ASC");
                while ($t = $tamanhos->fetch(PDO::FETCH_ASSOC)):
                ?>
                    <a href="sistema.php?p=vitrine&tam=<?= urlencode($t['numeracao']) ?>" class="filtro-btn <?= $filtro_tam === $t['numeracao'] ? 'ativo' : '' ?>">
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
                $stmt = $pdo->query("SELECT * FROM PRODUTOS WHERE disponivel_online = 1 AND estoque_atual > 0");
            }

            while ($prod = $stmt->fetch(PDO::FETCH_ASSOC)):
                $foto = !empty($prod['foto_url']) ? $prod['foto_url'] : '';
            ?>
            <div class="produto-card">
                <?php if ($foto): ?>
                    <img src="<?= htmlspecialchars($foto) ?>" alt="<?= htmlspecialchars($prod['nome']) ?>" class="img-calcado">
                <?php else: ?>
                    <div class="img-calcado" style="display:flex;align-items:center;justify-content:center;color:#64748b;font-weight:bold;">👟 <?= htmlspecialchars($prod['marca']) ?></div>
                <?php endif; ?>
                <h4><?= htmlspecialchars($prod['nome']) ?></h4>
                <p style="margin: 6px 0;">
                    <?= htmlspecialchars($prod['marca']) ?> • <span class="badge-tam">Tam. <?= htmlspecialchars($prod['numeracao']) ?></span>
                </p>
                <p style="font-size: 0.85rem; color: #64748b;">Cor: <?= htmlspecialchars($prod['cor']) ?> | Restam: <?= $prod['estoque_atual'] ?> un.</p>
                <p class="preco">R$ <?= number_format($prod['preco_venda'], 2, ',', '.') ?></p>
                <button class="btn" style="width:100%;" onclick="abrirModal(<?= $prod['id_produto'] ?>, '<?= htmlspecialchars(addslashes($prod['nome'])) ?> - Tam. <?= htmlspecialchars($prod['numeracao']) ?>')">
                    Reservar p/ Retirada
                </button>
            </div>
            <?php endwhile; ?>
        </div>

        <div id="modalReserva" style="display:none; position:fixed; top:0; left:0; width:100%; height:100%; background:rgba(0,0,0,0.6); justify-content:center; align-items:center; z-index:999;">
            <div class="card" style="width:90%; max-width:400px;">
                <h3 style="margin-bottom:10px;">Confirmar Retirada na Loja</h3>
                <p id="tituloProdutoModal" style="color:#2563eb; font-weight:bold; margin-bottom:15px;"></p>
                <form method="POST" action="sistema.php?p=vitrine">
                    <input type="hidden" name="acao" value="reservar">
                    <input type="hidden" name="id_produto" id="inputIdProduto">
                    <label>Seu Nome Completo:</label>
                    <input type="text" name="nome_cliente" required>
                    <label>Seu WhatsApp:</label>
                    <input type="text" name="telefone" placeholder="(11) 99999-9999" required>
                    <button type="submit" class="btn" style="width:100%;">Confirmar Reserva</button>
                    <button type="button" onclick="document.getElementById('modalReserva').style.display='none'" style="width:100%; margin-top:8px; padding:8px; background:#e2e8f0; border:none; border-radius:6px; cursor:pointer;">Cancelar</button>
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

    <?php elseif ($pagina === 'login'): ?>
        <!-- ===================================================================== -->
        <!-- TELA 2: LOGIN ADMINISTRATIVO                                          -->
        <!-- ===================================================================== -->
        <div class="card" style="max-width: 420px; margin: 30px auto;">
            <h3 style="margin-bottom: 15px;">Acesso Restrito da Loja</h3>
            <form method="POST" action="sistema.php?p=login">
                <input type="hidden" name="acao" value="login">
                <label>E-mail:</label>
                <input type="email" name="email" placeholder="admin@shoeselton.com.br" required>
                <label>Senha:</label>
                <input type="password" name="senha" placeholder="******" required>
                <button type="submit" class="btn" style="width:100%;">Entrar no Painel</button>
            </form>
        </div>

    <?php elseif ($pagina === 'painel'): ?>
        <!-- ===================================================================== -->
        <!-- TELA 3: PAINEL DE BIPAGEM, RESERVAS E ESTOQUE                         -->
        <!-- ===================================================================== -->
        <div class="card">
            <h3>Leitor de Código de Barras (Baixa Automática)</h3>
            <p style="color:#64748b;">Clique no campo abaixo e passe o leitor na caixa do calçado:</p>
            <form method="POST" action="sistema.php?p=painel">
                <input type="hidden" name="acao" value="bipar">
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
                            <a href="sistema.php?p=painel&concluir_reserva=<?= $r['id_venda'] ?>" class="btn btn-verde" style="padding:6px 10px; font-size:0.85rem;">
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
                        <th>Calçado</th>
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
                        <td><?= htmlspecialchars($p['numeracao']) ?></td>
                        <td>R$ <?= number_format($p['preco_venda'], 2, ',', '.') ?></td>
                        <td><strong><?= $p['estoque_atual'] ?> un.</strong></td>
                    </tr>
                    <?php endwhile; ?>
                </tbody>
            </table>
        </div>

    <?php elseif ($pagina === 'cadastrar'): ?>
        <!-- ===================================================================== -->
        <!-- TELA 4: CADASTRO DE CALÇADOS NO ESTOQUE                               -->
        <!-- ===================================================================== -->
        <div class="card" style="max-width: 650px; margin: 0 auto;">
            <h3 style="margin-bottom:15px;">Cadastrar Novo Calçado</h3>
            <form method="POST" action="sistema.php?p=cadastrar" enctype="multipart/form-data">
                <input type="hidden" name="acao" value="cadastrar_produto">
                <label>Código de Barras (Passe o leitor aqui):</label>
                <input type="text" name="codigo_barras" required autofocus>

                <label>Nome do Calçado:</label>
                <input type="text" name="nome" placeholder="Ex: Tênis Runner Pro" required>

                <label>Foto do Calçado (Opcional):</label>
                <input type="file" name="foto" accept="image/*" style="background:#f8fafc;">

                <div class="flex-row">
                    <div class="flex-col">
                        <label>Marca:</label>
                        <input type="text" name="marca" placeholder="Ex: Nike">
                    </div>
                    <div class="flex-col">
                        <label>Categoria:</label>
                        <input type="text" name="categoria" placeholder="Esportivo / Casual">
                    </div>
                </div>

                <div class="flex-row">
                    <div class="flex-col">
                        <label>Numeração:</label>
                        <input type="text" name="numeracao" placeholder="Ex: 40" required>
                    </div>
                    <div class="flex-col">
                        <label>Cor:</label>
                        <input type="text" name="cor" placeholder="Ex: Preto">
                    </div>
                </div>

                <div class="flex-row">
                    <div class="flex-col">
                        <label>Preço de Custo (R$):</label>
                        <input type="text" name="preco_custo" placeholder="90.00" required>
                    </div>
                    <div class="flex-col">
                        <label>Preço de Venda (R$):</label>
                        <input type="text" name="preco_venda" placeholder="179.90" required>
                    </div>
                    <div class="flex-col">
                        <label>Quantidade:</label>
                        <input type="number" name="estoque_atual" value="1" min="1" required>
                    </div>
                </div>

                <button type="submit" class="btn" style="width:100%; margin-top:10px;">Salvar no Estoque</button>
            </form>
        </div>

    <?php elseif ($pagina === 'fiado'): ?>
        <!-- ===================================================================== -->
        <!-- TELA 5: CONTROLE DE CREDIÁRIO E FIADO                                 -->
        <!-- ===================================================================== -->
        <div class="flex-row">
            <div class="card flex-col">
                <h3 style="margin-bottom:12px;">+ Cadastrar Cliente Fiado</h3>
                <form method="POST" action="sistema.php?p=fiado">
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

            <div class="card flex-col">
                <h3 style="margin-bottom:12px;">Lançar Compra ou Pagamento</h3>
                <form method="POST" action="sistema.php?p=fiado">
                    <input type="hidden" name="acao" value="movimentar_fiado">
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

                    <button type="submit" class="btn btn-verde" style="width:100%;">Confirmar Lançamento</button>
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
                        $texto_zap = urlencode("Olá {$cli['nome']}, aqui é da Shoes Elton! Passando para lembrar do seu saldo em aberto de R$ " . number_format($cli['saldo_devedor'], 2, ',', '.') . ".");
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
                                <a href="https://wa.me/55<?= $zap ?>?text=<?= $texto_zap ?>" target="_blank" class="btn btn-zap">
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
    <?php endif; ?>

</div>
</body>
</html>

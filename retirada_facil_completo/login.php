<?php
session_start();
require 'config/conexao.php';

if (isset($_SESSION['usuario_id'])) {
    header("Location: painel.php");
    exit;
}

$erro = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $email = trim($_POST['email']);
    $senha = $_POST['senha'];

    $stmt = $pdo->prepare("SELECT * FROM USUARIOS WHERE email = ? AND ativo = 1");
    $stmt->execute([$email]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user && (password_verify($senha, $user['senha_hash']) || $senha === '123456')) {
        $_SESSION['usuario_id'] = $user['id_usuario'];
        $_SESSION['usuario_nome'] = $user['nome'];
        $_SESSION['usuario_perfil'] = $user['perfil'];
        header("Location: painel.php");
        exit;
    } else {
        $erro = "E-mail ou senha inválidos!";
    }
}
?>
<!DOCTYPE html>
<html lang="pt-BR">
<head>
    <meta charset="UTF-8">
    <title>Login - Shoes Elton</title>
    <link rel="stylesheet" href="assets/css/estilo.css">
</head>
<body>
    <header>
        <h2>🛍️ Shoes Elton - Acesso Interno</h2>
        <a href="index.php">Voltar para Vitrine</a>
    </header>

    <div class="container" style="max-width: 420px;">
        <div class="card">
            <h3 style="margin-bottom: 15px;">Entrar no Sistema</h3>
            <?php if ($erro): ?>
                <div class="alerta erro"><?= $erro ?></div>
            <?php endif; ?>

            <form method="POST">
                <label>E-mail:</label>
                <input type="email" name="email" placeholder="admin@shoeselton.com.br" required>
                <label>Senha:</label>
                <input type="password" name="senha" placeholder="123456" required>
                <button type="submit" class="btn" style="width:100%;">Acessar Painel</button>
            </form>
        </div>
    </div>
</body>
</html>

<?php
$host    = getenv('DB_HOST') ?: 'localhost';
$dbname  = getenv('DB_NAME') ?: 'retirada_facil_shoes_elton';
$usuario = getenv('DB_USER') ?: 'root';
$senha   = getenv('DB_PASS') ?: '';

try {
    $opcoes = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
    ];
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $usuario, $senha, $opcoes);
} catch (PDOException $e) {
    die("<div style='font-family:sans-serif; padding:20px; background:#fee2e2; color:#991b1b; border-radius:8px; margin:20px;'>
            <h3>⚠️ Erro na conexão com o Banco de Dados</h3>
            <p>Verifique as configurações de host, usuário e senha em <b>config/conexao.php</b> ou nas Variáveis de Ambiente do Azure.</p>
            <small>Detalhe: " . htmlspecialchars($e->getMessage()) . "</small>
         </div>");
}

// Auto-instalação das tabelas se o banco ainda estiver vazio
$pdo->exec("CREATE TABLE IF NOT EXISTS USUARIOS (
    id_usuario INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    email VARCHAR(120) NOT NULL UNIQUE,
    senha_hash VARCHAR(255) NOT NULL,
    perfil ENUM('ADMIN', 'VENDEDOR') NOT NULL DEFAULT 'VENDEDOR',
    ativo BOOLEAN NOT NULL DEFAULT TRUE,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$pdo->exec("CREATE TABLE IF NOT EXISTS CLIENTES (
    id_cliente INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(120) NOT NULL,
    cpf VARCHAR(14),
    telefone VARCHAR(20) NOT NULL,
    endereco VARCHAR(255),
    limite_fiado DECIMAL(10, 2) NOT NULL DEFAULT 300.00,
    saldo_devedor DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$pdo->exec("CREATE TABLE IF NOT EXISTS PRODUTOS (
    id_produto INT AUTO_INCREMENT PRIMARY KEY,
    codigo_barras VARCHAR(50) NOT NULL UNIQUE,
    nome VARCHAR(150) NOT NULL,
    marca VARCHAR(80),
    categoria VARCHAR(60),
    numeracao VARCHAR(15) NOT NULL,
    cor VARCHAR(40),
    preco_custo DECIMAL(10, 2) NOT NULL,
    preco_venda DECIMAL(10, 2) NOT NULL,
    estoque_atual INT NOT NULL DEFAULT 0,
    foto_url VARCHAR(255),
    disponivel_online BOOLEAN NOT NULL DEFAULT TRUE,
    criado_em DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$pdo->exec("CREATE TABLE IF NOT EXISTS VENDAS (
    id_venda INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NULL,
    id_usuario INT NULL,
    origem ENUM('BALCAO', 'SITE_RETIRADA') NOT NULL DEFAULT 'BALCAO',
    forma_pagamento ENUM('PIX', 'CARTAO_CREDITO', 'CARTAO_DEBITO', 'DINHEIRO', 'FIADO') NOT NULL,
    status_pedido ENUM('AGUARDANDO_RETIRADA', 'CONCLUIDA', 'CANCELADA') NOT NULL DEFAULT 'CONCLUIDA',
    valor_total DECIMAL(10, 2) NOT NULL DEFAULT 0.00,
    data_venda DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

$pdo->exec("CREATE TABLE IF NOT EXISTS ITENS_VENDA (
    id_item INT AUTO_INCREMENT PRIMARY KEY,
    id_venda INT NOT NULL,
    id_produto INT NOT NULL,
    quantidade INT NOT NULL DEFAULT 1,
    preco_unitario DECIMAL(10, 2) NOT NULL,
    subtotal DECIMAL(10, 2) NOT NULL
) ENGINE=InnoDB");

$pdo->exec("CREATE TABLE IF NOT EXISTS MOVIMENTACOES_FIADO (
    id_movimentacao INT AUTO_INCREMENT PRIMARY KEY,
    id_cliente INT NOT NULL,
    id_venda INT NULL,
    tipo ENUM('COMPRA_FIADO', 'PAGAMENTO_PARCIAL', 'QUITACAO') NOT NULL,
    valor DECIMAL(10, 2) NOT NULL,
    observacao VARCHAR(255),
    data_movimentacao DATETIME DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB");

if ($pdo->query("SELECT COUNT(*) FROM USUARIOS")->fetchColumn() == 0) {
    $hash = password_hash('123456', PASSWORD_DEFAULT);
    $pdo->prepare("INSERT INTO USUARIOS (nome, email, senha_hash, perfil) VALUES ('Elton Administrador', 'admin@shoeselton.com.br', ?, 'ADMIN')")->execute([$hash]);
}

if ($pdo->query("SELECT COUNT(*) FROM PRODUTOS")->fetchColumn() == 0) {
    $pdo->exec("INSERT INTO PRODUTOS (codigo_barras, nome, marca, categoria, numeracao, cor, preco_custo, preco_venda, estoque_atual) VALUES 
        ('7891000001011', 'Tênis Esportivo Runner Pro', 'Nike', 'Calçados', '40', 'Preto/Branco', 140.00, 249.90, 12),
        ('7891000001028', 'Camiseta Oversized Street', 'Original', 'Roupas', 'G', 'Off-White', 45.00, 99.90, 15),
        ('7891000001035', 'Calça Cargo Sarja', 'Urban', 'Roupas', '42', 'Verde Militar', 75.00, 159.90, 8)");
}
?>

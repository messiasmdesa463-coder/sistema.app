# 👟 Retirada Fácil — Shoes Elton

Sistema web em PHP para venda de calçados, controle de estoque, reservas para retirada na loja e gerenciamento de vendas fiado.

## ✨ Funcionalidades

- **Vitrine pública:** catálogo com filtro por numeração e disponibilidade em estoque.
- **Reserva online:** cliente informa nome e WhatsApp e reserva o calçado para retirada.
- **Login administrativo:** área restrita para funções da loja.
- **Leitura de código de barras:** baixa rápida de vendas pelo balcão.
- **Cadastro de produtos:** calçados, fotos, preços, categoria, marca, cor e quantidade.
- **Controle de estoque:** consulta das peças cadastradas e atualizações automáticas.
- **Reservas pendentes:** lista de pedidos aguardando retirada e confirmação da entrega.
- **Controle de fiado:** cadastro de clientes, limite de crédito, compras, pagamentos e saldos devedores.
- **Cobrança pelo WhatsApp:** geração rápida de link para clientes com saldo em aberto.

## 🛠️ Tecnologias

- PHP
- MariaDB/MySQL
- PDO
- HTML5
- CSS3
- JavaScript

## 📁 Estrutura do projeto

```text
.
└── retira-facil-shoeselton/
    └── sistema.php
```

O projeto concentra backend, interface e regras de negócio em um único arquivo `PHP`.

## ✅ Pré-requisitos

- PHP 7.4 ou superior
- Extensão PDO MySQL habilitada
- MariaDB ou MySQL
- Servidor web Apache ou ambiente local como Laragon/XAMPP

## 🗄️ Banco de dados

Crie um banco de dados chamado:

```sql
CREATE DATABASE retirada_facil_shoes_elton
CHARACTER SET utf8mb4
COLLATE utf8mb4_general_ci;
```

O sistema espera que existam as seguintes tabelas:

- `USUARIOS`
- `CLIENTES`
- `PRODUTOS`
- `VENDAS`
- `ITENS_VENDA`
- `MOVIMENTACOES_FIADO`

As configurações padrão de conexão estão em `retira-facil-shoeselton/sistema.php`:

```php
$host = 'localhost';
$dbname = 'retirada_facil_shoes_elton';
$usuario = 'root';
$senha = '';
```

Altere essas variáveis caso o servidor MySQL/MariaDB utilize outras informações.

## 🚀 Como executar

### Usando Laragon

1. Copie o projeto para a pasta `www` do Laragon.
2. Crie o banco `retirada_facil_shoes_elton` no phpMyAdmin.
3. Configure as tabelas necessárias.
4. Inicie Apache e MySQL no Laragon.
5. Acesse:

```text
http://localhost/sistema.app/retira-facil-shoeselton/sistema.php
```

### Usando PHP embutido

Na pasta que contém `retira-facil-shoeselton`, execute:

```bash
php -S localhost:8000
```

Depois acesse:

```text
http://localhost:8000/retira-facil-shoeselton/sistema.php
```

## 🔐 Acesso administrativo

Conforme o comportamento implementado no sistema:

```text
E-mail: admin@shoeselton.com.br
Senha: 123456
```

> Para uso em produção, remova o login alternativo por senha fixa e configure hashes seguros com `password_hash()` e `password_verify()`.

## ⚙️ Rotas principais

| Parâmetro | Página |
|---|---|
| `p=vitrine` | Vitrine pública |
| `p=login` | Login administrativo |
| `p=painel` | Painel, bipagem e reservas |
| `p=cadastrar` | Cadastro de calçados |
| `p=fiado` | Controle de crediário |
| `p=logout` | Encerramento da sessão |

## 🖼️ Upload de imagens

As fotos enviadas pelo cadastro são armazenadas automaticamente na pasta `uploads`, criada pelo próprio sistema dentro do diretório da aplicação.

## ⚠️ Observações de segurança

Antes de publicar o projeto em produção:

- Use variáveis de ambiente ou arquivo de configuração protegido para o banco de dados.
- Remova credenciais padrão e senhas fixas de teste.
- Valide arquivos enviados no servidor.
- Aplique HTTPS.
- Proteja sessões e cookies.
- Configure limites e validações adicionais nos formulários.
- Revise consultas e permissões do banco de dados.
- Adicione backups automáticos.

## 📄 Licença

Nenhuma licença foi definida neste repositório. Adicione um arquivo `LICENSE` antes de distribuir o projeto publicamente.

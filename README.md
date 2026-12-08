# 📦 API Almoxarifado

API desenvolvida em PHP para gerenciamento de peças de um almoxarifado.

O sistema permite cadastrar, consultar, atualizar e excluir peças armazenadas em um banco de dados SQL.

## 🚀 Funcionalidades

A API possui as seguintes operações:

- ✅ Cadastrar peças (`POST`)
- ✅ Listar peças (`GET`)
- ✅ Atualizar peças (`PUT`)
- ✅ Excluir peças (`DELETE`)
- ✅ Validação de campos obrigatórios, categorias (`eletrica`, `mecanica`, `hidraulica`), quantidade não negativa e preço unitário maior que zero
- ✅ Comunicação com banco de dados através do PDO
- ✅ Recebimento e envio de dados no formato JSON

## 🛠️ Tecnologias utilizadas

- PHP
- SQL (MySQL / MariaDB)
- PDO
- JSON
- HTTP/REST

## 📂 Estrutura do projeto

```text
almoxarifado/
│
├── almoxarifado.php
├── conexao.php
└── README.md
```

### `almoxarifado.php`

Arquivo principal da API. É responsável por identificar o método HTTP utilizado (`GET`, `POST`, `PUT`, `DELETE`), validar os dados e executar a operação correspondente na tabela `pecas`.

### `conexao.php`

Arquivo responsável pela conexão entre o PHP e o banco de dados utilizando PDO.

> As informações de acesso ao banco devem ser configuradas nesse arquivo.

---

# 🗄️ Banco de dados

Crie o banco de dados `almoxarifado` e a tabela `pecas`:

```sql
CREATE DATABASE almoxarifado;
USE almoxarifado;

CREATE TABLE pecas (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nome VARCHAR(100) NOT NULL,
    categoria ENUM('eletrica', 'mecanica', 'hidraulica') NOT NULL,
    fornecedor VARCHAR(100) NOT NULL,
    quantidade INT NOT NULL,
    preco_unitario DECIMAL(10,2) NOT NULL
);
```

## 📋 Campos

| Campo            | Tipo    | Descrição                                              |
| ---------------- | ------- | ------------------------------------------------------ |
| `id`             | INT     | Identificador único da peça (auto incremento)          |
| `nome`           | VARCHAR | Nome da peça                                           |
| `categoria`      | ENUM    | Categoria da peça (`eletrica`, `mecanica`, `hidraulica`) |
| `fornecedor`     | VARCHAR | Nome do fornecedor                                     |
| `quantidade`     | INT     | Quantidade disponível em estoque (não negativa)        |
| `preco_unitario` | DECIMAL | Preço unitário da peça (maior que zero)                |

---

# 💻 Código-fonte da API

## 🔌 `conexao.php`

```php
<?php

$host = "localhost";
$dbname = "almoxarifado";
$user = "root";
$password = "";

try {
    $pdo = new PDO(
        "mysql:host=$host;dbname=$dbname;charset=utf8",
        $user,
        $password
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    http_response_code(500);
    echo json_encode(["Mensagem" => "Erro na conexão: " . $e->getMessage()]);
    exit;
}
```

> ⚠️ Não publique senhas reais do banco de dados no GitHub.

## ⚙️ `almoxarifado.php`

```php
<?php
header("Content-Type: application/json; charset=utf-8");
require_once "conexao.php";

$metodo = $_SERVER["REQUEST_METHOD"];
$dados = json_decode(file_get_contents("php://input"), true) ?? [];
$categoriasValidas = ["eletrica", "mecanica", "hidraulica"];

function validarCampos($dados, $categoriasValidas, $exigirId = false) {
    if ($exigirId && empty($dados["id"])) {
        return "Informe o id do item.";
    }
    if (
        empty($dados["nome"]) ||
        empty($dados["categoria"]) ||
        empty($dados["fornecedor"]) ||
        !isset($dados["quantidade"]) ||
        !isset($dados["preco_unitario"])
    ) {
        return "Preencha todos os campos obrigatórios.";
    }
    if (!in_array($dados["categoria"], $categoriasValidas, true)) {
        return "Categoria inválida. Use: eletrica, mecanica ou hidraulica.";
    }
    if (!is_numeric($dados["quantidade"]) || (int)$dados["quantidade"] < 0) {
        return "A quantidade não pode ser negativa.";
    }
    if (!is_numeric($dados["preco_unitario"]) || (float)$dados["preco_unitario"] <= 0) {
        return "O preço unitário deve ser maior que zero.";
    }
    return null;
}

if ($metodo === "GET") {
    $stmt = $pdo->query("SELECT * FROM pecas");
    echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));
}

elseif ($metodo === "POST") {
    $erro = validarCampos($dados, $categoriasValidas);
    if ($erro) {
        http_response_code(400);
        echo json_encode(["Mensagem" => $erro]);
        exit;
    }

    $sql = "INSERT INTO pecas (nome, categoria, fornecedor, quantidade, preco_unitario)
            VALUES (?, ?, ?, ?, ?)";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $dados["nome"],
        $dados["categoria"],
        $dados["fornecedor"],
        (int)$dados["quantidade"],
        (float)$dados["preco_unitario"]
    ]);

    http_response_code(201);
    echo json_encode(["Mensagem" => "item cadastrado com sucesso!"]);
}

elseif ($metodo === "PUT") {
    $erro = validarCampos($dados, $categoriasValidas, true);
    if ($erro) {
        http_response_code(400);
        echo json_encode(["Mensagem" => $erro]);
        exit;
    }

    $sql = "UPDATE pecas
            SET nome=?, categoria=?, fornecedor=?, quantidade=?, preco_unitario=?
            WHERE id=?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([
        $dados["nome"],
        $dados["categoria"],
        $dados["fornecedor"],
        (int)$dados["quantidade"],
        (float)$dados["preco_unitario"],
        (int)$dados["id"]
    ]);

    echo json_encode(["Mensagem" => "item atualizado com sucesso!"]);
}

elseif ($metodo === "DELETE") {
    if (empty($dados["id"])) {
        http_response_code(400);
        echo json_encode(["Mensagem" => "Informe o id do item."]);
        exit;
    }

    $sql = "DELETE FROM pecas WHERE id=?";
    $stmt = $pdo->prepare($sql);
    $stmt->execute([(int)$dados["id"]]);

    echo json_encode(["Mensagem" => "item excluído com sucesso!"]);
}
```

---

# 📡 Endpoints (`almoxarifado.php`)

A API utiliza o arquivo:

```text
almoxarifado.php
```

As operações são diferenciadas pelo método HTTP.

---

## ➕ Cadastrar peça

### Método

```http
POST
```

### Exemplo de JSON

```json
{
    "nome": "Disjuntor Bipolar 20A",
    "categoria": "eletrica",
    "fornecedor": "EletroMais",
    "quantidade": 30,
    "preco_unitario": 45.90
}
```

### Categorias aceitas

Atualmente, a API aceita:

```text
eletrica
mecanica
hidraulica
```

### Resposta

```json
{
    "Mensagem": "item cadastrado com sucesso!"
}
```

---

## 🔎 Consultar peças

### Método

```http
GET
```

O método `GET` consulta as peças cadastradas no banco de dados e retorna os registros em JSON.

### Exemplo de resposta

```json
[
    {
        "id": 1,
        "nome": "Disjuntor Bipolar 20A",
        "categoria": "eletrica",
        "fornecedor": "EletroMais",
        "quantidade": 30,
        "preco_unitario": "45.90"
    }
]
```

---

## ✏️ Atualizar peça

### Método

```http
PUT
```

Para atualizar uma peça, é necessário informar o `id` do item no corpo da requisição.

### Exemplo de JSON

```json
{
    "id": 1,
    "nome": "Disjuntor Bipolar 32A",
    "categoria": "eletrica",
    "fornecedor": "EletroMais",
    "quantidade": 50,
    "preco_unitario": 52.90
}
```

### Resposta esperada

```json
{
    "Mensagem": "item atualizado com sucesso!"
}
```

---

## 🗑️ Excluir peça

### Método

```http
DELETE
```

### Exemplo de JSON

```json
{
    "id": 1
}
```

### Resposta

```json
{
    "Mensagem": "item excluído com sucesso!"
}
```

---

# 📦 Cadastro das 12 Peças (via `POST`)

Abaixo estão os 12 registros enviados via requisição `POST` para `http://localhost/almoxarifado/almoxarifado.php`, contemplando as três categorias (`eletrica`, `mecanica` e `hidraulica`) com quantidades e preços variados:

### 1. Disjuntor Bipolar 20A (`eletrica`)
```json
{
    "nome": "Disjuntor Bipolar 20A",
    "categoria": "eletrica",
    "fornecedor": "EletroMais",
    "quantidade": 30,
    "preco_unitario": 45.90
}
```

### 2. Contator Tripolar 25A (`eletrica`)
```json
{
    "nome": "Contator Tripolar 25A",
    "categoria": "eletrica",
    "fornecedor": "WEG",
    "quantidade": 15,
    "preco_unitario": 140.00
}
```

### 3. Relé Fotelétrico 220V (`eletrica`)
```json
{
    "nome": "Relé Fotelétrico 220V",
    "categoria": "eletrica",
    "fornecedor": "Exatron",
    "quantidade": 20,
    "preco_unitario": 52.00
}
```

### 4. Sensor Indutivo M18 (`eletrica`)
```json
{
    "nome": "Sensor Indutivo M18",
    "categoria": "eletrica",
    "fornecedor": "Autonics",
    "quantidade": 8,
    "preco_unitario": 190.00
}
```

### 5. Rolamento Rígido 6205 (`mecanica`)
```json
{
    "nome": "Rolamento Rígido 6205",
    "categoria": "mecanica",
    "fornecedor": "SKF",
    "quantidade": 40,
    "preco_unitario": 35.00
}
```

### 6. Correia em V B-52 (`mecanica`)
```json
{
    "nome": "Correia em V B-52",
    "categoria": "mecanica",
    "fornecedor": "Gates",
    "quantidade": 25,
    "preco_unitario": 45.00
}
```

### 7. Eixo Aço Retificado 20mm (`mecanica`)
```json
{
    "nome": "Eixo Aço Retificado 20mm",
    "categoria": "mecanica",
    "fornecedor": "Gerdau",
    "quantidade": 6,
    "preco_unitario": 310.00
}
```

### 8. Chaveta Paralela 8x7 (`mecanica`)
```json
{
    "nome": "Chaveta Paralela 8x7",
    "categoria": "mecanica",
    "fornecedor": "MetalLeve",
    "quantidade": 50,
    "preco_unitario": 12.00
}
```

### 9. Bomba Hidráulica (`hidraulica`)
```json
{
    "nome": "Bomba Hidráulica",
    "categoria": "hidraulica",
    "fornecedor": "HidroTech",
    "quantidade": 10,
    "preco_unitario": 350.50
}
```

### 10. Válvula Direcional 4/2 Vias (`hidraulica`)
```json
{
    "nome": "Válvula Direcional 4/2 Vias",
    "categoria": "hidraulica",
    "fornecedor": "Rexroth",
    "quantidade": 5,
    "preco_unitario": 620.00
}
```

### 11. Mangueira Hidráulica 1/2 (`hidraulica`)
```json
{
    "nome": "Mangueira Hidráulica 1/2",
    "categoria": "hidraulica",
    "fornecedor": "Parker",
    "quantidade": 18,
    "preco_unitario": 75.00
}
```

### 12. Manômetro Glicerina 160 Bar (`hidraulica`)
```json
{
    "nome": "Manômetro Glicerina 160 Bar",
    "categoria": "hidraulica",
    "fornecedor": "Wika",
    "quantidade": 12,
    "preco_unitario": 95.00
}
```

---

# 📊 Consultas SQL da Gerência

Consultas utilizadas para responder às perguntas de controle do estoque:

### 1. Quantas unidades de peças existem no almoxarifado, somando todas?

```sql
SELECT SUM(quantidade) AS total_unidades
FROM pecas;
```

### 2. Qual é o valor total do estoque, em reais?

```sql
SELECT SUM(quantidade * preco_unitario) AS valor_total_estoque
FROM pecas;
```

### 3. Qual é o preço unitário da peça mais cara?

```sql
SELECT MAX(preco_unitario) AS maior_preco_unitario
FROM pecas;
```

### 4. Qual é o preço unitário da peça mais barata?

```sql
SELECT MIN(preco_unitario) AS menor_preco_unitario
FROM pecas;
```

### 5. Qual é o preço médio das peças, com duas casas decimais?

```sql
SELECT ROUND(AVG(preco_unitario), 2) AS preco_medio
FROM pecas;
```

### 6. Qual é o valor total em estoque só das peças da categoria `eletrica`?

```sql
SELECT SUM(quantidade * preco_unitario) AS valor_eletrica
FROM pecas
WHERE categoria = 'eletrica';
```

---

# 🧪 Testando a API

Você pode testar a API utilizando ferramentas como:

* Postman
* Insomnia
* Thunder Client
* Navegador, para requisições `GET`

### Exemplo de URL local

```text
http://localhost/almoxarifado/almoxarifado.php
```

---

# 🔄 Operações CRUD

| Operação | Método HTTP | Função          |
| -------- | ----------- | --------------- |
| Create   | `POST`      | Cadastrar peça  |
| Read     | `GET`       | Consultar peças |
| Update   | `PUT`       | Atualizar peça  |
| Delete   | `DELETE`    | Excluir peça    |

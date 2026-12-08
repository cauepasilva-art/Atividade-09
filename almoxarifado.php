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
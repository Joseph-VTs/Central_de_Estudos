<?php
    # Array Indexado
    $arrayIndexado = array("Maçã", "Banana", "Laranja");

    # Novo elemento no array indexado
    $novaFruta = "Uva";
    $arrayIndexado[] = $novaFruta;

    # Array Associativo
    $arrayAssociativo = array("nome" => "João", "idade" => 25, "cidade" => "São Paulo");

    # Novo elemento no array associativo
    $arrayAssociativo["profissao"] = "Engenheiro";

    # Array Multidimensional
    $arrayMultidimensional = array(
        array("nome" => "João", "idade" => 25, "cidade" => "São Paulo"),
        array("nome" => "Maria", "idade" => 30, "cidade" => "Rio de Janeiro"),
        array("nome" => "Pedro", "idade" => 28, "cidade" => "Belo Horizonte")
    );

    # Novo elemento no array multidimensional
    $arrayMultidimensional[] = array("nome" => "Ana", "idade" => 22, "cidade" => "Curitiba");

    # Exibindo os arrays
    echo "<h2>Array Indexado</h2>";
    foreach ($arrayIndexado as $fruta) {
        echo $fruta . "<br>";
    }

    echo "<h2>Array Associativo</h2>";
    foreach ($arrayAssociativo as $chave => $valor) {
        echo $chave . ": " . $valor . "<br>";
    }

    echo "<h2>Array Multidimensional</h2>";
    foreach ($arrayMultidimensional as $pessoa) {
        foreach ($pessoa as $chave => $valor) {
            echo $chave . ": " . $valor . "<br>";
        }
        echo "<br>";
    }
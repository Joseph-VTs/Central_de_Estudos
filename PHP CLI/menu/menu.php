<?php

$pessoas = [];

while(true){
    echo "Menu";
    echo "\n1 - Nome e Idade";
    echo "\n2 - Opção";
    echo "\n0 - Sair";
    echo "\n";

    $opt = readline("Opção: ");

    switch($opt){
        case "0":
            echo "Saindo...";
            break 2;
        case "1":
            $pessoas[] = NomeIdade();
            print_r($pessoas);
            break;
        case "2":
            ListarPessoas($pessoas);
            break;
        default:
            echo "Erro na Opção \n";
            continue;
    }
}

function NomeIdade(){
    echo "Nome + Idade\n";
    $nome = readline("Digite seu Nome: ");
    $idade = readline("Digite sua Idade: ");
    echo "\nCadastrado com Sucesso";

    return [
        'nome' => $nome,
        'idade' => $idade
    ];
}

function ListarPessoas(array $pessoas): void{
    echo "Lista de Pessoas\n";
    foreach($pessoas as $indice => $pessoa){
        echo "| " . ($indice + 1) . " - Nome: {$pessoa['nome']} | Idade: {$pessoa['idade']} |\n";
    }
}
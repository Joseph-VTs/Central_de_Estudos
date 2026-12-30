<?php
require_once ("Pessoa.php");

$arrayDePessoas = [];

while(true){
    echo "Menu de Acesso\n";
    echo "1 - Cadastro\n";
    echo "2 - Listar\n";
    echo "0 - Sair\n";

    $opt = readline("Selecionu uma opção: ");

    switch($opt){
        case "0":
            echo "Saindo...\n";
            break 2;
        case "1":
            $novaPessoa = new Pessoa();
            if($novaPessoa->Criar()){
                $arrayDePessoas[] = $novaPessoa;
                echo "Cadastrado com Sucesso.\n";
            }
            break;
        case 2:
            Pessoa::Listar($arrayDePessoas);
            break;
        default:
            echo "Opção Inválida\n";
            break;
    }
}
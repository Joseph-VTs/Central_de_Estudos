<?php

class Pessoa{
    private $nome;
    private $idade;

    public function Criar(): bool{
        echo "+-- Menu de Cadastro --+\n";
        $nomeDigitado = readline("Digite seu Nome: ");
        if($nomeDigitado === "0"){
            echo "Voltando...\n";
            return false;
        }

        while(true){
            $idadeDigitado = readline("Digite sua Idade: ");

            if($idadeDigitado === "0"){
                echo "Voltando...\n";
                return false;
            }

            if($idadeDigitado < "18"){
                echo "Erro: Idade menor que 18 anos\n";
                continue;
            }
                
            if($idadeDigitado > "120"){
                echo "Erro: Idade maior que 120 anos\n";
                continue;
            }

            break;
        }

        $this->nome = $nomeDigitado;
        $this->idade = $idadeDigitado;

        return true;
    }

    public static function Listar(array $arrayDePessoas): void{

        if(empty($arrayDePessoas)){
            echo "Nenhum cadastro.\n";
            return;
        }

        echo "Lista de Pessoas\n";
        foreach($arrayDePessoas as $indice => $pessoa){
            echo "| " . ($indice + 1) . " - Nome: {$pessoa->nome} | Idade: {$pessoa->idade} |\n";
        }
    }
}
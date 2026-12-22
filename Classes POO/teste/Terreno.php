<?php

class Terreno{
    public string $bloco;
    public int $lote;
    public ?int $numero_casa;

    function __construct(
        string $bloco,
        int $lote,
        ?int $numero_casa = null
    ){
        if(trim($bloco) === ''){
            throw new InvalidArgumentException("❗ Bloco não pode ser vazio.");
        } elseif(!is_string($bloco)){
            throw new InvalidArgumentException("❗ Apenas letras.");
        }

        $bloco_limpo = trim($bloco);

        if (!preg_match('/^[a-zA-Z]$/', $bloco_limpo)) {
            throw new InvalidArgumentException("❗ Bloco deve conter apenas uma letra de A a Z.");
        }

        if(trim($lote) === ''){
            throw new InvalidArgumentException("❗ Lote não pode ser vazio.");
        } elseif(!is_int($lote)){
            throw new InvalidArgumentException("❗ Apenas números inteiros são permitidos.");
        } elseif ($lote <= 0) {
            throw new InvalidArgumentException("❗ Lote não pode ser negativo");
        }

        if(trim($numero_casa) === ''){
            throw new InvalidArgumentException("❗ Número da Casa não pode ser vazio.");
        } elseif(!is_int($numero_casa)){
            throw new InvalidArgumentException("❗ Apenas números inteiros são permitidos.");
        } elseif($numero_casa <= 0){
            throw new InvalidArgumentException("❗ Numero da casa não pode ser negativo.");
        } elseif($numero_casa !== null){
            throw new InvalidArgumentException("❗ Tem que diferente de Nulo");
        }

        $this->bloco = strtoupper($bloco_limpo);
        $this->lote = $lote;
        $this->numero_casa = $numero_casa;
    }

    function info_do_terreno(): string{
        $texto_1 = "
            <pre>
                <h2>Informações do Terreno</h2>
                Bloco: {$this->bloco}
                Lote: {$this->lote}
        ";
        if($this->numero_casa === null){
            $texto_2 = "Casa: Não possui casa construida";
        } else{
            $texto_2 = "Casa: {$this->numero_casa}";
        }

        $texto_3 = "</pre>";

        return $texto_1 . $texto_2 . $texto_3;
    }
}
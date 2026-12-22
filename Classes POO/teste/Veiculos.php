<?php

enum Enum_Tipo_da_Placa: string{
    case Antiga = 'Antiga';
    case Mercosul = 'Mercosul';
}

class Veiculos{
    public string $modelo;
    public string $cor;
    public Enum_Tipo_da_Placa $tipo_da_placa;
    public string $numero_da_placa;

    function __construct(
        string $modelo,
        string $cor,
        Enum_Tipo_da_Placa $tipo_da_placa,
        string $numero_da_placa
    ){
        if(trim($modelo) === ''){
            throw new InvalidArgumentException("❗ Não pode ser vazio");
        }
            
        if(trim($cor) === ''){
            throw new InvalidArgumentException("❗ Não pode ser vazio");
        }

        if(trim($numero_da_placa) === ''){
            throw new InvalidArgumentException("❗ Não pode ser vazio");
        }

        $this->modelo = $modelo;
        $this->cor = $cor;
        $this->tipo_da_placa = $tipo_da_placa;
        $this->numero_da_placa = strtoupper($numero_da_placa);
    }

    function info_do_veiculo(): string{
        $texto_1 = "
            <pre>
                Modelo: {$this->modelo}
                Cor: {$this->cor}
                Modelo da Placa: {$this->tipo_da_placa}
                Número da Placa: {$this->numero_da_placa}
            </pre>
        ";

        return $texto_1;
    }
}
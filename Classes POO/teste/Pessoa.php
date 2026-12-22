<?php
require_once('Terreno.php');
require_once('Veiculos.php');

enum Enum_Tipo_de_Documento: string{
    case CPF = 'CPF';
    case RG = 'RG';
    case CNH = 'CNH';
}

enum Enum_Tipo_de_Morador: string{
    case Proprietario = 'Proprietário';
    case Morador = 'Morador';
    case Inquilino = 'Inquilíno';
}

class Pessoa{
    public string $nome_completo;
    public Enum_Tipo_de_Documento $tipo_de_documento;
    public string $numero_do_documento;
    public Enum_Tipo_de_Morador $tipo_de_morador;
    public Terreno $terreno;
    public ?Veiculos $veiculo;

    function __construct(
        string $nome_completo,
        Enum_Tipo_de_Documento $tipo_de_documento,
        string $numero_do_documento,
        Enum_Tipo_de_Morador $tipo_de_morador,
        Terreno $terreno,
        ?Veiculos $veiculo = null
    ){
        if(trim($nome_completo) === ''){
            throw new InvalidArgumentException("❗ Não pode ser vazio");
        }

        if(trim($numero_do_documento) === ''){
            throw new InvalidArgumentException("❗ Não pode ser vazio");
        }

        if(!is_int($terreno)){
            throw new InvalidArgumentException("❗ Não pode ser vazio");
        } elseif($terreno <= 0){
            throw new InvalidArgumentException("❗ Não pode ser negativo");
        }

        if(!is_int($veiculo)){
            throw new InvalidArgumentException("❗ Não pode ser vazio");
        } elseif($veiculo <= 0){
            throw new InvalidArgumentException("❗ Não pode ser negativo");
        }


        $this->nome_completo = trim($nome_completo);
        $this->tipo_de_documento = $tipo_de_documento;
        $this->numero_do_documento = $numero_do_documento;
        $this->tipo_de_morador = $tipo_de_morador;
        $this->terreno = $terreno;
        $this->veiculo = $veiculo;
    }

    function info_do_morador(): string{
        $texto_1 = "
            <pre>
                Nome Completo: {$this->nome_completo}
                Tipo de Documento: {$this->tipo_de_documento}
                Número do Documento: {$this->numero_do_documento}
                Tipo: {$this->tipo_de_morador->value}
        ";

        if($this->terreno !== null){
            $texto_2 = "
                <h2>Info do Terreno</h2>
                {$this->terreno->info_do_terreno()}
            ";
        } else{
            $texto_2 = "Erro ao Cadastrar Terreno";
        }

        if($this->veiculo === null){
            $texto_3 = "\n Veículo: Não possui";
        } else{
            $texto_3 = "
                <h2>Info do Veículo: {$this->veiculo}</h2>
                {$this->veiculo->info_do_veiculo()}
            ";
        }
        $texto_4 = "\n </pre>";

        return $texto_1 . $texto_2 . $texto_3 . $texto_4;
    }
}
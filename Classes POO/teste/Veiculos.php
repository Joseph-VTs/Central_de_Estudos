<?php

// Atributo static -> se mudar para um muda para todos.
// Função static -> usar quando os valores são os mesmos, tipo somar, e não precisa existir

class Veiculos{
    public $modelo;
    public $cor;
    public $placa;

    public function Velocidade($v){
        echo "Velocidade Camera LPR: " . $v . "km/h.";
    }

    public function Condutor($nomeDoMotorista){
        echo "Condutor Detectado: " . $nomeDoMotorista . ".";
    }
}

class Carro extends Veiculos{
    public function __construct($modelo, $cor, $placa){
        $this->modelo = $modelo;
        $this->cor = $cor;
        $this->placa = $placa;
    }
}
class Moto extends Veiculos{
    public function getModelo($m){
        return $this->modelo = $m;
    }
    public function getCor($c){
        return $this->cor = $c;
    }
    public function getPlaca($p){
        return $this->placa = $p;
    }
}
class Truck extends Veiculos{}

echo "<h2>Carro</h2>";
$c_1 = new Carro("Gol", "Prata", "ILK-5551");
$c_1->Velocidade("24");
echo "<br>";
$c_1->Condutor("Davi");
echo "<br><hr>";
var_dump($c_1);

echo "<h2>Veículos</h2>";
$v_1 = new Veiculos();
$v_1->modelo = "Mobi";
$v_1->cor = "Branco";
$v_1->placa = "TYJ7I95";
$v_1->Condutor("Luis");
echo "<br>";
$v_1->Velocidade("32");
echo "<br><hr>";
var_dump($v_1);

echo "<h2>Moto</h2>";
$m_1 = new Moto();
$m_1->modelo = "Suzuki";
echo "Modelo da Moto: " . $m_1->getModelo("Arlot") . "<br>";
$m_1->getCor("Cinzenta");
$m_1->getPlaca("IRL5T42");
var_dump($m_1);
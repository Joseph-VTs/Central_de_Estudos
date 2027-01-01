<?php

$arrayDeFrutas = [
    ['nome' => 'Maçã Gala',         'preco' => 8.50,  'qtd' => 15],
    ['nome' => 'Banana Prata',      'preco' => 4.99,  'qtd' => 30],
    ['nome' => 'Morango',           'preco' => 11.90, 'qtd' => 10],
    ['nome' => 'Uva Vitória',       'preco' => 14.00, 'qtd' => 12],
    ['nome' => 'Laranja Pera',      'preco' => 3.80,  'qtd' => 40],
    ['nome' => 'Mamão Formosa',     'preco' => 6.50,  'qtd' => 8],
    ['nome' => 'Melancia',          'preco' => 18.00, 'qtd' => 5],
    ['nome' => 'Abacaxi Pérola',    'preco' => 7.90,  'qtd' => 14],
    ['nome' => 'Manga Palmer',      'preco' => 5.40,  'qtd' => 20],
    ['nome' => 'Kiwi',              'preco' => 22.50, 'qtd' => 9],
    ['nome' => 'Pera Williams',     'preco' => 12.80, 'qtd' => 16],
    ['nome' => 'Melão Amarelo',     'preco' => 9.90,  'qtd' => 7],
    ['nome' => 'Limão Taiti',       'preco' => 3.20,  'qtd' => 50],
    ['nome' => 'Abacate',           'preco' => 7.00,  'qtd' => 11],
    ['nome' => 'Goiaba Vermelha',   'preco' => 6.90,  'qtd' => 18],
    ['nome' => 'Maracujá Azedo',    'preco' => 13.50, 'qtd' => 13],
    ['nome' => 'Bergamota Ponkan',  'preco' => 5.80,  'qtd' => 25],
    ['nome' => 'Pêssego',           'preco' => 10.90, 'qtd' => 14],
    ['nome' => 'Ameixa Fresca',     'preco' => 15.20, 'qtd' => 10],
    ['nome' => 'Caqui',             'preco' => 8.90,  'qtd' => 12],
    ['nome' => 'Coco Verde',        'preco' => 4.50,  'qtd' => 22],
    ['nome' => 'Pitaya',            'preco' => 24.00, 'qtd' => 6],
    ['nome' => 'Acerola',           'preco' => 9.00,  'qtd' => 15],
    ['nome' => 'Caju',              'preco' => 11.50, 'qtd' => 8],
    ['nome' => 'Jabuticaba',        'preco' => 16.00, 'qtd' => 7],
];

$molde = "| %-5s | %-22s | %-7s | %-5s |\n";
$linha = "+ " . str_repeat("-", 5) . " + " . str_repeat("-", 22) . " + " . str_repeat("-", 6) . " + " . str_repeat("-", 5) . " +\n";


echo $linha;
printf($molde, "id", "Nome da Fruta", "Preço", "Qtd");
echo $linha;
foreach($arrayDeFrutas as $indice => $fruta){
    printf($molde, $indice, $fruta['nome'], $fruta['preco'], $fruta['qtd']);
}
echo $linha;

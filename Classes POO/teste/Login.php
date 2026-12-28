<?php
class Login{
    # ATRIBUTOS
    private $email;
    private $senha;

    # CONSTRUTOR
    public function __construct($email, $senha){
        $this->setEmail($email);
        $this->setSenha($senha);
    }

    # SETTERS
    public function setSenha($s){
        $this->senha = $s;
    }
    public function setEmail($e){
        $this->email = $e;
    }

    # GETTERS
    public function getSenha(){
        return $this->senha;
    }
    public function getEmail(){
        return $this->email;
    }

    # MÉTODO
    public function logar(){
        if($this->getEmail() === 'teste@gmail.com' and $this->getSenha() === '123'){
            echo "Logado com sucesso, " . $this->getEmail() . ". Seja Bem-Vindo.";
        } else{
            echo "Dados Incorretos";
        }
    }
}

$login_1 = new Login("teste@gmail.com", "123");
$login_1->logar();
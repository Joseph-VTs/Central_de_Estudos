usuarios = []

def Teste():
    while True:
        print("1 - Cadastro")
        print("2 - Ver")
        print("0 - Sair")
        
        opt = int(input("Digite uma Opção: "))
        if opt == 1:
            print("0 - Sair - Cadastro de Usuários")
            
            while True:
                # NOME
                nome = input("Digite seu Nome: ")
                if not nome.isalpha():
                    print("Apenas Letras")
                    continue
                else:
                    break
                
                # IDADE
                try:
                    idade = input("Digite a sua Idade: ")
                except ValueError:
                    print("Apenas Números")
                
                idadeInt = int(idade)
                    
                
                if idadeInt < 18:
                    print("Menor de Idade")
                elif idadeInt > 120:
                    print("Máximo 120")
                elif idadeInt == "":
                    print("Não pode ser vazio")
                else:
            
                usuario = {
                    "nome": nome,
                    "idade": idade
                }
                usuarios.append(usuario)
            
        elif opt == 2:
            for i, usuario in enumerate(usuarios, start=1):
                print(f"{i} | {usuario['nome']}")
        elif opt == 0:
            print("Saindo...")
            break
        else:
            print("Opção Inválida.")

if __name__ == '__main__':
    Teste()
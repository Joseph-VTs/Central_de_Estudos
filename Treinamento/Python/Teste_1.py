# Limpar Terminal

# CORES = ESTILO;TEXTO;FUNDOm Texto [0m

# Dicionários
usuarios = []

# Menu
def Interface():
    while True:
        # Cabeçalho
        print('+', '-' * 20, '+')
        print(f"| \033[1;34m{'MENU':^20}\033[0m |")
        print('+', '-' * 20, '+')
        
        # Menu de Interações
        print(f"| \033[5;34m{'1':^3}\033[0m | {'Cadastrar':<14} |")
        print(f"| \033[5;34m{'2':^3}\033[0m | {'Ver Usuários':<14} |")
        print(f"| \033[5;34m{'0':^3}\033[0m | {'Sair':<14} |")
        print('+', '-' * 20, '+')
        
        # Tratamento da Entrada
        try:
            opcao = int(input('\nEscolha uma Opção: '))
        except ValueError:
            print("\033[1;33m❗ Opção Inválida.\033[0m \033[38;5;208mTente Novamente.\033[0m")
            continue
        
        # Redirecionamento
        match opcao:
            case 0:
                print('Até logo... 👋'); break
            case 1:
                Post()
            case 2:
                Get()
                
# Criar novo Usuário
def Post():
    # Cabeçalho
    print('+', '-' * 20, '+')
    print(f"| \033[1;34m{'Cadastro de Usuário':^20}\033[0m |")
    print('+', '-' * 20, '+')
    
    # Cadastro do Usuário
    print("Preencha com seus Dados")
    while True:
        nome = str(input("Nome: "))
        if nome.isdigit():
            continue
        else:
            print("❗ Apenas Letras.")
            break     
        
    dataDeNascimento = input("Data de Nascimento: ")
    telefone = input("Telefone: ")
    email = input("E-mail: ")
    documentoCpf = input("CPF: ")
        
    
    # Criar Dicinário de Usuário
    usuario = {
        "Nome": nome,
        "Data De Nascimento": dataDeNascimento,
        "Telefone": telefone,
        "E-mail": email,
        "CPF": documentoCpf
    }
    
    # Inserir Usuário no dicionário de Usuários
    usuarios.append(usuario)

def Get():
    for usuario in usuarios:
        print('-', usuario)
    
if __name__ == '__main__':
    Interface()
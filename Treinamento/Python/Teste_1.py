# Cores
RED = '\033[1;31m'
RESET = '\033[0m'

listaDeNomes = []
listaDeIdades = []

def Main():
    while True:
        print('=' * 20)
        print(f'{RED}1{RESET} - Nome')
        print(f'{RED}2{RESET} - Idade')
        print(f'{RED}3{RESET} - Ver Dados')
        print(f'{RED}0{RESET} - Sair')
        print('=' * 20)
        
        try:
            opts = int(input(f'Selecione{RED}:{RESET} '))
        except ValueError:
            print('❗ Opção inválida...')
            continue
        
        match opts:
            case 0:
                print('Saindo...')
                break
            case 1:
                print('-' * 23)
                nome = input('Digite seu Nome: ')
                print(f'Seu Nome é:{nome}')
                listaDeNomes.append(nome)
            case 2:
                print('-' * 23)
                idade = input('Digite sua Idade: ')
                print(f'Sua Idade é: {idade}')
                listaDeIdades.append(idade)
            case 3:
                print('-' * 25)
                for nome in listaDeNomes:
                    for idade in listaDeIdades:
                        print(f'{nome} - {idade}')
                
if __name__ == '__main__':
    Main()
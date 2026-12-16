# Cores
RED = '\033[1;31m'
RESET = '\033[0m'

usuarios = []

usuario = {
    "nome": "",
    "idade": 0,
}

usuario['nome'] = 'Ronaldo'
usuario['idade'] = 22
usuarios.append(usuario.copy())
usuario['nome'] = 'Cristofer'
usuario['idade'] = 21
usuarios.append(usuario.copy())
usuario['nome'] = 'Vandisk'
usuario['idade'] = 25
usuarios.append(usuario.copy())
usuario['nome'] = 'Delight'
usuario['idade'] = 27
usuarios.append(usuario.copy())
usuario['nome'] = 'Costacurta'
usuario['idade'] = 0
usuarios.append(usuario.copy())
usuario['nome'] = 'Wirvin'
usuarios.append(usuario.copy())
usuario['nome'] = 'Rui Costa'
usuarios.append(usuario.copy())
usuario['nome'] = 'Figo'
usuarios.append(usuario.copy())

# Alinhamentos da Tabela
# < Esquerda
# ^ Centro
# > Direita

print('+', '-' * 3, '+', '-' * 10, '+', '-' * 5, '+')
print(f"| {'ID':^3} | {'NOME':^10} | {'IDADE':^3} |")
print('+', '-' * 3, '+', '-' * 10, '+', '-' * 5, '+')
for i, usuario in enumerate(usuarios, start=1):
    print(f"| {i:<3} | {usuario['nome']:<10} | {usuario['idade']:<5} |")
print('+', '-' * 3, '+', '-' * 10, '+', '-' * 5, '+')
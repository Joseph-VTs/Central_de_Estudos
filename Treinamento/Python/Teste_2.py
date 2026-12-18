while True:
    print("0 = sair")
    try:
        idade = int(input("Idade: "))
        print(type(idade))
    except:
        print("Apenas Numero"); continue
    
    if idade == 0:
        print("Voltando"); break
    elif idade < 18:
        print("- Idade")
    elif idade > 120:
        print("+ Idade")
    else:
        print("- Sistema"); break
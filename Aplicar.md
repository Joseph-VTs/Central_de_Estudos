### Problema Real:
- Anotação manual
- Muito tempo de busca manual
- Levantamento manual por mais de uma pessoa
- Não tem controle de acessos
- Equipamentos não possuem lista de revisões
- Não tem registro de um dia após o outro
- Sem aviso prévio da reserva
- Pessoa que aluga não avisa a data da retirada
- Comunicação com cliente via wattsapp
- Sem registro dos recebimento dos equipamento
<hr>

### Atores e Inteções:
<pre>
    <b>Gerente</b>: [
        - Cadastrar {
            Supervisores,
            Equipamentos,
            Contrato,
            Serviços
        }

        - Consultar {
            Equipes,
            Serviços,
            Equipamentos,
            Contratos
        }

        - Gerenciamnto da Filial
    ]

    <b>Supervisor</b>:[
        - Cadastrar {
            Cliente,
            Equipamentos,
            Serviços,
            Contrato
            Funcionário
        }

        - Consultar {
            Cliente,
            Equipamentos,
            Contratos,
            Funcionário
        }

        - Gerencia Funcinários
    ]

    <b>Funcionário:</b> [
        - Cadastrar {
            Cliente
        }

        - Consultar {
            Cliente
            Serviços,
            Equipamentos
        }
    ]
</pre>
<hr>

### Leis da Fisíca do Sistema:
ERRO: Sem Internet {
    Rascunhos, Cadastros, Reservas, Lançamentos, todos serão armazenados no Local-Storage, quando voltar, enviar ao sistema,
    Aviso que a internet caiu,
    Enviar ao sistema após o retorno
}

ERRO: Cliar no botão cadastrar ou finalizar{
    Evento de aviso sem internet,
    Salva no Local-Storage,
    Aviso de já reservado
}
<hr>

### Dados e Tempo:
<hr>
<pre>
    - Permanece {
        Equipamentos,
        Clientes,
        Funcionários,
        Supervisores,
        Gerentes,
        Serviços,
        Contratos    
    }
    
    - Volatíl {
        Rascunhos
    }
</pre>
<hr>

### Mundo Hostíl:
<hr>

# Escrever Antes de Codar

### Mapa de Telas
<pre>
    - index
    - Cadastrar{
        Unidade/Filial,
        Gerentes,
        Supervisore,
        Funcionarios,
        Equipamentos,
        Serviços,
        Contratos,
        Clientes
    }
    
    - Visualizar{
        Unidade/Filial,
        Gerentes,
        Supervisore,
        Funcionarios,
        Equipamentos,
        Serviços,
        Contratos,
        Clientes
    }
</pre>
<hr>

### Perguntar para o Sistema e o SQL
<pre>
    - Sistema{
        Quais papéis podem fazer Cadastros?
        Quais papéis podem fazer Consultas?
        Páginas/Telas podem ser acessadas pela URL?
        Quais permissões existem?
        O que cada papel pode fazer ou não fazer?
        O que cada Tela irá mostrar?
        Se eu esquecer minha senha ou meu usuário?
        Quais dispositivos irá funcionar?
    }

    - SQL{
        Se houver FK posso deletar em Cascata?
        Quem pode acessar o que?
        Quais informações serão guardadas?
        Quais tabelas preciso criar?
    }
</pre>
<hr>

### Fronteira
<pre>
    - Validações{
        Cliente, Funcionário se já existe
        CPF,
        E-mail,
        Endereço,
        Equipamento,
        Reservas,
        Contratos,
        Disponibilidade
    }

    - Verificação{
        Equipamento(
            Já alocado,
            Disponibilidade,
            Quantas unidade
        )
    }
</pre>
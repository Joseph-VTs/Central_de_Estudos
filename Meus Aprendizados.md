A História: O Balcão de Atendimento vs. A Cozinha Industrial
Imagine uma lanchonete:

Jeito Júnior (copia e cola): Todo garçom entra na cozinha, acende o fogão, escolhe a panela, tempera a carne e anota o erro se queimar.

Jeito DRY / Sênior: O garçom só entrega o pedido no balcão. A cozinha (camada de acesso a dados) já tem o fogão ligado (conexão única), as receitas padronizadas (métodos reutilizáveis) e o exaustor funcionando (log de erro centralizado).

# Controle de Empréstimo de Ferramentas e Equipamentos da Comunidade / Condomínio
## Antes de Criar o Sistema
- Problema Real: Qual problema existe sem o sistema
- Atores e Inteções: Quem pode ou não fazer o quê
- As leis da fisíca do sistema: Quais regras não pode ser quebrabas, mesmo se der erro no Front-End
- Dados e tempo: O que permanece, o que é volatíl
- Mundo Hostil: O navegador mente, as ações executadas simultaneamente

## Escrever antes de Codar
- Mapa de Telas
- Perguntas para o sistema e o SQL responderem
- PHP será nossa Fronteira o HTML, CSS e JS serão apenas interface
- Criar um exemplo completo

## Prática
- Todos precisam ter três tipos: Entrada, Regra/Bloqueio, Falha esperada
- Simular o sabotador: Antes de testar o caminho feliz, verificar maneiras de quebrar a aplicação
- Explique em voz alta sem olhar o arquivo: Se você não consegue dizer por que um dado pertence ao banco e não à sessão do navegador, você ainda não entendeu aquela peça.
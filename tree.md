Sistema/
├── .env.example
├── .gitignore
├── app-morador/          # App Android do morador
├── desktop-portaria/     # Sistema da portaria (desktop/web)
└── backend/
    ├── database/
    │   ├── schema.sql
    │   └── seed.sql
    │
    ├── public/
    │   ├── login.php
    │   ├── contratos_upload.php
    │   ├── contratos_decidir.php
    │   ├── encomendas_registrar.php
    │   ├── moradores_cadastrar.php
    │   ├── moradores.php
    │   ├── movimentacoes_saida.php
    │   └── movimentacoes_entrada.php
    │
    ├── scripts/
    │   └── limpar_fotos_encomendas.php
    │
    ├── src/
    │   ├── Repository/
    │   │   └── MoradorRepository.php
    │   │
    │   ├── config/
    │   │   ├── EnvLoader.php
    │   │   └── Conexao.php
    │   │
    │   ├── Service/
    │   │   ├── AuthService.php
    │   │   ├── EncomendaService.php
    │   │   ├── ContratoService.php
    │   │   ├── MoradorService.php
    │   │   ├── ContratoValidacaoService.php
    │   │   └── MovimentacaoService.php
    │   │
    │   ├── Validation/
    │   │    ├── PessoaValidator.php
    │   │    └── PlacaValidator.php
    │   │
    │   └── autoload.php
    │
    └── storage/          # Contratos e fotos voláteis (fora do public)
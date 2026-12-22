Sistema/
├── .env.example
├── .gitignore
├── app-morador/          # App Android do morador
├── desktop-portaria/     # Sistema da portaria (desktop/web)
│   ├── assets/
│   │   ├── style.css
│   │   └── app.js
│   │
│   └── index.html
│
└── backend/
    ├── .env
    ├── database/
    │   ├── schema.sql
    │   └── seed.sql
    │
    ├── public/
    │   ├── login.php
    │   ├── logout.php
    │   ├── notificacoes_listar.php
    │   ├── notificacoes_marcar_lida.php
    │   ├── contratos_listar.php
    │   ├── contratos_upload.php
    │   ├── contratos_decidir.php
    │   ├── encomendas_registrar.php
    │   ├── reservas_listar.php
    │   ├── reservas_solicitar.php
    │   ├── reservas_decidir.php
    │   ├── moradores_cadastrar.php
    │   ├── moradores.php
    │   ├── movimentacoes_ativas.php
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
    │   │   ├── NotificacaoService.php
    │   │   ├── AuthService.php
    │   │   ├── ContratoConsultaService.php
    │   │   ├── ContratoService.php
    │   │   ├── ContratoValidacaoService.php
    │   │   ├── ReservaSalaoService.php
    │   │   ├── EncomendaService.php
    │   │   ├── MoradorService.php
    │   │   └── MovimentacaoService.php
    │   │
    │   ├── Validation/
    │   │    ├── PessoaValidator.php
    │   │    └── PlacaValidator.php
    │   │
    │   └── autoload.php
    │
    └── storage/          # Contratos e fotos voláteis (fora do public)
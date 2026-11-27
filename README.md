# Portal de Monitorias Escolares

Aplicacao Laravel 12 para catalogo de monitorias, inscricoes de alunos, painel do monitor, dashboard do coordenador e mural de avisos.

## Requisitos

- PHP 8.2 ou superior
- Composer
- Node.js e npm

## Instalar e iniciar

Execute os comandos na raiz do repositorio:

```powershell
composer run setup
composer run dev
```

O comando `setup` instala dependencias, cria `.env`, gera a chave da aplicacao, executa as migrations do SQLite e compila os assets. O comando `dev` inicia o servidor Laravel, a fila e o Vite. Acesse http://127.0.0.1:8000.

## Dados de exemplo

Depois da instalacao, carregue os dados escolares:

```powershell
php artisan db:seed
```

O seeder pode ser executado novamente sem duplicar os registros gerados.

## Testes e build

```powershell
composer test
npm run build
```

O banco padrao e SQLite. As configuracoes locais ficam em `.env`, que nao deve ser versionado.

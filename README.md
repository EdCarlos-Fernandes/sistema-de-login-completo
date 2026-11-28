# Sistema de login completo

Sistema de cadastro, login e área protegida em PHP com PDO, feito como **estudo de segurança em autenticação**. Depois do login, o usuário acessa um painel de finanças pessoais com resumo, gráfico e cadastro de transações.

![Tela de login](docs/login.webp)

## Segurança

| Proteção | Como foi feita |
|---|---|
| Senhas | Guardadas com bcrypt (`password_hash`) e conferidas com `password_verify` |
| Ataques CSRF | Token aleatório (`random_bytes`) nos formulários de login e cadastro |
| Cookie de sessão | `secure`, `httponly` e `samesite=Strict` |
| Sessão | Token de sessão de 64 caracteres salvo no banco e conferido em toda página protegida; apagado no logout |
| SQL injection | Consultas com *prepared statements* do PDO |

## Funcionalidades

- Cadastro com validação dos dados.
- Login e logout.
- Área protegida (`dashboard.php`) acessível só com sessão válida.
- Painel de finanças com saldo, receitas, despesas, gráfico de linha (Chart.js) e um formulário para adicionar transações.
- Layout responsivo com Bootstrap, adaptado para celular.

## Tecnologias

PHP, PDO, MySQL, Bootstrap 4, Chart.js e jQuery.

## Estrutura

```
_config/
  config.php          dados de conexão com o banco
  database.php        conexão PDO
  auth_check.php      confere a sessão e o token em toda página protegida
  add_transaction.php grava uma transação
public/
  login/              formulário e processamento do login
  register/           formulário e processamento do cadastro
  dashboard.php       área protegida com o painel de finanças
  logout.php          encerra a sessão e apaga o token
finance_manager.sql   estrutura do banco (tabelas users e user_sessions)
```

## Como rodar

1. Clone o repositório:
   ```bash
   git clone https://github.com/EdCarlos-Fernandes/sistema-de-login-completo.git
   ```
2. Crie um banco MySQL e importe o arquivo `finance_manager.sql`.
3. Ajuste os dados de conexão em `_config/config.php`.
4. Sirva o projeto com HTTPS. O cookie de sessão é `secure`, então em HTTP o login não se mantém. Depois acesse `public/register/register.php` para criar uma conta.

## Próximos passos

- O resumo e o gráfico do painel ainda mostram valores de exemplo. O próximo passo é ler as transações do banco.
- Criar a tabela `transactions` no `finance_manager.sql` e usar a mesma conexão PDO no `add_transaction.php`.

## Licença

MIT. Veja o arquivo [LICENSE.txt](LICENSE.txt).

Está também no meu portfólio: [devfernandes.com.br](https://devfernandes.com.br/#projetos).

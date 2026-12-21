# Lista de Autoridades Municipais (WordPress)

Plugin simples para WordPress para **importar, exportar e exibir** uma lista de autoridades municipais.

## O que o plugin faz

- Cadastra/atualiza a lista por importação de arquivo **CSV**.
- Exporta a lista atual em **CSV** (compatível com Excel).
- Exibe a lista no site com o shortcode:

```text
[lista_autoridades_municipais]
```

- Filtra as autoridades por categoria (botões de filtro).
- Exibe o e-mail em coluna própria, com ícone de envelope (tooltip no hover e toque para visualizar).
- Permite exportar CSV e imprimir diretamente pela tela pública.
- Carrega uma lista inicial padrão (arquivo CSV incluído no plugin) na ativação.

## Estrutura

```text
lista-autoridades-municipais/
├── lista-autoridades-municipais.php   # Plugin principal
├── assets/
│   ├── css/
│   │   ├── design-tokens.css           # Tokens do Design System
│   │   ├── components.css              # Componentes do Design System
│   │   └── lam-style.css               # Estilos específicos do plugin
│   └── js/
│       └── lam-script.js               # Filtro + exportação/impressão no frontend
└── data/
    └── autoridades-municipais.csv      # Dados iniciais (exemplo)
```

## Instalação

1. Copie a pasta `lista-autoridades-municipais/` para `wp-content/plugins/`.
2. No painel do WordPress, acesse **Plugins** e ative **Lista de Autoridades Municipais**.
3. Crie/edite uma página e insira o shortcode:

```text
[lista_autoridades_municipais]
```

## Importação e exportação (admin)

No painel do WordPress, acesse o menu **Autoridades**.

### Importar CSV

- Envie um arquivo `.csv`.
- A importação **substitui** a lista atual.
- Colunas esperadas (cabeçalho):

```csv
categoria,instituicao,cargo,autoridade,telefone,email
```

Exemplo:

```csv
categoria,instituicao,cargo,autoridade,telefone,email
Poder Executivo,Prefeitura Municipal,Prefeito Municipal,Nome do Prefeito,35 3239 0000,prefeito@exemplo.gov.br
```

Observações:
- O separador pode ser vírgula (`,`) ou ponto e vírgula (`;`).
- Arquivos com BOM UTF-8 são aceitos.
- Campos vazios são permitidos (telefone/e-mail podem ficar em branco).

### Exportar CSV

- Clique em **Exportar lista** no menu **Autoridades**.
- O arquivo é gerado com `;` e BOM UTF-8 para melhor compatibilidade com Excel.

## Shortcode

Use em páginas, posts ou blocos de shortcode:

```text
[lista_autoridades_municipais]
```

O shortcode renderiza:

- filtro por categoria (estilo de botões/pílulas, com opção "Todas");
- seções agrupadas por categoria;
- tabela no padrão visual do Design System (`ui-kit.html` / componentes `ds-table`) com colunas **Instituição**, **Cargo**, **Autoridade**, **Telefone** e **E-mail**;
- e-mail exibido como ícone (envelope): ao passar o mouse aparece o endereço em tooltip; em toque/clique o tooltip é exibido;
- botões de **Exportar CSV** e **Imprimir**.

## Design System

A aparência utiliza o Design System da Prefeitura de Três Corações (pasta `design-system`):

- `design-tokens.css`: cores, tipografia, espaçamentos, raios, sombras etc.
- `components.css`: base de componentes/estilos (`.ds-btn`, `.ds-table`, etc.).

O plugin inclui cópias desses arquivos em `assets/css/` para funcionar de forma independente, e aplica estilos próprios do plugin (`lam-style.css`) com o prefixo `.lam-` usando os tokens do DS.

## Comportamento do filtro

O filtro segue o padrão da página de referência "Autoridades Municipais – Intranet PMTC":

- **Todas**: exibe todas as categorias.
- Ao clicar em uma categoria: exibe apenas a categoria selecionada.
- O botão ativo recebe destaque visual.

## Observações

- Os dados são armazenados na opção `lam_autoridades` do WordPress.
- Para uso em produção, recomenda-se revisar permissões e validar o conteúdo importado conforme a política da instituição.
- O plugin não depende de bibliotecas externas.
# Autoridades Municipais

Plugin WordPress para cadastrar e publicar uma lista oficial de autoridades municipais, com estrutura organizada em:

- categorias
- instituicoes
- cargos
- autoridades

## Recursos

- cadastro de categorias
- cadastro de instituicoes vinculadas a uma categoria
- cadastro de cargos vinculados a uma instituicao
- cadastro da autoridade que ocupa o cargo
- dados complementares da autoridade: telefone, e-mail, periodo de mandato, foto e observacoes
- shortcode para exibicao publica da lista

## Estrutura do banco

O plugin utiliza uma modelagem generica com tabelas proprias:

- `wp_am_categories`
- `wp_am_institutions`
- `wp_am_positions`
- `wp_am_people`

Essa abordagem facilita a expansao sem precisar alterar a estrutura do banco sempre que surgirem novas categorias, instituicoes ou cargos.

## Carga inicial padrao

Ao ativar o plugin, a carga inicial default inclui somente o basico:

### Categorias

- Poder Executivo
- Poder Legislativo
- Poder Judiciario

### Instituicoes

- Prefeitura Municipal
- Camara Municipal
- Forum

### Cargos

- Prefeito
- Vereador
- Juiz de Direito

## Relacao da carga inicial

- `Prefeitura Municipal` pertence a `Poder Executivo`
- `Camara Municipal` pertence a `Poder Legislativo`
- `Forum` pertence a `Poder Judiciario`

- `Prefeito` pertence a `Prefeitura Municipal`
- `Vereador` pertence a `Camara Municipal`
- `Juiz de Direito` pertence a `Forum`

## Como usar

1. Ative o plugin no painel do WordPress.
2. Acesse o menu `Autoridades`.
3. Cadastre ou ajuste categorias, instituicoes, cargos e autoridades.
4. Insira o shortcode abaixo em uma pagina ou post:

```text
[lista_autoridades_municipais]
```

## Observacoes

- a carga inicial e apenas uma base minima
- novas categorias, instituicoes e cargos podem ser adicionados livremente pelo painel
- o plugin foi pensado para suportar tanto listas simples quanto estruturas mais completas de agenda oficial

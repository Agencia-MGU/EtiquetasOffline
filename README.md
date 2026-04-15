# Mageuni_EtiquetaOffline

Módulo administrativo para Magento 2 que gera etiquetas de envio em PDF (1, 2 ou 4 por página A4) a partir da grid de pedidos via mass action. Não integra com transportadoras, não persiste arquivos nem histórico — uso operacional interno, impressão sob demanda.

## Requisitos

- Magento Open Source / Adobe Commerce **2.4.6-p14** ou superior
- **PHP 8.2**
- **TCPDF** `^6.6` (instalado via composer)

## Instalação

### 1. Instalar a dependência TCPDF

Na raiz da sua instalação Magento:

```bash
composer require tecnickcom/tcpdf:^6.6
```

### 2. Copiar o módulo

Copie o diretório `Mageuni/EtiquetaOffline` para `app/code/Mageuni/EtiquetaOffline` da sua instalação Magento. Estrutura final:

```
<magento>/app/code/Mageuni/EtiquetaOffline/
├── registration.php
├── composer.json
├── etc/
├── Api/
├── Model/
├── Controller/
├── view/
└── i18n/
```

### 3. Ativar o módulo

```bash
bin/magento module:enable Mageuni_EtiquetaOffline
bin/magento setup:upgrade
```

### 4. Recompilar (somente em modo `production`)

```bash
bin/magento deploy:mode:show

# Se retornar "production":
bin/magento setup:di:compile
bin/magento setup:static-content:deploy -f en_US pt_BR
```

### 5. Flush de cache e logout

```bash
bin/magento cache:flush
```

Faça **logout e login** de novo no admin para a ACL recarregar.

## Configuração

Acesse **Stores → Configuration → Sales → Etiqueta Offline** e preencha:

### Geral
- **Enabled** — habilita o módulo.
- **Paper Size** — escolha entre:
  - `A4 (210 × 297 mm)` — formato padrão de impressora a laser/jato de tinta.
  - `Térmico 100 × 150 mm` — formato padrão de impressoras térmicas (Zebra, Brother, etc.).
- **Labels Per Page** — 1, 2 ou 4 etiquetas por folha. **Só aparece quando "Paper Size" é A4.** No térmico o módulo força 1 etiqueta por página automaticamente.
- **Show Recipient Phone** — exibe ou oculta o telefone do destinatário na etiqueta.

### Logo
- **Logo Image** — upload do logo que aparece no topo de cada etiqueta. Formatos aceitos: JPEG, GIF, PNG. Salvo em `pub/media/mageuni/etiquetaoffline/`.

### Remetente
Preencha os 9 campos (nome, rua, número, bairro, complemento, cidade, estado, CEP, telefone). Campos marcados como obrigatórios: **Name, Street, City, Region, Postcode**.

Salve a configuração.

## Permissões (ACL)

O módulo declara dois recursos ACL:

- **`Mageuni_EtiquetaOffline::print`** — permissão para executar a mass action de impressão. Fica sob *Sales → Operations → Orders*.
- **`Mageuni_EtiquetaOffline::config`** — permissão para editar a seção de configuração. Fica sob *Stores → Settings → Configuration*.

Para liberar o módulo a um role não-root, acesse **System → Permissions → User Roles**, edite o role e marque os dois recursos acima em **Role Resources**.

## Uso

1. Acesse **Sales → Orders**.
2. Filtre ou selecione os pedidos desejados (individual, múltipla, "select all").
3. No dropdown **Actions**, escolha **Imprimir etiqueta (offline)**.
4. Confirme o diálogo.
5. O PDF é baixado imediatamente — sem salvar no servidor.

### Pedidos ignorados

Pedidos sem endereço de entrega válido (nome, cidade, estado, CEP ou logradouro vazios) são automaticamente **ignorados** sem interromper a geração dos demais. O admin recebe um aviso (notice) listando os `increment_id` ignorados (até 10; acima disso mostra "... e mais N pedidos").

Nenhum fallback para billing address — se o pedido não tiver shipping address, é ignorado.

### Limite por execução

Máximo de **500 pedidos por execução**. Acima disso, a ação retorna erro amigável pedindo para reduzir a seleção.

## Detalhes técnicos

- **Código de barras:** Code 128, conteúdo = `increment_id` do pedido.
- **Mapeamento do endereço brasileiro** (fixo): `street[0] = Rua`, `street[1] = Número`, `street[2] = Complemento`, `street[3] = Bairro`.
- **Sem persistência:** nada é gravado em tabelas custom, nem histórico de impressão.
- **Escopo da config:** Global (`showInDefault="1"`).
- **Idiomas:** en_US e pt_BR (arquivos em `i18n/`).
- **Performance:** os pedidos são carregados em **1 query** via `OrderRepositoryInterface::getList` + `SearchCriteriaBuilder` (sem N+1).
- **Arquitetura:** Service contracts em `Api/`, DTOs imutáveis (`final readonly`), DI sem `ObjectManager`, template method pattern nos layouts (`AbstractLayout`).

## Troubleshooting

### Logs dedicados

Todo o fluxo do módulo loga em canal próprio:

```
var/log/etiqueta_offline.log
```

O logger é configurado via virtualType em `etc/di.xml`. Mensagens têm o prefixo `[Mageuni_EtiquetaOffline]` para grep fácil.

### Mass action não aparece no dropdown

1. Verifique se o módulo está ativo: `bin/magento module:status Mageuni_EtiquetaOffline`
2. Rode `bin/magento setup:upgrade` — `module:enable` sozinho não é suficiente.
3. Em **production mode**, rode `bin/magento setup:di:compile` após qualquer mudança em arquivos do módulo.
4. Limpe cache **e** assets: `bin/magento cache:flush && rm -rf pub/static/adminhtml/* var/view_preprocessed/*`
5. Faça **logout e login** no admin (a ACL é cacheada na sessão).
6. Confirme que o usuário tem a permissão `Mageuni_EtiquetaOffline::print`.

### Erro ao gerar PDF

1. Confira `var/log/etiqueta_offline.log` e `var/log/exception.log`.
2. Verifique se o TCPDF foi instalado: `composer show tecnickcom/tcpdf`
3. Se o logo estiver configurado, confirme que o arquivo existe em `pub/media/mageuni/etiquetaoffline/` e está legível pelo web server.

### Pedidos com endereços exóticos

Se os endereços da sua loja não seguem o layout brasileiro padrão `[rua, número, complemento, bairro]` no campo `street`, as etiquetas aparecerão com os campos desalinhados. O mapeamento é fixo nesta versão. Para ajustar, modifique `Model/Label/DataNormalizer.php`.

## Desinstalação

```bash
bin/magento module:disable Mageuni_EtiquetaOffline
rm -rf app/code/Mageuni/EtiquetaOffline
composer remove tecnickcom/tcpdf   # somente se nenhum outro módulo usar TCPDF
bin/magento setup:upgrade
bin/magento cache:flush
```

O módulo não cria tabelas nem colunas no banco — não há cleanup de schema.

## Licença

MIT — veja [LICENSE](LICENSE).

Você pode usar, modificar, distribuir e integrar este módulo em qualquer projeto (inclusive comercial) livremente. Não há garantia. O código-fonte permanece aberto e gratuito no repositório público — ninguém precisa pagar para usar este módulo.

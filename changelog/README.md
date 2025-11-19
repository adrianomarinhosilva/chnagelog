# Plugin Changelog para GLPI

Um plugin para gerenciamento de registros de changelog no GLPI.

## Funcionalidades

- Registro completo de mudanças e atualizações 
- Interface moderna e intuitiva
- Edição em linha dos registros
- Filtragem em tempo real
- Ordenação avançada
- Permissões por perfil
- Exclusivo para perfis específicos do GLPI

## Perfis com Acesso

O plugin está configurado para ser visível apenas para os seguintes perfis:
- 4, 24, 28, 30, 31, 33, 34, 35, 36, 37, 38, 39, 172, 176, 180

## Requisitos

- GLPI versão 9.5 ou superior
- PHP 7.4 ou superior

## Instalação

1. Baixe o arquivo ZIP do plugin
2. Extraia o conteúdo na pasta `/plugins` do seu GLPI
3. Renomeie a pasta para `changelog`
4. Navegue até `Configuração > Plugins` no seu GLPI
5. Instale e ative o plugin

## Uso

1. Acesse o plugin através do menu `Ferramentas > Changelog`
2. Utilize os botões na interface para adicionar, editar, duplicar ou excluir registros
3. Use os filtros no topo das colunas para encontrar registros específicos
4. Clique nos cabeçalhos das colunas para ordenar os dados

## Campos do Changelog

- **Data**: Data e hora da mudança
- **Resumo**: Descrição detalhada da mudança
- **Tipo**: Tipo de mudança (Correção, Melhoria, Implementação, Atualização)
- **Local Alvo**: Local onde a mudança foi aplicada
- **Local de Instalação**: Local onde a mudança foi instalada
- **Link GMUD**: Link para a GMUD relacionada
- **Estado**: Estado atual (Planejado, Em andamento, Concluído, Cancelado)
- **Versão**: Versão do software

## Edição em Linha

Para editar um campo:
1. Clique diretamente na célula que deseja modificar
2. Faça a alteração no campo que aparecerá
3. Clique no botão ✓ para salvar ou ✗ para cancelar

## Desinstalação

1. Navegue até `Configuração > Plugins` no seu GLPI
2. Desative o plugin
3. Desinstale o plugin

## Suporte

Para dúvidas ou suporte, entre em contato com o administrador do sistema.

## Licença

Este plugin é distribuído sob a licença GPLv2+.
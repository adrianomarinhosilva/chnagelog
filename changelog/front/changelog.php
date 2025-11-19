<?php
/**
 * Página principal do plugin Changelog
 */

include ("../../../inc/includes.php");

// Verificar se o usuário está autenticado
Session::checkLoginUser();

// Verificar se é uma solicitação de exportação LOGO NO INÍCIO
if (isset($_GET['export']) && $_GET['export'] == 1) {
   try {
      global $DB;
      
      // Parâmetros de busca e paginação
      $search = isset($_GET['search']) ? $_GET['search'] : '';
      $sort = isset($_GET['sort']) ? $_GET['sort'] : 'data';
      $order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
      
      // Construir critérios de pesquisa para exportação
      $criteria = [
         'SELECT' => '*',
         'FROM' => 'glpi_plugin_changelog_changelogs',
         'WHERE' => [],
         'ORDER' => "$sort $order"
      ];
      
      // Adicionar filtros de pesquisa
if (!empty($search)) {
   // Separar termos de busca
   $searchTerms = explode(' ', $search);
   $whereOr = [];
   
   foreach ($searchTerms as $term) {
      if (!empty(trim($term))) {
         $term = trim($term);
         $whereOr[] = [
            'OR' => [
               'titulo' => ['LIKE', "%$term%"],
               'resumo' => ['LIKE', "%$term%"],
               'passo_a_passo' => ['LIKE', "%$term%"],
               'tipo' => ['LIKE', "%$term%"],
               'local_alvo' => ['LIKE', "%$term%"],
               'local_instalacao' => ['LIKE', "%$term%"],
               'link_gmud' => ['LIKE', "%$term%"],
               'estado' => ['LIKE', "%$term%"],
               'versao' => ['LIKE', "%$term%"],
               // Adicione os campos que faltam aqui:
               'data' => ['LIKE', "%$term%"],           // Campo de data
               'tipo_mudanca' => ['LIKE', "%$term%"],   // Tipo de Mudança 
               'tipo_origem' => ['LIKE', "%$term%"],    // Tipo de Origem
               'arquivo_zip' => ['LIKE', "%$term%"]     // Nome do arquivo
            ]
         ];
      }
   }
   
   if (!empty($whereOr)) {
      $criteria['WHERE']['AND'] = $whereOr;
   }
}
      
      $result = $DB->request($criteria);
      
      // Limpar qualquer buffer de saída
      if (ob_get_length()) {
          ob_end_clean();
      }
      
      // Definir cabeçalhos para download forçado
      header('Content-Type: text/csv; charset=utf-8');
      header('Content-Disposition: attachment; filename="changelog_export_' . date('YmdHis') . '.csv"');
      header('Cache-Control: max-age=0');
      header('Pragma: public');
      
      // Abrir o stream de saída para CSV
      $output = fopen('php://output', 'w');
      
      // Adicionar BOM para UTF-8
      fprintf($output, chr(0xEF).chr(0xBB).chr(0xBF));
      
      // Cabeçalhos das colunas
      $headers = [
         'ID', 'Título', 'Data', 'Resumo', 'Tipo', 'Estado', 
         'Versão', 'Local Alvo', 'Local Instalação', 'Link GMUD', 
         'Tipo de Mudança', 'Tipo de Origem', 'Correlação', 
         'Passo a Passo', 'Data Criação', 'Data Modificação'
      ];
      
      // Escrever cabeçalhos
      fputcsv($output, $headers, ';'); // Usar ponto-e-vírgula como separador
      
      // Dados das linhas
      foreach ($result as $data) {
         // Obter informações de correlação
         $correlacao_texto = '-';
         if (!empty($data['correlacao_id']) && $data['correlacao_id'] > 0) {
            $correlacao = new PluginChangelogChangelog();
            if ($correlacao->getFromDB($data['correlacao_id'])) {
               $correlacao_texto = $correlacao->fields['titulo'];
            } else {
               $correlacao_texto = 'ID: ' . $data['correlacao_id'];
            }
         }
         
         // Formatar valores para o CSV
         $tipo_texto = '';
         switch ($data['tipo']) {
            case 'correcao':
               $tipo_texto = 'Correção';
               break;
            case 'melhoria':
               $tipo_texto = 'Melhoria';
               break;
            case 'implementacao':
               $tipo_texto = 'Implementação';
               break;
            case 'atualizacao':
               $tipo_texto = 'Atualização';
               break;
            default:
               $tipo_texto = $data['tipo'];
         }
         
         $estado_texto = '';
         switch ($data['estado']) {
            case 'planejado':
               $estado_texto = 'Planejado';
               break;
            case 'em_andamento':
               $estado_texto = 'Em andamento';
               break;
            case 'concluido':
               $estado_texto = 'Concluído';
               break;
            case 'cancelado':
               $estado_texto = 'Cancelado';
               break;
            default:
               $estado_texto = $data['estado'];
         }
         
         $tipo_mudanca_texto = $data['tipo_mudanca'] === 'fixa' ? 'Fixa' : 'Temporária';
         
         // Formatar tipo de origem com os novos valores
         $tipo_origem_texto = '';
         switch ($data['tipo_origem']) {
            case 'plugin_criado':
               $tipo_origem_texto = 'Via Plugin Criado';
               break;
            case 'plugin_marketplace':
               $tipo_origem_texto = 'Via Plugin Marketplace';
               break;
            case 'arquivo_core':
               $tipo_origem_texto = 'Via Arquivo Core';
               break;
            case 'servidor':
               $tipo_origem_texto = 'Via Servidor';
               break;
            case 'plugin': // Para compatibilidade com registros antigos
               $tipo_origem_texto = 'Via Plugin Criado';
               break;
            default:
               $tipo_origem_texto = $data['tipo_origem'];
         }
         
         // Preparar linha do CSV com dados formatados
         $row = [
            $data['id'],
            $data['titulo'],
            Html::convDateTime($data['data']),
            $data['resumo'],
            $tipo_texto,
            $estado_texto,
            $data['versao'],
            $data['local_alvo'],
            $data['local_instalacao'],
            $data['link_gmud'],
            $tipo_mudanca_texto,
            $tipo_origem_texto,
            $correlacao_texto,
            $data['passo_a_passo'] ?? '',
            !empty($data['date_creation']) ? Html::convDateTime($data['date_creation']) : '',
            !empty($data['date_mod']) ? Html::convDateTime($data['date_mod']) : ''
         ];
         
         // Escrever linha formatada
         fputcsv($output, $row, ';'); // Usar ponto-e-vírgula como separador
      }
      
      fclose($output);
      exit; // Importante: encerrar a execução aqui
   } catch (Exception $e) {
      error_log('Erro na exportação CSV: ' . $e->getMessage());
      die('Erro na exportação: ' . $e->getMessage());
   }
}

// Verificar permissões do GLPI
if (!Session::haveRight("config", READ) && !Session::haveRight("profile", READ)) {
   Html::displayRightError();
   exit;
}

// Obter token CSRF para formulários
$token = Session::getNewCSRFToken();

// Parâmetros de busca e paginação
$search = isset($_GET['search']) ? $_GET['search'] : '';
$page = isset($_GET['page']) ? intval($_GET['page']) : 1;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'data';
$order = isset($_GET['order']) ? $_GET['order'] : 'DESC';
$limit = isset($_GET['limit']) ? intval($_GET['limit']) : 15; // Registros por página, agora configurável
$offset = ($page - 1) * $limit;

// Filtros adicionais
$filtro_tipo_origem = isset($_GET['filtro_tipo_origem']) ? $_GET['filtro_tipo_origem'] : '';
$filtro_estado = isset($_GET['filtro_estado']) ? $_GET['filtro_estado'] : '';
$filtro_tipo = isset($_GET['filtro_tipo']) ? $_GET['filtro_tipo'] : '';

global $DB;

// Construir critérios de pesquisa
$criteria = [
   'SELECT' => '*',
   'FROM' => 'glpi_plugin_changelog_changelogs',
   'WHERE' => [],
   'ORDER' => "$sort $order",
   'LIMIT' => $limit,
   'OFFSET' => $offset
];

// Adicionar filtros de pesquisa
if (!empty($search)) {
   // Separar termos de busca
   $searchTerms = explode(' ', $search);
   $whereOr = [];
   
   foreach ($searchTerms as $term) {
      if (!empty(trim($term))) {
         $term = trim($term);
         
         // Prepare a busca por data - tente diferentes formatos
         $search_date_formats = [];
         
         // Tente determinar se o termo é uma data (formato DD-MM-YYYY ou similar)
         if (preg_match('/^\d{1,2}[-\/]\d{1,2}[-\/]\d{2,4}$/', $term) || 
             preg_match('/^\d{2,4}[-\/]\d{1,2}[-\/]\d{1,2}$/', $term) ||
             preg_match('/^\d{1,2}[-\/]\d{1,2}$/', $term) || 
             preg_match('/^\d{2,4}$/', $term)) {
             
            // Extrair os componentes numéricos da busca
            $date_parts = preg_split('/[-\/]/', $term);
            
            // Se for apenas um número (como '2025' ou '03')
            if (count($date_parts) == 1) {
               $number = $date_parts[0];
               if (strlen($number) == 4) {
                  // Provavelmente um ano (2025)
                  $search_date_formats[] = "$number"; // Ano em qualquer lugar
               } else {
                  // Provavelmente um mês ou dia (03)
                  $search_date_formats[] = "-$number-"; // Mês em qualquer lugar
                  $search_date_formats[] = "-$number "; // Dia em qualquer lugar
               }
            } 
            // Se forem dois números (como '03-31' ou '2025-03')
            else if (count($date_parts) == 2) {
               $search_date_formats[] = implode('-', $date_parts); // Tenta o formato exato
               // Vamos tentar em ordem inversa também
               $search_date_formats[] = $date_parts[1] . '-' . $date_parts[0];
            }
            // Se forem três números (como '31-03-2025')
            else if (count($date_parts) == 3) {
               // Tenta diferentes ordenações de DMY
               $search_date_formats[] = implode('-', $date_parts); // Original
               $search_date_formats[] = $date_parts[2] . '-' . $date_parts[1] . '-' . $date_parts[0]; // YMD
               $search_date_formats[] = $date_parts[2] . '-' . $date_parts[0] . '-' . $date_parts[1]; // YDM
               $search_date_formats[] = $date_parts[1] . '-' . $date_parts[0] . '-' . $date_parts[2]; // MDY
            }
         }
         
         $term_conditions = [
            'titulo'           => ['LIKE', "%$term%"],
            'resumo'           => ['LIKE', "%$term%"],
            'passo_a_passo'    => ['LIKE', "%$term%"],
            'tipo'             => ['LIKE', "%$term%"],
            'local_alvo'       => ['LIKE', "%$term%"],
            'local_instalacao' => ['LIKE', "%$term%"],
            'link_gmud'        => ['LIKE', "%$term%"],
            'estado'           => ['LIKE', "%$term%"],
            'versao'           => ['LIKE', "%$term%"],
            'tipo_mudanca'     => ['LIKE', "%$term%"],
            'tipo_origem'      => ['LIKE', "%$term%"],
            'arquivo_zip'      => ['LIKE', "%$term%"]
         ];
         
         // Adicionar busca de data apenas se parecer ser uma data
         if (!empty($search_date_formats)) {
            $date_conditions = [];
            foreach ($search_date_formats as $date_format) {
               $date_conditions[] = ['data' => ['LIKE', "%$date_format%"]];
            }
            $term_conditions = array_merge($term_conditions, $date_conditions);
         }
         
         $whereOr[] = ['OR' => $term_conditions];
      }
   }
   
   if (!empty($whereOr)) {
      $criteria['WHERE']['AND'] = $whereOr;
   }
}

// Aplicar filtros adicionais
if (!empty($filtro_tipo_origem)) {
   // Se o filtro for para um tipo específico
   $criteria['WHERE'][] = ['tipo_origem' => $filtro_tipo_origem];
}

if (!empty($filtro_estado)) {
   $criteria['WHERE'][] = ['estado' => $filtro_estado];
}

if (!empty($filtro_tipo)) {
   $criteria['WHERE'][] = ['tipo' => $filtro_tipo];
}

// Executar a consulta
$result = $DB->request($criteria);
$items = [];

foreach ($result as $data) {
   // Formatar valores para exibição
   $estado_classe = '';
   $estado_texto = '';
   
   switch ($data['estado']) {
      case 'planejado':
         $estado_classe = 'bg-blue-lt';
         $estado_texto = __('Planejado', 'changelog');
         break;
      case 'em_andamento':
         $estado_classe = 'bg-yellow-lt';
         $estado_texto = __('Em andamento', 'changelog');
         break;
      case 'concluido':
         $estado_classe = 'bg-green-lt';
         $estado_texto = __('Concluído', 'changelog');
         break;
      case 'cancelado':
         $estado_classe = 'bg-red-lt';
         $estado_texto = __('Cancelado', 'changelog');
         break;
      default:
         $estado_texto = $data['estado'];
   }
   
   // Formatar tipo
$tipo_texto = '';
$tipo_classe = '';
switch ($data['tipo']) {
   case 'correcao':
      $tipo_texto = __('Correção', 'changelog');
      $tipo_classe = 'tipo-correcao';
      break;
   case 'melhoria':
      $tipo_texto = __('Melhoria', 'changelog');
      $tipo_classe = 'tipo-melhoria';
      break;
   case 'implementacao':
      $tipo_texto = __('Implementação', 'changelog');
      $tipo_classe = 'tipo-implementacao';
      break;
   case 'atualizacao':
      $tipo_texto = __('Atualização', 'changelog');
      $tipo_classe = 'tipo-atualizacao';
      break;
   default:
      $tipo_texto = $data['tipo'];
      $tipo_classe = '';
}

// Formatar tipo de mudança
$tipo_mudanca_texto = '';
$tipo_mudanca_classe = '';

if ($data['tipo_mudanca'] === 'fixa') {
   $tipo_mudanca_texto = __('Fixa', 'changelog');
   $tipo_mudanca_classe = 'mudanca-fixa';
} else {
   $tipo_mudanca_texto = __('Temporária', 'changelog');
   $tipo_mudanca_classe = 'mudanca-temporaria';
}

// Formatar tipo de origem
$tipo_origem_texto = '';
$tipo_origem_classe = '';

switch ($data['tipo_origem']) {
   case 'plugin_criado':
      $tipo_origem_texto = __('Via Plugin Criado', 'changelog');
      $tipo_origem_classe = 'origem-plugin-criado';
      break;
   case 'plugin_marketplace':
      $tipo_origem_texto = __('Via Plugin Marketplace', 'changelog');
      $tipo_origem_classe = 'origem-plugin-marketplace';
      break;
   case 'arquivo_core':
      $tipo_origem_texto = __('Via Arquivo Core', 'changelog');
      $tipo_origem_classe = 'origem-arquivo-core';
      break;
   case 'servidor':
      $tipo_origem_texto = __('Via Servidor', 'changelog');
      $tipo_origem_classe = 'origem-servidor';
      break;
   default:
      // Para compatibilidade com registros antigos que usam 'plugin'
      if ($data['tipo_origem'] === 'plugin') {
         $tipo_origem_texto = __('Via Plugin Criado', 'changelog');
         $tipo_origem_classe = 'origem-plugin-criado';
      } else {
         $tipo_origem_texto = $data['tipo_origem'];
         $tipo_origem_classe = '';
      }
      break;
}

// Obter informações de correlação
$correlacao_texto = '-';
$correlacao_id = 0;
if (!empty($data['correlacao_id']) && $data['correlacao_id'] > 0) {
   $correlacao = new PluginChangelogChangelog();
   if ($correlacao->getFromDB($data['correlacao_id'])) {
      $correlacao_texto = $correlacao->fields['titulo'];
      $correlacao_id = $data['correlacao_id'];
   }
}
   
   // Verificar arquivo ZIP e criar URL de download
$arquivo_zip_url = '';
$tem_arquivo = false;
if (!empty($data['arquivo_zip'])) {
   $zip_path = GLPI_UPLOAD_DIR . '/changelog_files/' . $data['id'] . '_' . $data['arquivo_zip'];
   if (file_exists($zip_path)) {
      // Usar a forma correta de definir a URL para download direto
      $arquivo_zip_url = $CFG_GLPI['root_doc'] . "/front/document.send.php?file=_uploads/changelog_files/" . $data['id'] . '_' . $data['arquivo_zip'] . "&context=changelog&filename=" . urlencode($data['arquivo_zip']);
      $tem_arquivo = true;
   }
}
   
   $items[] = [
      'id' => $data['id'],
      'titulo' => $data['titulo'],
      'data' => Html::convDateTime($data['data']),
      'data_raw' => $data['data'],
      'resumo' => $data['resumo'],
      'resumo_truncado' => (strlen($data['resumo']) > 50) ? 
         substr($data['resumo'], 0, 50) . '...' : $data['resumo'],
      'passo_a_passo' => $data['passo_a_passo'] ?? '',
      'tipo' => $data['tipo'],
      'tipo_texto' => $tipo_texto,
      'tipo_classe' => $tipo_classe,
      'local_alvo' => $data['local_alvo'],
      'local_instalacao' => $data['local_instalacao'],
      'link_gmud' => $data['link_gmud'],
      'estado' => $data['estado'],
      'estado_texto' => $estado_texto,
      'estado_classe' => $estado_classe,
      'versao' => $data['versao'],
      'correlacao_id' => $correlacao_id,
      'correlacao_texto' => $correlacao_texto,
      'tipo_mudanca' => $data['tipo_mudanca'],
      'tipo_mudanca_texto' => $tipo_mudanca_texto,
      'tipo_mudanca_classe' => $tipo_mudanca_classe,
      'tipo_origem' => $data['tipo_origem'],
      'tipo_origem_texto' => $tipo_origem_texto,
      'tipo_origem_classe' => $tipo_origem_classe,
      'arquivo_zip' => $data['arquivo_zip'] ?? '',
      'arquivo_zip_url' => $arquivo_zip_url,
      'tem_arquivo' => $tem_arquivo,
      'date_creation' => isset($data['date_creation']) ? Html::convDateTime($data['date_creation']) : '',
      'date_mod' => isset($data['date_mod']) ? Html::convDateTime($data['date_mod']) : ''
   ];
}

// Contar total de registros para paginação
$count_criteria = $criteria;
unset($count_criteria['ORDER']);
unset($count_criteria['LIMIT']);
unset($count_criteria['OFFSET']);
$count_criteria['COUNT'] = 'total';
$count_result = $DB->request($count_criteria)->current();
$total_rows = $count_result['total'] ?? 0;
$total_pages = ceil($total_rows / $limit);

// Verificar se há permissão para adicionar/excluir
$canCreate = Session::haveRight("config", CREATE);
$canPurge = Session::haveRight("config", PURGE);

// Preparar cabeçalho da página
Html::header(
   __('Changelog', 'changelog'),
   $_SERVER['PHP_SELF'],
   "changelog"
);

// Carregar o script JavaScript
echo Html::script('/plugins/changelog/js/changelog.js');

// CSS adicional para melhorar a interface
echo "<style>
   .tab_cadre_fixehov th {
      cursor: pointer;
   }
   .sort-icon {
      margin-left: 5px;
   }
   .search-container {
      display: flex;
      align-items: center;
      margin-bottom: 15px;
      gap: 10px;
   }
   .search-container input {
      margin-right: 10px;
   }
   .changelog-status {
      padding: 3px 8px;
      border-radius: 12px;
      font-size: 0.85em;
      font-weight: 500;
      display: inline-block;
      text-align: center;
      min-width: 80px;
   }
   .modal-detail {
      display: none;
      position: fixed;
      z-index: 1000;
      left: 0;
      top: 0;
      width: 100%;
      height: 100%;
      overflow: auto;
      background-color: rgba(0,0,0,0.4);
   }
   .modal-content {
      background-color: #fefefe;
      margin: 10% auto;
      padding: 20px;
      border: 1px solid #888;
      border-radius: 5px;
      width: 80%;
      max-width: 800px;
   }
   .title-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      margin-bottom: 15px;
   }
   .title-row h3 {
      margin: 0;
   }
   .close {
      color: #aaa;
      float: right;
      font-size: 28px;
      font-weight: bold;
      cursor: pointer;
   }
   .close:hover {
      color: black;
   }
   .modal-detail table {
      width: 100%;
      border-collapse: collapse;
   }
   .modal-detail td {
      padding: 5px;
      border: 1px solid #ddd;
   }
   .modal-detail td:first-child {
      font-weight: bold;
      width: 30%;
      background-color: #f9f9f9;
   }
   .download-button {
      background-color: #4c7ca0;
      color: white;
      border: none;
      padding: 4px 8px;
      border-radius: 4px;
      cursor: pointer;
      font-size: 0.9em;
   }
   .download-button:hover {
      background-color: #3d637f;
   }
   .download-button i {
      margin-right: 5px;
   }
   .download-button.disabled {
      background-color: #ccc;
      cursor: not-allowed;
   }
   .filter-container {
      display: flex;
      gap: 10px;
   }
   .filter-container select {
      padding: 6px;
      border-radius: 4px;
      border: 1px solid #ddd;
   }
   .pagination-container {
      display: flex;
      align-items: center;
      justify-content: center;
      margin-top: 15px;
      clear: both;
   }
   .pagination-container select {
      margin-left: 10px;
      padding: 5px;
      border-radius: 4px;
      border: 1px solid #ddd;
   }
   .pagination {
      display: inline-block;
      padding-left: 0;
      margin: 0;
      border-radius: 4px;
   }
   .pagination > li {
      display: inline;
   }
   .pagination > li > a {
      position: relative;
      float: left;
      padding: 6px 12px;
      margin-left: -1px;
      line-height: 1.42857143;
      color: #4c7ca0;
      text-decoration: none;
      background-color: #fff;
      border: 1px solid #ddd;
   }
   .pagination > li:first-child > a {
      margin-left: 0;
      border-top-left-radius: 4px;
      border-bottom-left-radius: 4px;
   }
   .pagination > li:last-child > a {
      border-top-right-radius: 4px;
      border-bottom-right-radius: 4px;
   }
   .pagination > li > a:hover,
   .pagination > li > a:focus {
      z-index: 2;
      color: #3d637f;
      background-color: #eee;
      border-color: #ddd;
   }
   .pagination > .active > a,
   .pagination > .active > a:hover,
   .pagination > .active > a:focus {
      z-index: 3;
      color: #fff;
      cursor: default;
      background-color: #4c7ca0;
      border-color: #4c7ca0;
   }
   .pagination > .disabled > a,
   .pagination > .disabled > a:hover,
   .pagination > .disabled > a:focus {
      color: #777;
      cursor: not-allowed;
      background-color: #fff;
      border-color: #ddd;
   }
   .info-paginacao {
      margin-top: 10px;
      text-align: center;
      color: #666;
      clear: both;
   }
   /* Classes para tipos com cores */
   .tipo-correcao {
     background-color: #eeeef4;
     color: #4c5689;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   .tipo-melhoria {
     background-color: #edf4f3;
     color: #3c605b;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   .tipo-implementacao {
     background-color: #f2eef4;
     color: #5d4770;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   .tipo-atualizacao {
     background-color: #f4edef;
     color: #7d4959;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   /* Cores para tipos de mudança */
   .mudanca-fixa {
     background-color: #ebf3f7;
     color: #3b6b8a;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   .mudanca-temporaria {
     background-color: #f7f2e9;
     color: #a06b3f;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   /* Cores para tipos de origem */
   .origem-plugin-criado {
     background-color: #eef3ea;
     color: #4b6944;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   .origem-plugin-marketplace {
     background-color: #f7f5e8;
     color: #917c42;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   .origem-arquivo-core {
     background-color: #f3f3ea;
     color: #5e5b45;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   .origem-servidor {
     background-color: #f2efed;
     color: #5d4f48;
     padding: 3px 8px;
     border-radius: 12px;
     display: inline-block;
   }
   /* Link GMUD com ícone */
   .link-gmud {
     display: inline-flex;
     align-items: center;
     justify-content: center;
     color: #4c7ca0;
     text-decoration: none;
   }
   .link-gmud:hover {
     color: #3d637f;
   }
   .link-gmud i {
     margin-right: 5px;
   }
   /* Botão de limpar pesquisa */
   .search-clear-btn {
     margin-left: 5px;
     padding: 6px 12px;
     background-color: #f8f9fa;
     border: 1px solid #ddd;
     border-radius: 4px;
     cursor: pointer;
   }
   .search-clear-btn:hover {
     background-color: #e2e6ea;
   }
   /* Link de correlação */
   .correlacao-link {
     color: #4c7ca0;
     text-decoration: none;
     cursor: pointer;
   }
   .correlacao-link:hover {
     text-decoration: underline;
     color: #3d637f;
   }
</style>";

// Exibir a página
echo "<div class='center' style='width: 95%; margin: 0 auto;'>";

// Botões de ação e pesquisa no topo
echo "<div class='search-container'>";

// Início do formulário para pesquisa e filtros
echo "<form method='get' action='" . $_SERVER['PHP_SELF'] . "' class='d-flex' style='display: flex; align-items: center; flex-grow: 1;'>";
echo "<div style='position: relative; display: flex; align-items: center;'>";
echo "<input type='text' name='search' class='form-control' value='" . htmlspecialchars($search) . "' placeholder='" . __('Pesquisar...') . "' style='width: 300px;'>";

// Botão de limpar pesquisa (só aparece se houver texto na pesquisa)
if (!empty($search)) {
    echo "<a href='" . $_SERVER['PHP_SELF'] . "' class='search-clear-btn' title='" . __('Limpar pesquisa') . "'>
          <i class='fas fa-times'></i>
          </a>";
}
echo "</div>";

// Filtros dropdown na mesma linha da pesquisa
echo "<div class='filter-container'>";
// Filtro Tipo de Origem - ajustado para os novos valores
echo "<select name='filtro_tipo_origem' id='filtro_tipo_origem' onchange='aplicarFiltros()'>";
echo "<option value=''>" . __('Tipo de Origem: Todos', 'changelog') . "</option>";
echo "<option value='plugin_criado'" . ($filtro_tipo_origem === 'plugin_criado' ? ' selected' : '') . ">" . __('Via Plugin Criado', 'changelog') . "</option>";
echo "<option value='plugin_marketplace'" . ($filtro_tipo_origem === 'plugin_marketplace' ? ' selected' : '') . ">" . __('Via Plugin Marketplace', 'changelog') . "</option>";
echo "<option value='arquivo_core'" . ($filtro_tipo_origem === 'arquivo_core' ? ' selected' : '') . ">" . __('Via Arquivo Core', 'changelog') . "</option>";
echo "<option value='servidor'" . ($filtro_tipo_origem === 'servidor' ? ' selected' : '') . ">" . __('Via Servidor', 'changelog') . "</option>";
echo "</select>";

// Filtro Estado
echo "<select name='filtro_estado' id='filtro_estado' onchange='aplicarFiltros()'>";
echo "<option value=''>" . __('Estado: Todos', 'changelog') . "</option>";
echo "<option value='planejado'" . ($filtro_estado === 'planejado' ? ' selected' : '') . ">" . __('Planejado', 'changelog') . "</option>";
echo "<option value='em_andamento'" . ($filtro_estado === 'em_andamento' ? ' selected' : '') . ">" . __('Em andamento', 'changelog') . "</option>";
echo "<option value='concluido'" . ($filtro_estado === 'concluido' ? ' selected' : '') . ">" . __('Concluído', 'changelog') . "</option>";
echo "<option value='cancelado'" . ($filtro_estado === 'cancelado' ? ' selected' : '') . ">" . __('Cancelado', 'changelog') . "</option>";
echo "</select>";

// Filtro Tipo
echo "<select name='filtro_tipo' id='filtro_tipo' onchange='aplicarFiltros()'>";
echo "<option value=''>" . __('Tipo: Todos', 'changelog') . "</option>";
echo "<option value='correcao'" . ($filtro_tipo === 'correcao' ? ' selected' : '') . ">" . __('Correção', 'changelog') . "</option>";
echo "<option value='melhoria'" . ($filtro_tipo === 'melhoria' ? ' selected' : '') . ">" . __('Melhoria', 'changelog') . "</option>";
echo "<option value='implementacao'" . ($filtro_tipo === 'implementacao' ? ' selected' : '') . ">" . __('Implementação', 'changelog') . "</option>";
echo "<option value='atualizacao'" . ($filtro_tipo === 'atualizacao' ? ' selected' : '') . ">" . __('Atualização', 'changelog') . "</option>";
echo "</select>";
echo "</div>";
echo "</form>"; // Fim do formulário

// Botões de ação - agora fora do formulário
echo "<div style='margin-left: auto; display: flex; gap: 10px;'>";

// Botão Adicionar - Mantendo exatamente como está no código original
echo "<a href='/plugins/changelog/front/changelog.form.php' class='btn btn-success'>";
echo "<i class='fa-solid fa-plus'></i>&nbsp;" . __('Adicionar', 'changelog');
echo "</a>";

// Botão Exportar CSV
echo "<a href='javascript:void(0);' id='exportCsvBtn' class='btn btn-info'>
      <i class='fas fa-file-csv'></i>&nbsp;" . __('Exportar CSV', 'changelog') . "
    </a>";
echo "</div>";

echo "</div>"; // Fim do search-container

// Tabela de registros
echo "<table class='tab_cadre_fixehov'>";

// Cabeçalhos com ordenação
echo "<tr class='tab_bg_2'>";
$headers = [
   'titulo' => __('Título', 'changelog'),
   'data' => __('Data', 'changelog'),
   'tipo' => __('Tipo', 'changelog'),
   'estado' => __('Estado', 'changelog'),
   'tipo_mudanca' => __('Tipo de Mudança', 'changelog'),
   'tipo_origem' => __('Tipo de Origem', 'changelog'),
   'correlacao_id' => __('Correlação', 'changelog'),
   'link_gmud' => __('Link GMUD', 'changelog'),
   'arquivo_zip' => __('Arquivo', 'changelog') // Nova coluna para arquivos
];

foreach ($headers as $field => $label) {
   $current_order_icon = '';
   if ($sort === $field) {
      $current_order_icon = $order === 'ASC' ? 
         "<i class='fas fa-sort-up sort-icon'></i>" : 
         "<i class='fas fa-sort-down sort-icon'></i>";
      $new_order = $order === 'ASC' ? 'DESC' : 'ASC';
   } else {
      $new_order = 'ASC';
   }
   
   echo "<th onclick=\"window.location='?sort=$field&order=$new_order" . (!empty($search) ? "&search=" . urlencode($search) : "") . 
      ($page > 1 ? "&page=$page" : "") . "&limit=$limit" . 
      (!empty($filtro_tipo_origem) ? "&filtro_tipo_origem=" . urlencode($filtro_tipo_origem) : "") . 
      (!empty($filtro_estado) ? "&filtro_estado=" . urlencode($filtro_estado) : "") . 
      (!empty($filtro_tipo) ? "&filtro_tipo=" . urlencode($filtro_tipo) : "") . "'\"";
   
   // Aumentar a largura do título
   if ($field === 'titulo') {
      echo " style='width: 300px;'";
   }
   
   echo ">";
   echo $label . $current_order_icon;
   echo "</th>";
}

echo "<th>" . __('Ações') . "</th>";
echo "</tr>";

// Dados
if (empty($items)) {
  echo "<tr><td colspan='10' class='center'>" . __('Nenhum registro encontrado', 'changelog') . "</td></tr>";
} else {
  foreach ($items as $item) {
     echo "<tr class='tab_bg_1'>";
     echo "<td>" . htmlspecialchars(mb_strimwidth($item['titulo'], 0, 60, "...")) . "</td>"; // Título com largura aumentada
     echo "<td>" . $item['data'] . "</td>";
     
     // Tipo com classe CSS para cor
     echo "<td><span class='" . $item['tipo_classe'] . "'>" . $item['tipo_texto'] . "</span></td>";
     
     // Estado já tem classe para status
     echo "<td><span class='changelog-status " . $item['estado_classe'] . "'>" . $item['estado_texto'] . "</span></td>";
     
     // Tipo de mudança com classe CSS para cor
     echo "<td><span class='" . $item['tipo_mudanca_classe'] . "'>" . $item['tipo_mudanca_texto'] . "</span></td>";
     
     // Tipo de origem com classe CSS para cor
     echo "<td><span class='" . $item['tipo_origem_classe'] . "'>" . $item['tipo_origem_texto'] . "</span></td>";
     
     // Correlação com link para abrir o modal
     echo "<td>";
     if ($item['correlacao_id'] > 0) {
        echo "<a href='javascript:void(0);' class='correlacao-link' onclick='showDetailById(" . $item['correlacao_id'] . "); return false;'>" . 
             htmlspecialchars($item['correlacao_texto']) . 
             "</a>";
     } else {
        echo "-";
     }
     echo "</td>";
     
     // Coluna para Link GMUD com ícone
echo "<td>";
if (!empty($item['link_gmud'])) {
   echo "<a href='" . htmlspecialchars($item['link_gmud']) . "' target='_blank' class='link-gmud' title='" . __('Abrir Link GMUD') . "'>
            <i class='fas fa-external-link-alt'></i> GMUD
         </a>";
} else {
   echo "<span class='no-link-gmud'>Sem GMUD</span>";  // Texto customizado quando não há link
}
echo "</td>";

     // Nova coluna para download de arquivo
     echo "<td class='center'>";
     if ($item['tem_arquivo']) {
        echo "<a href='" . $item['arquivo_zip_url'] . "' class='download-button' title='" . __('Baixar arquivo', 'changelog') . "' download='" . htmlspecialchars($item['arquivo_zip']) . "'>
              <i class='fas fa-download'></i> " . htmlspecialchars(mb_strimwidth($item['arquivo_zip'], 0, 15, "...")) . "
           </a>";
     } else {
        echo "<span class='download-button disabled' title='" . __('Sem arquivo', 'changelog') . "'>
              <i class='fas fa-times'></i> " . __('Sem arquivo', 'changelog') . "
           </span>";
     }
     echo "</td>";

     // Ações
     echo "<td class='center'>";
     echo "<a href='#' onclick='showDetail(" . json_encode($item) . "); return false;' class='btn btn-info' title='" . __('Visualizar') . "'><i class='fas fa-eye'></i></a> ";
     echo "<a href='changelog.form.php?id=" . $item['id'] . "' class='btn btn-primary' title='" . __('Editar') . "'><i class='fas fa-pencil-alt'></i></a> ";
     
     if ($canPurge) {
        echo "<a href='#' onclick='confirmDelete(" . $item['id'] . "); return false;' class='btn btn-danger btn-sm' title='" . __('Excluir') . "'><i class='fas fa-trash-alt'></i></a>";
     }
     
     echo "</td>";
     echo "</tr>";
  }
}

echo "</table>";

// Paginação com seletor de registros por página
echo "<div class='pagination-container'>";

// Seletor de registros por página
echo "<div class='items-per-page'>";
echo "<select id='limitSelector' onchange='mudarRegistrosPorPagina()'>";
$opcoes_limit = [10, 15, 25, 50, 100];
foreach ($opcoes_limit as $opcao) {
  echo "<option value='$opcao'" . ($limit == $opcao ? " selected" : "") . ">$opcao</option>";
}
echo "</select> " . __('registros por página', 'changelog');
echo "</div>";

if ($total_pages > 1) {
  echo "<ul class='pagination'>";
  
  $url_params = [];
  if (!empty($search)) $url_params[] = "search=" . urlencode($search);
  if (!empty($sort)) $url_params[] = "sort=$sort";
  if (!empty($order)) $url_params[] = "order=$order";
  if (!empty($limit)) $url_params[] = "limit=$limit";
  if (!empty($filtro_tipo_origem)) $url_params[] = "filtro_tipo_origem=" . urlencode($filtro_tipo_origem);
  if (!empty($filtro_estado)) $url_params[] = "filtro_estado=" . urlencode($filtro_estado);
  if (!empty($filtro_tipo)) $url_params[] = "filtro_tipo=" . urlencode($filtro_tipo);
  
  $url_base = $_SERVER['PHP_SELF'] . "?" . implode("&", $url_params);
  
  // Primeira página
  echo "<li" . ($page == 1 ? " class='disabled'" : "") . ">";
  echo "<a href='" . $url_base . "&page=1'>&laquo;</a>";
  echo "</li>";
  
  // Página anterior
  echo "<li" . ($page == 1 ? " class='disabled'" : "") . ">";
  echo "<a href='" . $url_base . "&page=" . max(1, $page - 1) . "'>&lsaquo;</a>";
  echo "</li>";
  
  // Páginas numeradas
  $start_page = max(1, $page - 2);
  $end_page = min($total_pages, $start_page + 4);
  
  for ($i = $start_page; $i <= $end_page; $i++) {
     echo "<li" . ($page == $i ? " class='active'" : "") . ">";
     echo "<a href='" . $url_base . "&page=$i'>$i</a>";
     echo "</li>";
  }
  
  // Próxima página
  echo "<li" . ($page == $total_pages ? " class='disabled'" : "") . ">";
  echo "<a href='" . $url_base . "&page=" . min($total_pages, $page + 1) . "'>&rsaquo;</a>";
  echo "</li>";
  
  // Última página
  echo "<li" . ($page == $total_pages ? " class='disabled'" : "") . ">";
  echo "<a href='" . $url_base . "&page=$total_pages'>&raquo;</a>";
  echo "</li>";
  
  echo "</ul>";
}
echo "</div>";

// Exibir informações de paginação
echo "<div class='info-paginacao'>";
echo sprintf(
  __('Exibindo %s a %s de %s registros', 'changelog'),
  $total_rows > 0 ? $offset + 1 : 0,
  min($offset + $limit, $total_rows),
  $total_rows
);
echo "</div>";

// Modal para visualização detalhada
echo "<div id='detailModal' class='modal-detail'>
  <div class='modal-content'>
     <div class='title-row'>
        <h3 id='detailTitle'></h3>
        <span class='close' onclick='closeDetail()'><i class='fas fa-times'></i></span>
     </div>
     <div id='detailContent'></div>
  </div>
</div>";

// Modal para confirmar exclusão
echo "<div id='deleteModal' class='modal-detail'>
  <div class='modal-content' style='max-width: 500px;'>
     <span class='close' onclick='closeDelete()'>&times;</span>
     <h3>" . __('Confirmar Exclusão', 'changelog') . "</h3>
     <p>" . __('Tem certeza que deseja excluir este registro? Esta ação não pode ser desfeita.', 'changelog') . "</p>
     <form id='deleteForm' method='post' action='changelog.form.php'>
        <input type='hidden' name='_glpi_csrf_token' value='" . $token . "'>
        <input type='hidden' name='id' id='deleteId'>
        <div style='margin-top: 20px; text-align: right;'>
           <button type='button' class='btn btn-secondary' onclick='closeDelete()'>" . __('Cancelar') . "</button>
           <button type='submit' name='delete' class='btn btn-danger'>" . __('Excluir', 'changelog') . "</button>
        </div>
     </form>
  </div>
</div>";

// JavaScript para a interface
echo "<script>
function showDetail(item) {
  // Preencher o modal com os detalhes
  document.getElementById('detailTitle').textContent = item.titulo || 'Detalhes do Registro';
  
  let html = '<table>';
  
  // Informações básicas
  html += '<tr><td>" . __('ID') . ":</td><td>' + item.id + '</td></tr>';
  html += '<tr><td>" . __('Data', 'changelog') . ":</td><td>' + item.data + '</td></tr>';
  html += '<tr><td>" . __('Estado', 'changelog') . ":</td><td><span class=\"changelog-status ' + item.estado_classe + '\">' + item.estado_texto + '</span></td></tr>';
  html += '<tr><td>" . __('Tipo', 'changelog') . ":</td><td><span class=\"' + item.tipo_classe + '\">' + item.tipo_texto + '</span></td></tr>';
  html += '<tr><td>" . __('Versão', 'changelog') . ":</td><td>' + item.versao + '</td></tr>';
  html += '<tr><td>" . __('Tipo de Mudança', 'changelog') . ":</td><td><span class=\"' + item.tipo_mudanca_classe + '\">' + item.tipo_mudanca_texto + '</span></td></tr>';
  html += '<tr><td>" . __('Tipo de Origem', 'changelog') . ":</td><td><span class=\"' + item.tipo_origem_classe + '\">' + item.tipo_origem_texto + '</span></td></tr>';
  
  // Correlação (com link se houver)
  if (item.correlacao_id > 0) {
     html += '<tr><td>" . __('Correlação', 'changelog') . ":</td><td><a href=\"javascript:void(0);\" class=\"correlacao-link\" onclick=\"showDetailById(' + item.correlacao_id + '); return false;\">' + item.correlacao_texto + '</a></td></tr>';
  } else {
     html += '<tr><td>" . __('Correlação', 'changelog') . ":</td><td>' + item.correlacao_texto + '</td></tr>';
  }
  
  html += '<tr><td>" . __('Local Alvo', 'changelog') . ":</td><td>' + item.local_alvo + '</td></tr>';
  html += '<tr><td>" . __('Local Instalação', 'changelog') . ":</td><td>' + item.local_instalacao + '</td></tr>';
  
  // Link GMUD com ícone
  if (item.link_gmud) {
     html += '<tr><td>" . __('Link GMUD', 'changelog') . ":</td><td><a href=\"' + item.link_gmud + '\" target=\"_blank\" class=\"link-gmud\"><i class=\"fas fa-external-link-alt\"></i> ' + item.link_gmud + '</a></td></tr>';
  } else {
     html += '<tr><td>" . __('Link GMUD', 'changelog') . ":</td><td>Não informado</td></tr>';
  }
  
  // Arquivo ZIP
if (item.tem_arquivo) {
  html += '<tr><td>" . __('Arquivo ZIP', 'changelog') . ":</td><td><a href=\"' + item.arquivo_zip_url + '\" class=\"btn btn-sm btn-info\" download=\"' + item.arquivo_zip + '\"><i class=\"fas fa-download\"></i> ' + item.arquivo_zip + '</a></td></tr>';
} else {
  html += '<tr><td>" . __('Arquivo ZIP', 'changelog') . ":</td><td>Nenhum arquivo anexado</td></tr>';
}
  
  // Resumo e Passo a Passo
  html += '<tr><td>" . __('Resumo', 'changelog') . ":</td><td>' + (item.resumo || 'Não informado') + '</td></tr>';
  
  if (item.passo_a_passo) {
     html += '<tr><td>" . __('Passo a Passo', 'changelog') . ":</td><td>' + item.passo_a_passo + '</td></tr>';
  }
  
  // Informações de criação/modificação
  if (item.date_creation) {
     html += '<tr><td>" . __('Criado em') . ":</td><td>' + item.date_creation + '</td></tr>';
  }
  
  if (item.date_mod) {
     html += '<tr><td>" . __('Modificado em') . ":</td><td>' + item.date_mod + '</td></tr>';
  }
  
  html += '</table>';
  
  // Adicionar links para edição/exclusão
  html += '<div style=\"margin-top: 20px; text-align: right;\">';
  html += '<a href=\"changelog.form.php?id=' + item.id + '\" class=\"btn btn-primary\"><i class=\"fas fa-pencil-alt\">&nbsp</i> " . __('Editar', 'changelog') . "</a> ';
  
  // Botão excluir (condicional à permissão)
  if (" . ($canPurge ? 'true' : 'false') . ") {
     html += '<button onclick=\"confirmDelete(' + item.id + '); closeDetail();\" class=\"btn btn-danger\"><i class=\"fas fa-trash-alt\"></i> " . __('Excluir', 'changelog') . "</button>';
  }
  
  html += '</div>';
  
  document.getElementById('detailContent').innerHTML = html;
  document.getElementById('detailModal').style.display = 'block';
}

// Nova função para buscar e mostrar detalhes pelo ID
function showDetailById(id) {
  // Fazer uma requisição AJAX para buscar os detalhes do registro
  fetch('/plugins/changelog/ajax/changelog.php?action=get_item&id=' + id)
    .then(response => response.json())
    .then(result => {
      if (result.success) {
        // Converter formato de dados para compatibilidade com showDetail
        const data = result.data;
        
        // Definir classes CSS para os tipos
        let tipo_classe = '';
        switch (data.tipo) {
          case 'correcao': tipo_classe = 'tipo-correcao'; break;
          case 'melhoria': tipo_classe = 'tipo-melhoria'; break;
          case 'implementacao': tipo_classe = 'tipo-implementacao'; break;
          case 'atualizacao': tipo_classe = 'tipo-atualizacao'; break;
        }
        
        // Definir classes CSS para estado
        let estado_classe = '';
        switch (data.estado) {
          case 'planejado': estado_classe = 'bg-blue-lt'; break;
          case 'em_andamento': estado_classe = 'bg-yellow-lt'; break;
          case 'concluido': estado_classe = 'bg-green-lt'; break;
          case 'cancelado': estado_classe = 'bg-red-lt'; break;
        }
        
        // Definir classes CSS para tipo de mudança
        let tipo_mudanca_classe = data.tipo_mudanca === 'fixa' ? 'mudanca-fixa' : 'mudanca-temporaria';
        
        // Definir classes CSS para tipo de origem
        let tipo_origem_classe = '';
        switch (data.tipo_origem) {
          case 'plugin_criado': tipo_origem_classe = 'origem-plugin-criado'; break;
          case 'plugin_marketplace': tipo_origem_classe = 'origem-plugin-marketplace'; break;
          case 'arquivo_core': tipo_origem_classe = 'origem-arquivo-core'; break;
          case 'servidor': tipo_origem_classe = 'origem-servidor'; break;
          case 'plugin': tipo_origem_classe = 'origem-plugin-criado'; break; // Compatibilidade
        }
        
        // Formatar para showDetail
        const item = {
          id: data.id,
          titulo: data.titulo,
          data: data.data,
          estado: data.estado,
          estado_texto: data.estado_texto || data.estado,
          estado_classe: estado_classe,
          tipo: data.tipo,
          tipo_texto: data.tipo_texto || data.tipo,
          tipo_classe: tipo_classe,
          versao: data.versao,
          tipo_mudanca: data.tipo_mudanca,
          tipo_mudanca_texto: data.tipo_mudanca_texto || (data.tipo_mudanca === 'fixa' ? 'Fixa' : 'Temporária'),
          tipo_mudanca_classe: tipo_mudanca_classe,
          tipo_origem: data.tipo_origem,
          tipo_origem_texto: data.tipo_origem_texto || data.tipo_origem,
          tipo_origem_classe: tipo_origem_classe,
          correlacao_id: data.correlacao_id || 0,
          correlacao_texto: data.correlacao_texto || '-',
          local_alvo: data.local_alvo,
          local_instalacao: data.local_instalacao,
          link_gmud: data.link_gmud,
          resumo: data.resumo,
          passo_a_passo: data.passo_a_passo,
          date_creation: data.date_creation,
          date_mod: data.date_mod,
          arquivo_zip: data.arquivo_zip,
          tem_arquivo: data.arquivo_zip && data.arquivo_zip_existe,
          arquivo_zip_url: data.arquivo_zip_url
        };
        
        // Mostrar detalhes
        showDetail(item);
      } else {
        alert('Erro ao carregar detalhes do registro: ' + (result.message || 'Registro não encontrado'));
      }
    })
    .catch(error => {
      console.error('Erro na requisição AJAX:', error);
      alert('Erro ao buscar detalhes do registro');
    });
}

function closeDetail() {
  document.getElementById('detailModal').style.display = 'none';
}

function confirmDelete(id) {
  document.getElementById('deleteId').value = id;
  document.getElementById('deleteModal').style.display = 'block';
}

function closeDelete() {
  document.getElementById('deleteModal').style.display = 'none';
}

// JavaScript para exportação CSV
document.getElementById('exportCsvBtn').addEventListener('click', function() {
  // Construir URL de exportação mantendo os filtros atuais
  let url = '" . $_SERVER['PHP_SELF'] . "?export=1';
  
  // Adicionar parâmetros de pesquisa e ordenação
  if ('" . htmlspecialchars($search) . "') {
     url += '&search=" . htmlspecialchars($search) . "';
  }
  
  if ('" . $sort . "') {
     url += '&sort=" . $sort . "';
  }
  
  if ('" . $order . "') {
     url += '&order=" . $order . "';
  }
  
  // Adicionar filtros adicionais
  if (document.getElementById('filtro_tipo_origem').value) {
     url += '&filtro_tipo_origem=' + document.getElementById('filtro_tipo_origem').value;
  }
  
  if (document.getElementById('filtro_estado').value) {
     url += '&filtro_estado=' + document.getElementById('filtro_estado').value;
  }
  
  if (document.getElementById('filtro_tipo').value) {
     url += '&filtro_tipo=' + document.getElementById('filtro_tipo').value;
  }
  
  // Redirecionar para a URL de exportação
  window.location.href = url;
});

// Função para aplicar filtros
function aplicarFiltros() {
  let url = '" . $_SERVER['PHP_SELF'] . "?';
  
  // Adicionar termo de pesquisa
  if ('" . htmlspecialchars($search) . "') {
     url += '&search=" . htmlspecialchars($search) . "';
  }
  
  // Adicionar ordenação
  if ('" . $sort . "') {
     url += '&sort=" . $sort . "';
  }
  
  if ('" . $order . "') {
     url += '&order=" . $order . "';
  }
  
  // Adicionar limite de registros por página
  url += '&limit=" . $limit . "';
  
  // Adicionar filtros selecionados
  const filtroTipoOrigem = document.getElementById('filtro_tipo_origem').value;
  if (filtroTipoOrigem) {
     url += '&filtro_tipo_origem=' + encodeURIComponent(filtroTipoOrigem);
  }
  
  const filtroEstado = document.getElementById('filtro_estado').value;
  if (filtroEstado) {
     url += '&filtro_estado=' + encodeURIComponent(filtroEstado);
  }
  
  const filtroTipo = document.getElementById('filtro_tipo').value;
  if (filtroTipo) {
     url += '&filtro_tipo=' + encodeURIComponent(filtroTipo);
  }
  
  // Redirecionar para aplicar os filtros
  window.location.href = url;
}

// Função para mudar registros por página
function mudarRegistrosPorPagina() {
  let url = '" . $_SERVER['PHP_SELF'] . "?';
  
  // Manter termo de pesquisa
  if ('" . htmlspecialchars($search) . "') {
     url += '&search=" . htmlspecialchars($search) . "';
  }
  
  // Manter ordenação
  if ('" . $sort . "') {
     url += '&sort=" . $sort . "';
  }
  
  if ('" . $order . "') {
     url += '&order=" . $order . "';
  }
  
  // Adicionar novo limite selecionado
  url += '&limit=' + document.getElementById('limitSelector').value;
  // Manter filtros
  if ('" . htmlspecialchars($filtro_tipo_origem) . "') {
     url += '&filtro_tipo_origem=" . htmlspecialchars($filtro_tipo_origem) . "';
  }
  
  if ('" . htmlspecialchars($filtro_estado) . "') {
     url += '&filtro_estado=" . htmlspecialchars($filtro_estado) . "';
  }
  
  if ('" . htmlspecialchars($filtro_tipo) . "') {
     url += '&filtro_tipo=" . htmlspecialchars($filtro_tipo) . "';
  }
  
  // Voltar para página 1 ao mudar o limite
  url += '&page=1';
  
  // Redirecionar para aplicar o novo limite
  window.location.href = url;
}

// Fechar modais quando clica fora
window.onclick = function(event) {
  if (event.target == document.getElementById('detailModal')) {
     closeDetail();
  }
  if (event.target == document.getElementById('deleteModal')) {
     closeDelete();
  }
}
</script>";

echo "</div>";

// Rodapé da página
Html::footer();
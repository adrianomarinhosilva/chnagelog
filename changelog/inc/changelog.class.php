<?php
/**
 * Classe do Changelog
 */
class PluginChangelogChangelog extends CommonDBTM {
   
   static $rightname = 'config'; // Alterado para usar o rightname nativo do GLPI
   
   public static function getTypeName($nb = 0) {
      return _n('Changelog', 'Changelogs', $nb, 'changelog');
   }
   
   /**
    * Definir abas da interface
    */
   function defineTabs($options = []) {
      $tabs = [];
      $tabs[1] = self::getTypeName(2);
      return $tabs;
   }
   
   /**
    * Obter o nome da tabela
    */
   static function getTable($classname = null) {
      return 'glpi_plugin_changelog_changelogs';
   }
   
   /**
    * Definir menus
    */
   static function getMenuName() {
      return __('Changelog', 'changelog');
   }
   
   /**
    * Definir ícone do menu
    */
   static function getIcon() {
      return 'fas fa-history';
   }
   
   /**
    * Adicionar os itens do menu
    */
   static function getMenuContent() {
   global $CFG_GLPI;

   // Verificar permissões
   if (Session::haveRight("config", READ) || Session::haveRight("profile", READ)) {
      $menu = [];
      $menu['title'] = self::getMenuName();
      $menu['page']  = '/plugins/changelog/front/changelog.php';
      $menu['icon']  = 'fas fa-history';

      // Remover a estrutura aninhada para torná-lo um item de menu principal
      return $menu;
   }
   return false;
}
   
   /**
    * Estados possíveis para o changelog
    */
   static function getStates() {
      return [
         'planejado'    => __('Planejado', 'changelog'),
         'em_andamento' => __('Em andamento', 'changelog'),
         'concluido'    => __('Concluído', 'changelog'),
         'cancelado'    => __('Cancelado', 'changelog'),
      ];
   }
   
   /**
    * Tipos possíveis para o changelog
    */
   static function getTypes() {
      return [
         'correcao'      => __('Correção', 'changelog'),
         'melhoria'      => __('Melhoria', 'changelog'),
         'implementacao' => __('Implementação', 'changelog'),
         'atualizacao'   => __('Atualização', 'changelog'),
      ];
   }
   
   /**
    * Tipos de mudança (fixa ou temporária)
    */
   static function getTiposMudanca() {
      return [
         'fixa'         => __('Fixa', 'changelog'),
         'temporaria'   => __('Temporária', 'changelog'),
      ];
   }
   
   /**
    * Tipos de origem (atualizado com os novos tipos)
    */
   static function getTiposOrigem() {
      return [
         'plugin_criado'      => __('Via Plugin Criado', 'changelog'),
         'plugin_marketplace' => __('Via Plugin Marketplace', 'changelog'),
         'arquivo_core'       => __('Via Arquivo Core', 'changelog'),
         'servidor'           => __('Via Servidor', 'changelog'),
      ];
   }
   
   /**
    * Preparar dados para inserção/atualização
    */
   function prepareInputForAdd($input) {
      if (!isset($input['data']) || empty($input['data'])) {
         $input['data'] = date('Y-m-d H:i:s');
      }
      
      $input['date_creation'] = date('Y-m-d H:i:s');
      $input['users_id_creator'] = Session::getLoginUserID();
      
      return $input;
   }
   
   /**
    * Preparar dados para atualização
    */
   function prepareInputForUpdate($input) {
      $input['date_mod'] = date('Y-m-d H:i:s');
      $input['users_id_lastupdater'] = Session::getLoginUserID();
      
      return $input;
   }
   
   /**
    * Função para obter itens para dropdown de correlação
    */
   static function getCorrelacaoItems() {
      global $DB;
      
      $items = [];
      $items[0] = __('Nenhum', 'changelog');
      
      $query = "SELECT id, titulo, data FROM " . self::getTable() . " ORDER BY data DESC";
      $result = $DB->query($query);
      
      while ($data = $DB->fetchAssoc($result)) {
         $items[$data['id']] = $data['titulo'] . ' (' . Html::convDateTime($data['data']) . ')';
      }
      
      return $items;
   }
   
   /**
    * Pegar dados para AJAX
    */
   public static function getItemsForAjax($search = '', $sort = 'data', $order = 'DESC', $limit = 15, $offset = 0) {
      global $DB;
      
      // Construir critérios de pesquisa
      $criteria = [
         'SELECT' => '*',
         'FROM'   => self::getTable(),
         'WHERE'  => [],
         'ORDER'  => "$sort $order",
         'LIMIT'  => (int)$limit,
         'OFFSET' => (int)$offset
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
                     'tipo_origem'      => ['LIKE', "%$term%"]
                  ]
               ];
            }
         }
         
         if (!empty($whereOr)) {
            $criteria['WHERE']['AND'] = $whereOr;
         }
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
            $correlacao = new self();
            if ($correlacao->getFromDB($data['correlacao_id'])) {
               $correlacao_texto = $correlacao->fields['titulo'];
               $correlacao_id = $data['correlacao_id'];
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
            'date_creation' => isset($data['date_creation']) ? Html::convDateTime($data['date_creation']) : '',
            'date_mod' => isset($data['date_mod']) ? Html::convDateTime($data['date_mod']) : ''
         ];
      }
      
      // Contar total para paginação
      $count_criteria = $criteria;
      unset($count_criteria['ORDER']);
      unset($count_criteria['LIMIT']);
      unset($count_criteria['OFFSET']);
      $count_criteria['COUNT'] = 'total';
      $count_result = $DB->request($count_criteria)->current();
      $total = $count_result['total'] ?? 0;
      
      return [
         'items' => $items,
         'total' => $total
      ];
   }
   
   /**
    * Mostrar formulário
    */
   function showForm($ID, $options = []) {
      global $CFG_GLPI;
      
      $this->initForm($ID, $options);
      
      echo "<div class='card'>";
      echo "<div class='card-header'>";
      echo "<h4>" . ($ID > 0 ? __('Editar Registro', 'changelog') : __('Adicionar Registro', 'changelog')) . "</h4>";
      echo "</div>";
      echo "<div class='card-body'>";
      
      echo "<form name='form' method='post' action='" . $options['target'] . "' enctype='multipart/form-data' class='row g-3'>";
      echo "<input type='hidden' name='_glpi_csrf_token' value='" . Session::getNewCSRFToken() . "'>";
      
      if ($ID > 0) {
         echo "<input type='hidden' name='id' value='$ID'>";
      }
      
      // Layout em linhas
      echo "<div class='form-row'>";
      echo "<div class='form-group col-md-8'>";
      echo "<label for='titulo'>" . __('Título', 'changelog') . "</label>";
      echo "<input type='text' class='form-control' id='titulo' name='titulo' value='" . 
         (isset($this->fields['titulo']) ? htmlspecialchars($this->fields['titulo']) : '') . 
         "' required>";
      echo "</div>";
      
      echo "<div class='form-group col-md-4'>";
      echo "<label for='data'>" . __('Data', 'changelog') . "</label>";
      $date_value = isset($this->fields['data']) ? $this->fields['data'] : date('Y-m-d H:i:s');
      Html::showDateTimeField("data", ['value' => $date_value, 'required' => true]);
      echo "</div>";
      echo "</div>";
      
      // Linha 2
      echo "<div class='form-row'>";
      echo "<div class='form-group col-md-4'>";
      echo "<label for='estado'>" . __('Estado', 'changelog') . "</label>";
      $options_estado = self::getStates();
      $estado_value = isset($this->fields['estado']) ? $this->fields['estado'] : '';
      Dropdown::showFromArray('estado', $options_estado, ['value' => $estado_value, 'required' => true]);
      echo "</div>";
      
      echo "<div class='form-group col-md-4'>";
      echo "<label for='tipo'>" . __('Tipo', 'changelog') . "</label>";
      $tipos = self::getTypes();
      $tipo_value = isset($this->fields['tipo']) ? $this->fields['tipo'] : '';
      Dropdown::showFromArray('tipo', $tipos, ['value' => $tipo_value, 'required' => true]);
      echo "</div>";
      
      echo "<div class='form-group col-md-4'>";
      echo "<label for='versao'>" . __('Versão', 'changelog') . "</label>";
      echo "<input type='text' class='form-control' id='versao' name='versao' value='" . 
         (isset($this->fields['versao']) ? htmlspecialchars($this->fields['versao']) : '') . 
         "' required>";
      echo "</div>";
      echo "</div>";
      
      // Resto dos campos... (conforme necessário)
      
      // Botões de ação
      echo "<div class='text-center mt-3'>";
      
      if ($ID > 0) {
         // Botões para edição
         echo "<button type='submit' name='update' class='btn btn-primary'>";
         echo "<i class='ti ti-device-floppy'></i> " . __('Salvar', 'changelog');
         echo "</button> ";
         
         echo "<button type='submit' name='delete' class='btn btn-danger' onclick='return confirm(\"" . __('Tem certeza que deseja excluir este registro?', 'changelog') . "\");'>";
         echo "<i class='ti ti-trash'></i> " . __('Excluir', 'changelog');
         echo "</button> ";
         
         echo "<button type='submit' name='duplicate' class='btn btn-info'>";
         echo "<i class='ti ti-copy'></i> " . __('Duplicar', 'changelog');
         echo "</button>";
      } else {
         // Botão para adição
         echo "<button type='submit' name='add' class='btn btn-success'>";
         echo "<i class='ti ti-plus'></i> " . __('Adicionar', 'changelog');
         echo "</button>";
      }
      
      echo "</div>";
      
      echo "</form>";
      
      echo "</div>"; // Fecha card-body
      echo "</div>"; // Fecha card
      
      return true;
   }
   
   /**
    * Obter configurações de massiveActions
    */
   function getSpecificMassiveActions($checkitem = null) {
      $actions = parent::getSpecificMassiveActions($checkitem);
      
      // Adicionar ações em massa específicas
      $actions['PluginChangelogChangelog:update_estado'] = __('Atualizar estado', 'changelog');
      $actions['PluginChangelogChangelog:update_tipo_mudanca'] = __('Atualizar tipo de mudança', 'changelog');
      $actions['PluginChangelogChangelog:update_tipo_origem'] = __('Atualizar tipo de origem', 'changelog');
      
      return $actions;
   }
   
   /**
    * Executar ações em massa
    */
   static function processMassiveActionsForOneItemtype(MassiveAction $ma, CommonDBTM $item, array $ids) {
      switch ($ma->getAction()) {
         case 'update_estado':
            $estado = $ma->getInput('estado');
            foreach ($ids as $id) {
               if ($item->update(['id' => $id, 'estado' => $estado])) {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_OK);
               } else {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_KO);
               }
            }
            return;
            
         case 'update_tipo_mudanca':
            $tipo_mudanca = $ma->getInput('tipo_mudanca');
            foreach ($ids as $id) {
               if ($item->update(['id' => $id, 'tipo_mudanca' => $tipo_mudanca])) {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_OK);
               } else {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_KO);
               }
            }
            return;
            
         case 'update_tipo_origem':
            $tipo_origem = $ma->getInput('tipo_origem');
            foreach ($ids as $id) {
               if ($item->update(['id' => $id, 'tipo_origem' => $tipo_origem])) {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_OK);
               } else {
                  $ma->itemDone($item->getType(), $id, MassiveAction::ACTION_KO);
               }
            }
            return;
      }
      
      parent::processMassiveActionsForOneItemtype($ma, $item, $ids);
   }
   
   /**
    * Obter configurações de pesquisa
    */
   function rawSearchOptions() {
      $tab = [];
      
      $tab[] = [
         'id'                 => 'common',
         'name'               => self::getTypeName(2)
      ];
      
      $tab[] = [
         'id'                 => '1',
         'table'              => $this->getTable(),
         'field'              => 'id',
         'name'               => __('ID'),
         'massiveaction'      => false,
         'datatype'           => 'number'
      ];
      
      $tab[] = [
         'id'                 => '2',
         'table'              => $this->getTable(),
         'field'              => 'data',
         'name'               => __('Data', 'changelog'),
         'datatype'           => 'datetime',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '3',
         'table'              => $this->getTable(),
         'field'              => 'resumo',
         'name'               => __('Resumo', 'changelog'),
         'datatype'           => 'text',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '4',
         'table'              => $this->getTable(),
         'field'              => 'tipo',
         'name'               => __('Tipo', 'changelog'),
         'datatype'           => 'specific',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '5',
         'table'              => $this->getTable(),
         'field'              => 'local_alvo',
         'name'               => __('Local Alvo', 'changelog'),
         'datatype'           => 'string',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '6',
         'table'              => $this->getTable(),
         'field'              => 'local_instalacao',
         'name'               => __('Local Instalação', 'changelog'),
         'datatype'           => 'string',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '7',
         'table'              => $this->getTable(),
         'field'              => 'link_gmud',
         'name'               => __('Link GMUD', 'changelog'),
         'datatype'           => 'string',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '8',
         'table'              => $this->getTable(),
         'field'              => 'estado',
         'name'               => __('Estado', 'changelog'),
         'datatype'           => 'specific',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '9',
         'table'              => $this->getTable(),
         'field'              => 'versao',
         'name'               => __('Versão', 'changelog'),
         'datatype'           => 'string',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '10',
         'table'              => $this->getTable(),
         'field'              => 'date_creation',
         'name'               => __('Data de criação'),
         'datatype'           => 'datetime',
         'massiveaction'      => false
      ];
      
      $tab[] = [
         'id'                 => '11',
         'table'              => $this->getTable(),
         'field'              => 'date_mod',
         'name'               => __('Data de modificação'),
         'datatype'           => 'datetime',
         'massiveaction'      => false
      ];
      
      $tab[] = [
         'id'                 => '12',
         'table'              => 'glpi_users',
         'field'              => 'name',
         'name'               => __('Criador'),
         'linkfield'          => 'users_id_creator',
         'datatype'           => 'dropdown',
         'massiveaction'      => false
      ];
      
      $tab[] = [
         'id'                 => '13',
         'table'              => 'glpi_users',
         'field'              => 'name',
         'name'               => __('Último atualizador'),
         'linkfield'          => 'users_id_lastupdater',
         'datatype'           => 'dropdown',
         'massiveaction'      => false
      ];
      
      $tab[] = [
         'id'                 => '14',
         'table'              => $this->getTable(),
         'field'              => 'titulo',
         'name'               => __('Título', 'changelog'),
         'datatype'           => 'string',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '15',
         'table'              => $this->getTable(),
         'field'              => 'passo_a_passo',
         'name'               => __('Passo a Passo', 'changelog'),
         'datatype'           => 'text',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '16',
         'table'              => $this->getTable(),
         'field'              => 'correlacao_id',
         'name'               => __('Correlação', 'changelog'),
         'datatype'           => 'specific',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '17',
         'table'              => $this->getTable(),
         'field'              => 'tipo_mudanca',
         'name'               => __('Tipo de Mudança', 'changelog'),
         'datatype'           => 'specific',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '18',
         'table'              => $this->getTable(),
         'field'              => 'tipo_origem',
         'name'               => __('Tipo de Origem', 'changelog'),
         'datatype'           => 'specific',
         'massiveaction'      => true
      ];
      
      $tab[] = [
         'id'                 => '19',
         'table'              => $this->getTable(),
         'field'              => 'arquivo_zip',
         'name'               => __('Arquivo ZIP', 'changelog'),
         'datatype'           => 'string',
         'massiveaction'      => false
      ];
      
      return $tab;
   }
   
   /**
    * Obter valores específicos para exibição do estado
    */
   static function getSpecificValueToDisplay($field, $values, array $options = []) {
      if (!is_array($values)) {
         $values = [$field => $values];
      }
      
      switch ($field) {
         case 'tipo':
            $types = self::getTypes();
            return $types[$values[$field]] ?? $values[$field];
            
         case 'estado':
            $states = self::getStates();
            return $states[$values[$field]] ?? $values[$field];
            
         case 'correlacao_id':
            if (empty($values[$field]) || $values[$field] == 0) {
               return __('Nenhum', 'changelog');
            }
            
            $changelog = new self();
            if ($changelog->getFromDB($values[$field])) {
               return $changelog->fields['titulo'] . ' (' . Html::convDateTime($changelog->fields['data']) . ')';
            }
            return $values[$field];
            
         case 'tipo_mudanca':
            $tipos_mudanca = self::getTiposMudanca();
            return $tipos_mudanca[$values[$field]] ?? $values[$field];
            
         case 'tipo_origem':
            $tipos_origem = self::getTiposOrigem();
            return $tipos_origem[$values[$field]] ?? $values[$field];
      }
      
      return parent::getSpecificValueToDisplay($field, $values, $options);
   }
   
   /**
    * Obter valores específicos para edição do estado
    */
   static function getSpecificValueToSelect($field, $name = '', $values = '', array $options = []) {
      if (!is_array($values)) {
         $values = [$field => $values];
      }
      
      switch ($field) {
         case 'tipo':
            $options['display'] = false;
            return Dropdown::showFromArray($name, self::getTypes(), [
               'value' => $values[$field],
               'display' => false
            ]);
            
         case 'estado':
            $options['display'] = false;
            return Dropdown::showFromArray($name, self::getStates(), [
               'value' => $values[$field],
               'display' => false
            ]);
            
         case 'correlacao_id':
            $options['display'] = false;
            return Dropdown::showFromArray($name, self::getCorrelacaoItems(), [
               'value' => $values[$field],
               'display' => false
            ]);
            
         case 'tipo_mudanca':
            $options['display'] = false;
            return Dropdown::showFromArray($name, self::getTiposMudanca(), [
               'value' => $values[$field],
               'display' => false
            ]);
            
         case 'tipo_origem':
            $options['display'] = false;
            return Dropdown::showFromArray($name, self::getTiposOrigem(), [
               'value' => $values[$field],
               'display' => false
            ]);
            }
      
      return parent::getSpecificValueToSelect($field, $name, $values, $options);
   }
   
   /**
    * Hook executada após a purga do item
    */
   function post_purgeItem() {
      // Remover arquivo ZIP, se existir
      if (!empty($this->fields['arquivo_zip'])) {
         $zip_path = GLPI_UPLOAD_DIR . '/changelogs/' . $this->fields['id'] . '_' . $this->fields['arquivo_zip'];
         if (file_exists($zip_path)) {
            unlink($zip_path);
         }
      }
      
      return true;
   }
}
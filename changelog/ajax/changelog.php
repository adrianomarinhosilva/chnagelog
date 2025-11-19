<?php
/**
 * AJAX para gerenciamento de Changelog
 */

include ("../../../inc/includes.php");

// Verificar token CSRF para segurança
Session::checkLoginUser();
Html::header_nocache();

// Definir resposta como JSON
header("Content-Type: application/json; charset=UTF-8");

$changelog = new PluginChangelogChangelog();

// Processar ações AJAX
if (isset($_REQUEST['action'])) {
   switch ($_REQUEST['action']) {
      
      case 'get_items':
         // Nova ação para obter itens com filtragem e ordenação em tempo real
         $search = isset($_REQUEST['search']) ? $_REQUEST['search'] : '';
         $sort = isset($_REQUEST['sort']) ? $_REQUEST['sort'] : 'data';
         $order = isset($_REQUEST['order']) ? $_REQUEST['order'] : 'DESC';
         $limit = isset($_REQUEST['limit']) ? intval($_REQUEST['limit']) : 15;
         $offset = isset($_REQUEST['offset']) ? intval($_REQUEST['offset']) : 0;
         
         $result = PluginChangelogChangelog::getItemsForAjax($search, $sort, $order, $limit, $offset);
         
         echo json_encode([
            'success' => true,
            'data' => $result['items'],
            'total' => $result['total'],
            'limit' => $limit,
            'offset' => $offset
         ]);
         break;
      
      case 'get_item':
         // Obter um registro pelo ID
         $id = intval($_REQUEST['id']);
         if ($changelog->getFromDB($id)) {
            // Formatar dados para exibição
            $data = $changelog->fields;
            
            // Formatar datas
            if (isset($data['data']) && !empty($data['data'])) {
               $data['data'] = Html::convDateTime($data['data']);
            }
            
            if (isset($data['date_creation']) && !empty($data['date_creation'])) {
               $data['date_creation'] = Html::convDateTime($data['date_creation']);
            }
            
            if (isset($data['date_mod']) && !empty($data['date_mod'])) {
               $data['date_mod'] = Html::convDateTime($data['date_mod']);
            }
            
            // Formatar estado
            $states = [
               'planejado'    => 'Planejado',
               'em_andamento' => 'Em andamento',
               'concluido'    => 'Concluído',
               'cancelado'    => 'Cancelado'
            ];
            
            if (isset($data['estado']) && isset($states[$data['estado']])) {
               $data['estado_texto'] = $states[$data['estado']];
            }
            
            // Formatar tipo
            $types = [
               'correcao'      => 'Correção',
               'melhoria'      => 'Melhoria',
               'implementacao' => 'Implementação',
               'atualizacao'   => 'Atualização'
            ];
            
            if (isset($data['tipo']) && isset($types[$data['tipo']])) {
               $data['tipo_texto'] = $types[$data['tipo']];
            }
            
            // Formatar tipo de mudança
            $tipos_mudanca = [
               'fixa'         => 'Fixa',
               'temporaria'   => 'Temporária'
            ];
            
            if (isset($data['tipo_mudanca']) && isset($tipos_mudanca[$data['tipo_mudanca']])) {
               $data['tipo_mudanca_texto'] = $tipos_mudanca[$data['tipo_mudanca']];
            }
            
            // Formatar tipo de origem (atualizado com novos tipos)
            $tipos_origem = [
               'plugin_criado'       => 'Via Plugin Criado',
               'plugin_marketplace'  => 'Via Plugin Marketplace',
               'arquivo_core'        => 'Via Arquivo Core',
               'servidor'            => 'Via Servidor',
               'plugin'              => 'Via Plugin Criado' // Para compatibilidade
            ];

            // Verificar se link_gmud é uma URL válida
            if (isset($data['link_gmud']) && !empty($data['link_gmud'])) {
               $data['link_gmud_is_url'] = filter_var($data['link_gmud'], FILTER_VALIDATE_URL) !== false;
            } else {
               $data['link_gmud_is_url'] = false;
            }
            
            if (isset($data['tipo_origem'])) {
               if (isset($tipos_origem[$data['tipo_origem']])) {
                  $data['tipo_origem_texto'] = $tipos_origem[$data['tipo_origem']];
               } else {
                  $data['tipo_origem_texto'] = $data['tipo_origem'];
               }
            }
            
            // Obter informações de correlação
            if (isset($data['correlacao_id']) && $data['correlacao_id'] > 0) {
               $correlacao = new PluginChangelogChangelog();
               if ($correlacao->getFromDB($data['correlacao_id'])) {
                  $data['correlacao_texto'] = $correlacao->fields['titulo'] . ' (ID: ' . $correlacao->fields['id'] . ')';
               } else {
                  $data['correlacao_texto'] = 'ID: ' . $data['correlacao_id'];
               }
            } else {
               $data['correlacao_texto'] = 'Nenhuma';
            }
            
            // Obter informações do criador
            if (isset($data['users_id_creator']) && $data['users_id_creator'] > 0) {
               $user = new User();
               if ($user->getFromDB($data['users_id_creator'])) {
                  $data['criador_nome'] = $user->fields['realname'] . ' ' . $user->fields['firstname'];
               }
            }
            
            // Obter informações do último atualizador
            if (isset($data['users_id_lastupdater']) && $data['users_id_lastupdater'] > 0) {
               $user = new User();
               if ($user->getFromDB($data['users_id_lastupdater'])) {
                  $data['atualizador_nome'] = $user->fields['realname'] . ' ' . $user->fields['firstname'];
               }
            }
            
            // Verificar arquivo ZIP
if (isset($data['arquivo_zip']) && !empty($data['arquivo_zip'])) {
   $zip_path = GLPI_UPLOAD_DIR . '/changelog_files/' . $id . '_' . $data['arquivo_zip'];
   if (file_exists($zip_path)) {
      $data['arquivo_zip_existe'] = true;
      $data['arquivo_zip_url'] = $CFG_GLPI['root_doc'] . "/front/document.send.php?file=_uploads/changelog_files/" . $id . '_' . $data['arquivo_zip'];
   } else {
      $data['arquivo_zip_existe'] = false;
   }
} else {
   $data['arquivo_zip_existe'] = false;
}
            
            // Obter documentos anexados
            $doc_item = new Document_Item();
            $docs = $doc_item->find([
               'itemtype' => 'PluginChangelogChangelog',
               'items_id' => $id
            ]);
            
            $documents = [];
            if (count($docs) > 0) {
               foreach ($docs as $doc_link) {
                  $doc = new Document();
                  if ($doc->getFromDB($doc_link['documents_id'])) {
                     $documents[] = [
                        'id' => $doc->fields['id'],
                        'name' => $doc->fields['name'],
                        'filename' => $doc->fields['filename'],
                        'mime' => $doc->fields['mime'],
                        'download_url' => $doc->getDownloadLink(),
                        'doc_item_id' => $doc_link['id']
                     ];
                  }
               }
            }
            
            $data['documents'] = $documents;
            
            echo json_encode([
               'success' => true,
               'data' => $data
            ]);
         } else {
            echo json_encode([
               'success' => false,
               'message' => 'Registro não encontrado'
            ]);
         }
         break;
      
      case 'search':
         // Pesquisar registros
         $term = $_REQUEST['term'] ?? '';
         $limit = intval($_REQUEST['limit'] ?? 20);
         $start = intval($_REQUEST['start'] ?? 0);
         
         $criteria = [
            'SELECT' => '*',
            'FROM'   => PluginChangelogChangelog::getTable(),
            'WHERE'  => [],
            'START'  => $start,
            'LIMIT'  => $limit,
            'ORDER'  => 'data DESC'
         ];
         
         if (!empty($term)) {
            // Separar termos de busca
            $searchTerms = explode(' ', $term);
            $whereOr = [];
            
            foreach ($searchTerms as $searchTerm) {
               if (!empty(trim($searchTerm))) {
                  $singleTerm = trim($searchTerm);
                  $whereOr[] = [
                     'OR' => [
                        'titulo'           => ['LIKE', "%$singleTerm%"],
                        'resumo'           => ['LIKE', "%$singleTerm%"],
                        'passo_a_passo'    => ['LIKE', "%$singleTerm%"],
                        'tipo'             => ['LIKE', "%$singleTerm%"],
                        'local_alvo'       => ['LIKE', "%$singleTerm%"],
                        'local_instalacao' => ['LIKE', "%$singleTerm%"],
                        'link_gmud'        => ['LIKE', "%$singleTerm%"],
                        'estado'           => ['LIKE', "%$singleTerm%"],
                        'versao'           => ['LIKE', "%$singleTerm%"],
                        'tipo_mudanca'     => ['LIKE', "%$singleTerm%"],
                        'tipo_origem'      => ['LIKE', "%$singleTerm%"],
                        'arquivo_zip'      => ['LIKE', "%$singleTerm%"]
                     ]
                  ];
               }
            }
            
            if (!empty($whereOr)) {
               $criteria['WHERE']['AND'] = $whereOr;
            }
         }
         
         $iterator = $DB->request($criteria);
         $results = [];
         
         foreach ($iterator as $data) {
            // Formatar datas para exibição
            if (isset($data['data']) && !empty($data['data'])) {
               $data['data_formatted'] = Html::convDateTime($data['data']);
            }
            
            if (isset($data['date_creation']) && !empty($data['date_creation'])) {
               $data['date_creation_formatted'] = Html::convDateTime($data['date_creation']);
            }
            
            if (isset($data['date_mod']) && !empty($data['date_mod'])) {
               $data['date_mod_formatted'] = Html::convDateTime($data['date_mod']);
            }
            
            // Formatar valores específicos
            if (isset($data['tipo'])) {
               $types = [
                  'correcao'      => 'Correção',
                  'melhoria'      => 'Melhoria',
                  'implementacao' => 'Implementação',
                  'atualizacao'   => 'Atualização'
               ];
               $data['tipo_formatted'] = $types[$data['tipo']] ?? $data['tipo'];
            }
            
            if (isset($data['estado'])) {
               $states = [
                  'planejado'    => 'Planejado',
                  'em_andamento' => 'Em andamento',
                  'concluido'    => 'Concluído',
                  'cancelado'    => 'Cancelado'
               ];
               $data['estado_formatted'] = $states[$data['estado']] ?? $data['estado'];
            }
            
            if (isset($data['tipo_mudanca'])) {
               $tipos_mudanca = [
                  'fixa'         => 'Fixa',
                  'temporaria'   => 'Temporária'
               ];
               $data['tipo_mudanca_formatted'] = $tipos_mudanca[$data['tipo_mudanca']] ?? $data['tipo_mudanca'];
            }
            
            if (isset($data['tipo_origem'])) {
               $tipos_origem = [
                  'plugin_criado'       => 'Via Plugin Criado',
                  'plugin_marketplace'  => 'Via Plugin Marketplace',
                  'arquivo_core'        => 'Via Arquivo Core',
                  'servidor'            => 'Via Servidor',
                  'plugin'              => 'Via Plugin Criado' // Para compatibilidade
               ];
               $data['tipo_origem_formatted'] = $tipos_origem[$data['tipo_origem']] ?? $data['tipo_origem'];
            }
            
            // Obter informações de correlação
            if (isset($data['correlacao_id']) && $data['correlacao_id'] > 0) {
               $correlacao = new PluginChangelogChangelog();
               if ($correlacao->getFromDB($data['correlacao_id'])) {
                  $data['correlacao_formatted'] = $correlacao->fields['titulo'] . ' (ID: ' . $correlacao->fields['id'] . ')';
               } else {
                  $data['correlacao_formatted'] = 'ID: ' . $data['correlacao_id'];
               }
            } else {
               $data['correlacao_formatted'] = 'Nenhuma';
            }
            
            $results[] = $data;
         }
         
         // Contar total de registros
         $count_criteria = $criteria;
         unset($count_criteria['START']);
         unset($count_criteria['LIMIT']);
         unset($count_criteria['ORDER']);
         $count_criteria['COUNT'] = 'total';
         
         $count_result = $DB->request($count_criteria)->current();
         $total = $count_result['total'] ?? 0;
         
         echo json_encode([
            'success' => true,
            'total' => $total,
            'data' => $results
         ]);
         break;
      
      case 'bulk_action':
         // Ações em lote
         $ids = $_REQUEST['ids'] ?? [];
         $action = $_REQUEST['bulk_action'] ?? '';
         
         if (empty($ids) || empty($action)) {
            echo json_encode([
               'success' => false,
               'message' => 'Parâmetros inválidos'
            ]);
            break;
         }
         
         $success = false;
         $message = '';
         
         switch ($action) {
            case 'delete':
               // Excluir vários registros
               $success = true;
               foreach ($ids as $id) {
                  if ($changelog->getFromDB($id)) {
                     // Armazenar informações do arquivo ZIP, se existir
                     $arquivo_zip = $changelog->fields['arquivo_zip'] ?? '';
                     
                     if (!$changelog->delete(['id' => $id])) {
                        $success = false;
                        $message = 'Erro ao excluir alguns registros';
                     } else {
                        // Excluir arquivo ZIP, se existir
                        if (!empty($arquivo_zip)) {
                           $zip_path = GLPI_UPLOAD_DIR . '/changelogs/' . $id . '_' . $arquivo_zip;
                           if (file_exists($zip_path)) {
                              unlink($zip_path);
                           }
                        }
                        
                        // Excluir documentos associados
                        $doc_item = new Document_Item();
                        $docs = $doc_item->find([
                           'itemtype' => 'PluginChangelogChangelog',
                           'items_id' => $id
                        ]);
                        
                        foreach ($docs as $doc_link) {
                           $doc_item->delete(['id' => $doc_link['id']]);
                        }
                     }
                  }
               }
               
               if ($success) {
                  $message = 'Registros excluídos com sucesso';
               }
               break;
               
            case 'update_estado':
               // Atualizar estado de vários registros
               $estado = $_REQUEST['estado'] ?? '';
               
               if (!empty($estado)) {
                  $states = [
                     'planejado'    => 'Planejado',
                     'em_andamento' => 'Em andamento',
                     'concluido'    => 'Concluído',
                     'cancelado'    => 'Cancelado'
                  ];
                  
                  if (array_key_exists($estado, $states)) {
                     $success = true;
                     foreach ($ids as $id) {
                        if (!$changelog->update([
                           'id' => $id,
                           'estado' => $estado,
                           'date_mod' => date('Y-m-d H:i:s'),
                           'users_id_lastupdater' => Session::getLoginUserID()
                        ])) {
                           $success = false;
                           $message = 'Erro ao atualizar alguns registros';
                        }
                     }
                     
                     if ($success) {
                        $message = 'Registros atualizados com sucesso';
                     }
                  } else {
                     $message = 'Estado inválido';
                  }
               } else {
                  $message = 'Estado não especificado';
               }
               break;
               
            case 'update_tipo_mudanca':
               // Atualizar tipo de mudança de vários registros
               $tipo_mudanca = $_REQUEST['tipo_mudanca'] ?? '';
               
               if (!empty($tipo_mudanca)) {
                  $tipos_mudanca = [
                     'fixa'        => 'Fixa',
                     'temporaria'  => 'Temporária'
                  ];
                  
                  if (array_key_exists($tipo_mudanca, $tipos_mudanca)) {
                     $success = true;
                     foreach ($ids as $id) {
                        if (!$changelog->update([
                           'id' => $id,
                           'tipo_mudanca' => $tipo_mudanca,
                           'date_mod' => date('Y-m-d H:i:s'),
                           'users_id_lastupdater' => Session::getLoginUserID()
                        ])) {
                           $success = false;
                           $message = 'Erro ao atualizar alguns registros';
                        }
                     }
                     
                     if ($success) {
                        $message = 'Registros atualizados com sucesso';
                     }
                  } else {
                     $message = 'Tipo de mudança inválido';
                  }
               } else {
                  $message = 'Tipo de mudança não especificado';
               }
               break;
               
            case 'update_tipo_origem':
               // Atualizar tipo de origem de vários registros
               $tipo_origem = $_REQUEST['tipo_origem'] ?? '';
               
               if (!empty($tipo_origem)) {
                  $tipos_origem = [
                     'plugin_criado'       => 'Via Plugin Criado',
                     'plugin_marketplace'  => 'Via Plugin Marketplace',
                     'arquivo_core'        => 'Via Arquivo Core',
                     'servidor'            => 'Via Servidor'
                  ];
                  
                  if (array_key_exists($tipo_origem, $tipos_origem)) {
                     $success = true;
                     foreach ($ids as $id) {
                        if (!$changelog->update([
                           'id' => $id,
                           'tipo_origem' => $tipo_origem,
                           'date_mod' => date('Y-m-d H:i:s'),
                           'users_id_lastupdater' => Session::getLoginUserID()
                        ])) {
                           $success = false;
                           $message = 'Erro ao atualizar alguns registros';
                        }
                     }
                     
                     if ($success) {
                        $message = 'Registros atualizados com sucesso';
                     }
                  } else {
                     $message = 'Tipo de origem inválido';
                  }
               } else {
                  $message = 'Tipo de origem não especificado';
               }
               break;
               
            default:
               $message = 'Ação não reconhecida';
               break;
         }
         
         echo json_encode([
            'success' => $success,
            'message' => $message
         ]);
         break;
      
      case 'inline_update':
         // Atualização em linha
         $id = intval($_REQUEST['id'] ?? 0);
         $field = $_REQUEST['field'] ?? '';
         $value = $_REQUEST['value'] ?? '';
         
         if (empty($id) || empty($field)) {
            echo json_encode([
               'success' => false,
               'message' => 'Parâmetros inválidos'
            ]);
            break;
         }
         
         // Campos permitidos para edição em linha
         $allowed_fields = [
            'titulo', 'data', 'resumo', 'passo_a_passo', 'tipo', 'local_alvo', 
            'local_instalacao', 'link_gmud', 'estado', 'versao',
            'correlacao_id', 'tipo_mudanca', 'tipo_origem'
         ];
         
         if (!in_array($field, $allowed_fields)) {
            echo json_encode([
               'success' => false,
               'message' => 'Campo não permitido para edição em linha'
            ]);
            break;
         }
         
         if ($changelog->getFromDB($id)) {
            // Preparar dados para atualização
            $update_data = [
               'id' => $id,
               $field => $value,
               'date_mod' => date('Y-m-d H:i:s'),
               'users_id_lastupdater' => Session::getLoginUserID()
            ];
            
            if ($changelog->update($update_data)) {
               // Obter valores formatados para retorno
               $formatted_value = $value;
               
               if ($field === 'data') {
                  $formatted_value = Html::convDateTime($value);
               } 
               else if ($field === 'estado') {
                  $states = [
                     'planejado'    => 'Planejado',
                     'em_andamento' => 'Em andamento',
                     'concluido'    => 'Concluído',
                     'cancelado'    => 'Cancelado'
                  ];
                  $formatted_value = $states[$value] ?? $value;
               } 
               else if ($field === 'tipo') {
                  $types = [
                     'correcao'      => 'Correção',
                     'melhoria'      => 'Melhoria',
                     'implementacao' => 'Implementação',
                     'atualizacao'   => 'Atualização'
                  ];
                  $formatted_value = $types[$value] ?? $value;
               }
               else if ($field === 'tipo_mudanca') {
                  $tipos_mudanca = [
                     'fixa'        => 'Fixa',
                     'temporaria'  => 'Temporária'
                  ];
                  $formatted_value = $tipos_mudanca[$value] ?? $value;
               }
               else if ($field === 'tipo_origem') {
                  $tipos_origem = [
                     'plugin_criado'       => 'Via Plugin Criado',
                     'plugin_marketplace'  => 'Via Plugin Marketplace',
                     'arquivo_core'        => 'Via Arquivo Core',
                     'servidor'            => 'Via Servidor'
                  ];
                  $formatted_value = $tipos_origem[$value] ?? $value;
               }
               else if ($field === 'correlacao_id') {
                  if ($value > 0) {
                     $correlacao = new PluginChangelogChangelog();
                     if ($correlacao->getFromDB($value)) {
                        $formatted_value = $correlacao->fields['titulo'] . ' (ID: ' . $value . ')';
                     } else {
                        $formatted_value = 'ID: ' . $value;
                     }
                  } else {
                     $formatted_value = 'Nenhuma';
                  }
               }
               
               echo json_encode([
                  'success' => true,
                  'message' => 'Atualizado com sucesso',
                  'formatted_value' => $formatted_value
               ]);
            } else {
               echo json_encode([
                  'success' => false,
                  'message' => 'Erro ao atualizar o registro'
               ]);
            }
         } else {
            echo json_encode([
               'success' => false,
               'message' => 'Registro não encontrado'
            ]);
         }
         break;
         
      case 'delete_document':
         // Remover documento anexado
         $doc_item_id = intval($_REQUEST['doc_item_id'] ?? 0);
         
         if (empty($doc_item_id)) {
            echo json_encode([
               'success' => false,
               'message' => 'ID do documento não especificado'
            ]);
            break;
         }
         
         $doc_item = new Document_Item();
         if ($doc_item->getFromDB($doc_item_id)) {
            // Verificar se o documento está vinculado a um changelog
            if ($doc_item->fields['itemtype'] === 'PluginChangelogChangelog') {
               // Obter informações do documento para potencialmente excluir o arquivo
               $document = new Document();
               $document_id = $doc_item->fields['documents_id'];
               
               if ($document->getFromDB($document_id)) {
                  // Excluir o link do documento com o changelog
                  if ($doc_item->delete(['id' => $doc_item_id])) {
                     echo json_encode([
                        'success' => true,
                        'message' => 'Documento removido com sucesso'
                     ]);
                  } else {
                     echo json_encode([
                        'success' => false,
                        'message' => 'Erro ao remover o documento'
                     ]);
                  }
               } else {
                  echo json_encode([
                     'success' => false,
                     'message' => 'Documento não encontrado'
                  ]);
               }
            } else {
               echo json_encode([
                  'success' => false,
                  'message' => 'Documento não pertence a um registro de changelog'
               ]);
            }
         } else {
            echo json_encode([
               'success' => false,
               'message' => 'Vínculo de documento não encontrado'
            ]);
         }
         break;
         
      case 'get_documents':
         // Obter documentos de um changelog
         $id = intval($_REQUEST['id'] ?? 0);
         
         if (empty($id)) {
            echo json_encode([
               'success' => false,
               'message' => 'ID não especificado'
            ]);
            break;
         }
         
         $doc_item = new Document_Item();
         $docs = $doc_item->find([
            'itemtype' => 'PluginChangelogChangelog',
            'items_id' => $id
         ]);
         
         $documents = [];
         foreach ($docs as $doc_link) {
            $doc = new Document();
            if ($doc->getFromDB($doc_link['documents_id'])) {
               $documents[] = [
                  'id' => $doc->fields['id'],
                  'doc_item_id' => $doc_link['id'],
                  'name' => $doc->fields['name'],
                  'filename' => $doc->fields['filename'],
                  'mime' => $doc->fields['mime'],
                  'download_url' => $doc->getDownloadLink()
               ];
            }
         }
         
         echo json_encode([
            'success' => true,
            'data' => $documents
         ]);
         break;
         
      case 'get_types':
         // Obter lista de tipos
         $types = [
            'correcao'      => 'Correção',
            'melhoria'      => 'Melhoria',
            'implementacao' => 'Implementação',
            'atualizacao'   => 'Atualização'
         ];
         
         echo json_encode([
            'success' => true,
            'data' => $types
         ]);
         break;
         
      case 'get_states':
         // Obter lista de estados
         $states = [
            'planejado'    => 'Planejado',
            'em_andamento' => 'Em andamento',
            'concluido'    => 'Concluído',
            'cancelado'    => 'Cancelado'
         ];
         
         echo json_encode([
            'success' => true,
            'data' => $states
         ]);
         break;
         
      case 'get_tipos_mudanca':
         // Obter lista de tipos de mudança
         $tipos_mudanca = [
            'fixa'        => 'Fixa',
            'temporaria'  => 'Temporária'
         ];
         
         echo json_encode([
            'success' => true,
            'data' => $tipos_mudanca
         ]);
         break;
         
      case 'get_tipos_origem':
         // Obter lista de tipos de origem (atualizada)
         $tipos_origem = [
            'plugin_criado'       => 'Via Plugin Criado',
            'plugin_marketplace'  => 'Via Plugin Marketplace',
            'arquivo_core'        => 'Via Arquivo Core',
            'servidor'            => 'Via Servidor'
         ];
         
         echo json_encode([
            'success' => true,
            'data' => $tipos_origem
         ]);
         break;
         
      case 'get_correlacao_items':
         // Obter lista de itens para correlação
         $items = [];
         $items[0] = 'Nenhum';
         
         $iterator = $DB->request([
            'SELECT' => ['id', 'titulo', 'data'],
            'FROM'   => PluginChangelogChangelog::getTable(),
            'ORDER'  => 'data DESC',
            'LIMIT'  => 100 // Limitar para evitar problemas de desempenho
         ]);
         
         foreach ($iterator as $data) {
            $items[$data['id']] = $data['titulo'] . ' (' . Html::convDateTime($data['data']) . ')';
         }
         
         echo json_encode([
            'success' => true,
            'data' => $items
         ]);
         break;
         
      default:
         echo json_encode([
            'success' => false,
            'message' => 'Ação desconhecida'
         ]);
         break;
   }
} else {
   echo json_encode([
      'success' => false,
      'message' => 'Parâmetro action não especificado'
   ]);
}
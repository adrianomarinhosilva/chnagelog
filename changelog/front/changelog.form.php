<?php
/**
 * Formulário para gerenciar registros de Changelog
 */

include ("../../../inc/includes.php");

$changelog = new PluginChangelogChangelog();

// Processar ações de formulário
if (isset($_POST["add"])) {
   // Adicionar novo registro
   $newID = $changelog->add($_POST);
   
   if ($newID) {
      // Processar upload de arquivo ZIP
      if (isset($_FILES['arquivo_zip']) && $_FILES['arquivo_zip']['size'] > 0) {
         // Verificar o tamanho do arquivo (limite de 100MB = 104857600 bytes)
         if ($_FILES['arquivo_zip']['size'] <= 104857600) {
            $upload_dir = GLPI_UPLOAD_DIR . '/changelog_files';
            
            if (!is_dir($upload_dir)) {
               mkdir($upload_dir, 0777, true);
            }
            
            $filename = basename($_FILES['arquivo_zip']['name']);
            $target_path = $upload_dir . '/' . $newID . '_' . $filename;
            
            $file_info = pathinfo($filename);
            if (strtolower($file_info['extension']) === 'zip') {
               if (move_uploaded_file($_FILES['arquivo_zip']['tmp_name'], $target_path)) {
                  $changelog->update([
                     'id' => $newID,
                     'arquivo_zip' => $filename
                  ]);
               } else {
                  Session::addMessageAfterRedirect(__('Erro ao fazer upload do arquivo ZIP', 'changelog'), false, ERROR);
               }
            } else {
               Session::addMessageAfterRedirect(__('Apenas arquivos ZIP são permitidos', 'changelog'), false, ERROR);
            }
         } else {
            Session::addMessageAfterRedirect(__('O arquivo excede o limite de 100MB', 'changelog'), false, ERROR);
         }
      }
      
      Session::addMessageAfterRedirect(__('Registro adicionado com sucesso', 'changelog'), true, INFO);
      Html::redirect("changelog.php");
   }
} else if (isset($_POST["update"])) {
   // Atualizar registro existente
   $changelog->update($_POST);
   
   // Processar upload de arquivo ZIP
   if (isset($_FILES['arquivo_zip']) && $_FILES['arquivo_zip']['size'] > 0) {
      // Verificar o tamanho do arquivo (limite de 100MB = 104857600 bytes)
      if ($_FILES['arquivo_zip']['size'] <= 104857600) {
         $upload_dir = GLPI_UPLOAD_DIR . '/changelog_files';
         
         if (!is_dir($upload_dir)) {
            mkdir($upload_dir, 0777, true);
         }
         
         $filename = basename($_FILES['arquivo_zip']['name']);
         $target_path = $upload_dir . '/' . $_POST['id'] . '_' . $filename;
         
         $file_info = pathinfo($filename);
         if (strtolower($file_info['extension']) === 'zip') {
            // Excluir zip anterior
            if (!empty($changelog->fields['arquivo_zip'])) {
               $old_file = $upload_dir . '/' . $_POST['id'] . '_' . $changelog->fields['arquivo_zip'];
               if (file_exists($old_file)) {
                  unlink($old_file);
               }
            }
            
            if (move_uploaded_file($_FILES['arquivo_zip']['tmp_name'], $target_path)) {
               $changelog->update([
                  'id' => $_POST['id'],
                  'arquivo_zip' => $filename
               ]);
            } else {
               Session::addMessageAfterRedirect(__('Erro ao fazer upload do arquivo ZIP', 'changelog'), false, ERROR);
            }
         } else {
            Session::addMessageAfterRedirect(__('Apenas arquivos ZIP são permitidos', 'changelog'), false, ERROR);
         }
      } else {
         Session::addMessageAfterRedirect(__('O arquivo excede o limite de 100MB', 'changelog'), false, ERROR);
      }
   }
   
   // Verificar se deve excluir arquivo ZIP
   if (isset($_POST['delete_zip'])) {
      if (!empty($changelog->fields['arquivo_zip'])) {
         $zip_path = GLPI_UPLOAD_DIR . '/changelog_files/' . $_POST['id'] . '_' . $changelog->fields['arquivo_zip'];
         if (file_exists($zip_path)) {
            unlink($zip_path);
         }
         
         $changelog->update([
            'id' => $_POST['id'],
            'arquivo_zip' => ''
         ]);
      }
   }
   
   Session::addMessageAfterRedirect(__('Registro atualizado com sucesso', 'changelog'), true, INFO);
   Html::redirect("changelog.php");
} else if (isset($_POST["delete"])) {
   // Excluir registro
   $changelog->delete($_POST);
   
   // Excluir arquivo ZIP
   if (!empty($changelog->fields['arquivo_zip'])) {
      $zip_path = GLPI_UPLOAD_DIR . '/changelog_files/' . $_POST['id'] . '_' . $changelog->fields['arquivo_zip'];
      if (file_exists($zip_path)) {
         unlink($zip_path);
      }
   }
   
   Session::addMessageAfterRedirect(__('Registro excluído com sucesso', 'changelog'), true, INFO);
   Html::redirect("changelog.php");
} else if (isset($_POST["duplicate"])) {
   // Duplicar registro
   if ($changelog->getFromDB($_POST['id'])) {
      $fields = $changelog->fields;
      unset($fields['id']);
      unset($fields['date_creation']);
      unset($fields['date_mod']);
      $fields['data'] = date('Y-m-d H:i:s');
      $fields['titulo'] = isset($fields['titulo']) ? $fields['titulo'] . ' (Cópia)' : 'Cópia de registro';
      $newID = $changelog->add($fields);
      
      if ($newID) {
         // Duplicar arquivo ZIP
         if (!empty($changelog->fields['arquivo_zip'])) {
            $upload_dir = GLPI_UPLOAD_DIR . '/changelog_files';
            $source_path = $upload_dir . '/' . $_POST['id'] . '_' . $changelog->fields['arquivo_zip'];
            $dest_path = $upload_dir . '/' . $newID . '_' . $changelog->fields['arquivo_zip'];
            
            if (file_exists($source_path)) {
               copy($source_path, $dest_path);
            }
         }
         
         Session::addMessageAfterRedirect(__('Registro duplicado com sucesso', 'changelog'), true, INFO);
         Html::redirect("changelog.form.php?id=" . $newID);
      }
   }
}

// Preparar cabeçalho da página
Html::header(
   __('Gerenciar Registro', 'changelog'),
   $_SERVER['PHP_SELF'],
   "tools"
);

// CSS adicional para este formulário
echo "<style>
   .main-form-container {
      max-width: 100%;
      margin: 0 auto;
   }
   .form-row {
      display: flex;
      flex-wrap: wrap;
      margin-bottom: 10px;
   }
   .form-field {
      margin-right: 10px;
      margin-bottom: 5px;
      flex: 1;
      min-width: 200px;
   }
   .form-field.full-width {
      flex-basis: 100%;
      width: 100%;
   }
   .form-field label {
      display: block;
      font-weight: bold;
      margin-bottom: 3px;
   }
   .textarea-field {
      width: 100%;
   }
   .form-actions {
      text-align: center;
      margin-top: 15px;
   }
   .form-actions .btn {
      margin: 0 5px;
   }
   .file-block {
      display: flex;
      align-items: center;
      justify-content: space-between;
      background: #f9f9f9;
      padding: 5px 10px;
      border-radius: 3px;
      margin-top: 5px;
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
   .section-title {
      border-bottom: 1px solid #ddd;
      padding-bottom: 5px;
      margin-bottom: 10px;
      font-weight: bold;
   }
   .file-info {
      font-size: 0.9em;
      color: #666;
      margin-top: 5px;
   }
</style>";

// Título e botão voltar
echo "<div class='main-form-container'>";
echo "<div class='title-row'>";
echo "<h3>" . (isset($_GET['id']) ? __('Editar Registro', 'changelog') : __('Adicionar Registro', 'changelog')) . "</h3>";
echo "<a href='changelog.php' class='btn btn-primary'>";
echo "<i class='fas fa-arrow-left'>&nbsp</i> " . __('Voltar para a lista', 'changelog');
echo "</a>";
echo "</div>";

// Início do formulário
echo "<form name='form' method='post' action='changelog.form.php' enctype='multipart/form-data'>";
echo "<input type='hidden' name='_glpi_csrf_token' value='" . Session::getNewCSRFToken() . "'>";

// Se estiver editando, adicionar campo ID oculto
if (isset($_GET['id'])) {
   $changelog->getFromDB($_GET['id']);
   echo "<input type='hidden' name='id' value='" . $_GET['id'] . "'>";
}

// Linha 1: Título e Data
echo "<div class='form-row'>";
echo "<div class='form-field' style='flex: 3;'>";
echo "<label for='titulo'>" . __('Título', 'changelog') . "</label>";
echo "<input type='text' class='form-control' id='titulo' name='titulo' value='" . 
    (isset($changelog->fields['titulo']) ? htmlspecialchars($changelog->fields['titulo']) : '') . 
    "' required>";
echo "</div>";

echo "<div class='form-field' style='flex: 2;'>";
echo "<label for='data'>" . __('Data', 'changelog') . "</label>";
$date_value = isset($changelog->fields['data']) ? $changelog->fields['data'] : date('Y-m-d H:i:s');
Html::showDateTimeField("data", ['value' => $date_value, 'required' => true]);
echo "</div>";
echo "</div>";

// Linha 2: Estado, Tipo, Versão
echo "<div class='form-row'>";
echo "<div class='form-field'>";
echo "<label for='estado'>" . __('Estado', 'changelog') . "</label>";
$options = PluginChangelogChangelog::getStates();
$estado_value = isset($changelog->fields['estado']) ? $changelog->fields['estado'] : '';
Dropdown::showFromArray('estado', $options, ['value' => $estado_value, 'required' => true, 'display_emptychoice' => false]);
echo "</div>";

echo "<div class='form-field'>";
echo "<label for='tipo'>" . __('Tipo', 'changelog') . "</label>";
$tipos = PluginChangelogChangelog::getTypes();
$tipo_value = isset($changelog->fields['tipo']) ? $changelog->fields['tipo'] : '';
Dropdown::showFromArray('tipo', $tipos, ['value' => $tipo_value, 'required' => true, 'display_emptychoice' => false]);
echo "</div>";

echo "<div class='form-field'>";
echo "<label for='versao'>" . __('Versão', 'changelog') . "</label>";
echo "<input type='text' class='form-control' id='versao' name='versao' value='" . 
    (isset($changelog->fields['versao']) ? htmlspecialchars($changelog->fields['versao']) : '') . 
    "' required>";
echo "</div>";
echo "</div>";

// Linha 3: Correlação, Tipo de Mudança, Tipo de Origem
echo "<div class='form-row'>";
echo "<div class='form-field'>";
echo "<label for='correlacao_id'>" . __('Correlação', 'changelog') . "</label>";
$correlacao_items = PluginChangelogChangelog::getCorrelacaoItems();
$correlacao_value = isset($changelog->fields['correlacao_id']) ? $changelog->fields['correlacao_id'] : 0;
Dropdown::showFromArray('correlacao_id', $correlacao_items, ['value' => $correlacao_value, 'display_emptychoice' => false]);
echo "</div>";

echo "<div class='form-field'>";
echo "<label for='tipo_mudanca'>" . __('Tipo de Mudança', 'changelog') . "</label>";
$tipos_mudanca = PluginChangelogChangelog::getTiposMudanca();
$tipo_mudanca_value = isset($changelog->fields['tipo_mudanca']) ? $changelog->fields['tipo_mudanca'] : 'temporaria';
Dropdown::showFromArray('tipo_mudanca', $tipos_mudanca, ['value' => $tipo_mudanca_value, 'display_emptychoice' => false]);
echo "</div>";

echo "<div class='form-field'>";
echo "<label for='tipo_origem'>" . __('Tipo de Origem', 'changelog') . "</label>";
$tipos_origem = PluginChangelogChangelog::getTiposOrigem();
// Verificar compatibilidade com registros antigos
$tipo_origem_value = isset($changelog->fields['tipo_origem']) ? $changelog->fields['tipo_origem'] : 'plugin_criado';
if ($tipo_origem_value === 'plugin') {
    $tipo_origem_value = 'plugin_criado';
}
Dropdown::showFromArray('tipo_origem', $tipos_origem, ['value' => $tipo_origem_value, 'display_emptychoice' => false]);
echo "</div>";
echo "</div>";

// Linha 4: Local Alvo, Local Instalação e Link GMUD
echo "<div class='form-row'>";
echo "<div class='form-field'>";
echo "<label for='local_alvo'>" . __('Local Alvo', 'changelog') . "</label>";
echo "<input type='text' class='form-control' id='local_alvo' name='local_alvo' value='" . 
    (isset($changelog->fields['local_alvo']) ? htmlspecialchars($changelog->fields['local_alvo']) : '') . 
    "' required>";
echo "</div>";

echo "<div class='form-field'>";
echo "<label for='local_instalacao'>" . __('Local Instalação', 'changelog') . "</label>";
echo "<input type='text' class='form-control' id='local_instalacao' name='local_instalacao' value='" . 
    (isset($changelog->fields['local_instalacao']) ? htmlspecialchars($changelog->fields['local_instalacao']) : '') . 
    "' required>";
echo "</div>";

echo "<div class='form-field'>";
echo "<label for='link_gmud'>" . __('Link GMUD', 'changelog') . "</label>";
echo "<input type='text' class='form-control' id='link_gmud' name='link_gmud' value='" . 
    (isset($changelog->fields['link_gmud']) ? htmlspecialchars($changelog->fields['link_gmud']) : '') . 
    "'>";
echo "</div>";
echo "</div>";

// Linha 5: Resumo
echo "<div class='form-row'>";
echo "<div class='form-field full-width'>";
echo "<label for='resumo'>" . __('Resumo', 'changelog') . "</label>";
echo "<textarea class='form-control textarea-field' id='resumo' name='resumo' rows='3' required>" . 
    (isset($changelog->fields['resumo']) ? htmlspecialchars($changelog->fields['resumo']) : '') . 
    "</textarea>";
echo "</div>";
echo "</div>";

// Linha 6: Passo a Passo
echo "<div class='form-row'>";
echo "<div class='form-field full-width'>";
echo "<label for='passo_a_passo'>" . __('Passo a Passo', 'changelog') . "</label>";
echo "<textarea class='form-control textarea-field' id='passo_a_passo' name='passo_a_passo' rows='3'>" . 
    (isset($changelog->fields['passo_a_passo']) ? htmlspecialchars($changelog->fields['passo_a_passo']) : '') . 
    "</textarea>";
echo "</div>";
echo "</div>";

// Linha 7: Upload de Arquivo ZIP
echo "<div class='form-row'>";
echo "<div class='form-field full-width'>";
echo "<label for='arquivo_zip'>" . __('Arquivo ZIP (máx. 100MB)', 'changelog') . "</label>";

// Se já existe um arquivo ZIP, mostrar opções de download e exclusão
if (isset($_GET['id']) && !empty($changelog->fields['arquivo_zip'])) {
   $zip_path = GLPI_UPLOAD_DIR . '/changelog_files/' . $_GET['id'] . '_' . $changelog->fields['arquivo_zip'];
   $zip_url = $CFG_GLPI['root_doc'] . "/front/document.send.php?file=_uploads/changelog_files/" . $_GET['id'] . '_' . $changelog->fields['arquivo_zip'];
   
   echo "<div class='file-block'>";
   echo "<div>";
   echo "<i class='fas fa-file-archive'></i> "; 
   echo $changelog->fields['arquivo_zip'];
   echo "</div>";
   echo "<div>";
   echo "<a href='$zip_url' class='btn btn-sm btn-primary' target='_blank'>";
   echo "<i class='fas fa-download'>&nbsp</i> " . __('Download', 'changelog') . "</a> ";
   echo "<button type='submit' name='delete_zip' class='btn btn-sm btn-danger' onclick='return confirm(\"" . __('Tem certeza que deseja remover este arquivo?', 'changelog') . "\");'>";
   echo "<i class='fas fa-trash'>&nbsp</i> " . __('Excluir', 'changelog') . "</button>";
   echo "</div>";
   echo "</div>";
} else {
   echo "<input type='file' class='form-control' id='arquivo_zip' name='arquivo_zip' accept='.zip'>";
   echo "<div class='file-info'>" . __('Somente arquivos ZIP são permitidos. Tamanho máximo: 100MB.', 'changelog') . "</div>";
}
echo "</div>";
echo "</div>";

// Botões de ação
echo "<div class='form-actions'>";

if (isset($_GET['id'])) {
   // Botões para edição
   echo "<button type='submit' name='update' class='btn btn-primary'>";
   echo "<i class='fas fa-save'>&nbsp</i> " . __('Salvar', 'changelog');
   echo "</button>";
   
   echo "<button type='submit' name='delete' class='btn btn-danger' onclick='return confirm(\"" . __('Tem certeza que deseja excluir este registro?', 'changelog') . "\");'>";
   echo "<i class='fas fa-trash'>&nbsp</i> " . __('Excluir', 'changelog');
   echo "</button>";
   
   echo "<button type='submit' name='duplicate' class='btn btn-info'>";
   echo "<i class='fas fa-copy'>&nbsp</i> " . __('Duplicar', 'changelog');
   echo "</button>";
} else {
   // Botão para adição
   echo "<button type='submit' name='add' class='btn btn-success'>";
   echo "<i class='fas fa-plus'>&nbsp</i> " . __('Adicionar', 'changelog');
   echo "</button>";
}

echo "</div>";

echo "</form>";
echo "</div>"; // Fim de main-form-container

// Rodapé da página
Html::footer();
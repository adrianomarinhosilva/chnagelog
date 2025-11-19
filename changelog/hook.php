<?php
/**
 * Hook functions para o plugin Changelog
 */

// Instalação do plugin
function plugin_changelog_install() {
   global $DB;
   
   $default_charset = DBConnection::getDefaultCharset();
   $default_collation = DBConnection::getDefaultCollation();
   $default_key_sign = DBConnection::getDefaultPrimaryKeySignOption();
   
   $table = 'glpi_plugin_changelog_changelogs';
   
   // Criar tabela no banco de dados
   if (!$DB->tableExists($table)) {
      $query = "CREATE TABLE IF NOT EXISTS `$table` (
         `id` INT {$default_key_sign} NOT NULL AUTO_INCREMENT,
         `titulo` VARCHAR(255) NOT NULL,
         `data` DATETIME NOT NULL,
         `resumo` TEXT NOT NULL,
         `passo_a_passo` TEXT NULL,
         `tipo` VARCHAR(255) NOT NULL,
         `local_alvo` VARCHAR(255) NOT NULL,
         `local_instalacao` VARCHAR(255) NOT NULL,
         `link_gmud` VARCHAR(255) NOT NULL,
         `estado` VARCHAR(50) NOT NULL,
         `versao` VARCHAR(50) NOT NULL,
         `correlacao_id` INT {$default_key_sign} NULL DEFAULT '0',
         `tipo_mudanca` VARCHAR(20) NULL DEFAULT 'temporaria',
         `tipo_origem` VARCHAR(20) NULL DEFAULT 'plugin',
         `arquivo_zip` VARCHAR(255) NULL,
         `date_creation` DATETIME NULL,
         `date_mod` DATETIME NULL,
         `users_id_creator` INT {$default_key_sign} NOT NULL DEFAULT '0',
         `users_id_lastupdater` INT {$default_key_sign} NOT NULL DEFAULT '0',
         PRIMARY KEY (`id`),
         INDEX `data` (`data`),
         INDEX `estado` (`estado`),
         INDEX `tipo` (`tipo`),
         INDEX `titulo` (`titulo`),
         INDEX `correlacao_id` (`correlacao_id`),
         INDEX `tipo_mudanca` (`tipo_mudanca`),
         INDEX `tipo_origem` (`tipo_origem`),
         INDEX `date_creation` (`date_creation`),
         INDEX `date_mod` (`date_mod`),
         INDEX `users_id_creator` (`users_id_creator`),
         INDEX `users_id_lastupdater` (`users_id_lastupdater`)
      ) ENGINE=InnoDB DEFAULT CHARSET={$default_charset} COLLATE={$default_collation} ROW_FORMAT=DYNAMIC;";
      
      $DB->query($query) or die("Erro ao criar tabela $table: " . $DB->error());
   } else {
      // Se a tabela já existe mas não tem a coluna 'titulo', adicioná-la
      if (!$DB->fieldExists($table, 'titulo')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `titulo` VARCHAR(255) NOT NULL AFTER `id`";
         $DB->query($query) or die("Erro ao adicionar coluna 'titulo' à tabela $table: " . $DB->error());
      }
      
      // Se a tabela já existe mas não tem a coluna 'passo_a_passo', adicioná-la
      if (!$DB->fieldExists($table, 'passo_a_passo')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `passo_a_passo` TEXT NULL AFTER `resumo`";
         $DB->query($query) or die("Erro ao adicionar coluna 'passo_a_passo' à tabela $table: " . $DB->error());
      }
      
      // Adicionando as novas colunas se não existirem
      if (!$DB->fieldExists($table, 'correlacao_id')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `correlacao_id` INT {$default_key_sign} NULL DEFAULT '0' AFTER `versao`";
         $DB->query($query) or die("Erro ao adicionar coluna 'correlacao_id' à tabela $table: " . $DB->error());
         
         // Adicionar índice para a coluna
         $query = "ALTER TABLE `$table` ADD INDEX `correlacao_id` (`correlacao_id`)";
         $DB->query($query) or die("Erro ao adicionar índice para 'correlacao_id': " . $DB->error());
      }
      
      if (!$DB->fieldExists($table, 'tipo_mudanca')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `tipo_mudanca` VARCHAR(20) NULL DEFAULT 'temporaria' AFTER `correlacao_id`";
         $DB->query($query) or die("Erro ao adicionar coluna 'tipo_mudanca' à tabela $table: " . $DB->error());
         
         // Adicionar índice para a coluna
         $query = "ALTER TABLE `$table` ADD INDEX `tipo_mudanca` (`tipo_mudanca`)";
         $DB->query($query) or die("Erro ao adicionar índice para 'tipo_mudanca': " . $DB->error());
      }
      
      if (!$DB->fieldExists($table, 'tipo_origem')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `tipo_origem` VARCHAR(20) NULL DEFAULT 'plugin' AFTER `tipo_mudanca`";
         $DB->query($query) or die("Erro ao adicionar coluna 'tipo_origem' à tabela $table: " . $DB->error());
         
         // Adicionar índice para a coluna
         $query = "ALTER TABLE `$table` ADD INDEX `tipo_origem` (`tipo_origem`)";
         $DB->query($query) or die("Erro ao adicionar índice para 'tipo_origem': " . $DB->error());
      }
      
      if (!$DB->fieldExists($table, 'arquivo_zip')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `arquivo_zip` VARCHAR(255) NULL AFTER `tipo_origem`";
         $DB->query($query) or die("Erro ao adicionar coluna 'arquivo_zip' à tabela $table: " . $DB->error());
      }
   }
   
   // Criar tabela para gerenciar perfis
   $profiles_table = 'glpi_plugin_changelog_profiles';
   if (!$DB->tableExists($profiles_table)) {
      $query = "CREATE TABLE IF NOT EXISTS `$profiles_table` (
         `id` INT {$default_key_sign} NOT NULL AUTO_INCREMENT,
         `profiles_id` INT {$default_key_sign} NOT NULL DEFAULT '0',
         `plugin_changelog_changelog` INT {$default_key_sign} NOT NULL DEFAULT '0',
         PRIMARY KEY (`id`),
         UNIQUE INDEX `profiles_id` (`profiles_id`)
      ) ENGINE=InnoDB DEFAULT CHARSET={$default_charset} COLLATE={$default_collation} ROW_FORMAT=DYNAMIC;";
      
      $DB->query($query) or die("Erro ao criar tabela $profiles_table: " . $DB->error());
   } else {
      // Verificar se o campo plugin_changelog_changelog é do tipo INT
      $result = $DB->request("SHOW COLUMNS FROM `$profiles_table` LIKE 'plugin_changelog_changelog'");
      foreach ($result as $field) {
         if (strpos($field['Type'], 'char') !== false) {
            $query = "ALTER TABLE `$profiles_table` MODIFY COLUMN `plugin_changelog_changelog` INT {$default_key_sign} NOT NULL DEFAULT '0'";
            $DB->query($query) or die("Erro ao modificar coluna 'plugin_changelog_changelog': " . $DB->error());
         }
      }
   }
   
   // Criar diretório para uploads de arquivos zip
$upload_dir = GLPI_UPLOAD_DIR . '/changelog_files';
if (!is_dir($upload_dir)) {
   mkdir($upload_dir, 0777, true);
}
   
   // Adicionar perfis permitidos ao controle de acesso
   PluginChangelogProfile::createFirstAccess();
   
   // Criar preferências de exibição
   $display_pref = new DisplayPreference();
   
   // Verificar se as preferências já existem
   if (countElementsInTable('glpi_displaypreferences', 
                           ['itemtype' => 'PluginChangelogChangelog']) == 0) {
      // Adicionar preferências de exibição padrão
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 1, 'rank' => 1]); // ID
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 14, 'rank' => 2]); // Título
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 2, 'rank' => 3]); // Data
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 3, 'rank' => 4]); // Resumo
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 15, 'rank' => 5]); // Passo a Passo
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 8, 'rank' => 6]); // Estado
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 5, 'rank' => 7]); // Local Alvo
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 6, 'rank' => 8]); // Local Instalação
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 7, 'rank' => 9]); // Link GMUD
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 16, 'rank' => 10]); // Correlação
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 17, 'rank' => 11]); // Tipo Mudança
      $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                         'num' => 18, 'rank' => 12]); // Tipo Origem
   }
   
   return true;
}

// Desinstalação do plugin
function plugin_changelog_uninstall() {
   // Remove apenas o diretório de uploads se existir
   $upload_dir = GLPI_UPLOAD_DIR . '/changelogs';
   if (is_dir($upload_dir)) {
      $files = glob($upload_dir . '/*');
      foreach ($files as $file) {
         if (is_file($file)) {
            unlink($file);
         }
      }
      rmdir($upload_dir);
   }
   
   return true;
}

// Atualização do plugin
function plugin_changelog_upgrade($old_version) {
   global $DB;
   
   $table = 'glpi_plugin_changelog_changelogs';
   $default_key_sign = DBConnection::getDefaultPrimaryKeySignOption();
   
   // Se estiver atualizando de uma versão sem o campo titulo
   if (version_compare($old_version, '1.1.0', '<')) {
      if (!$DB->fieldExists($table, 'titulo')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `titulo` VARCHAR(255) NOT NULL AFTER `id`";
         $DB->query($query) or die("Erro ao adicionar coluna 'titulo' à tabela $table: " . $DB->error());
      }
   }
   
   // Se estiver atualizando de uma versão sem o campo passo_a_passo
   if (version_compare($old_version, '1.2.0', '<')) {
      if (!$DB->fieldExists($table, 'passo_a_passo')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `passo_a_passo` TEXT NULL AFTER `resumo`";
         $DB->query($query) or die("Erro ao adicionar coluna 'passo_a_passo' à tabela $table: " . $DB->error());
      }
   }
   
   // Se estiver atualizando para a nova versão com os novos campos
   if (version_compare($old_version, '1.3.0', '<')) {
      // Adicionando as novas colunas se não existirem
      if (!$DB->fieldExists($table, 'correlacao_id')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `correlacao_id` INT {$default_key_sign} NULL DEFAULT '0' AFTER `versao`";
         $DB->query($query) or die("Erro ao adicionar coluna 'correlacao_id' à tabela $table: " . $DB->error());
         
         // Adicionar índice para a coluna
         $query = "ALTER TABLE `$table` ADD INDEX `correlacao_id` (`correlacao_id`)";
         $DB->query($query) or die("Erro ao adicionar índice para 'correlacao_id': " . $DB->error());
      }
      
      if (!$DB->fieldExists($table, 'tipo_mudanca')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `tipo_mudanca` VARCHAR(20) NULL DEFAULT 'temporaria' AFTER `correlacao_id`";
         $DB->query($query) or die("Erro ao adicionar coluna 'tipo_mudanca' à tabela $table: " . $DB->error());
         
         // Adicionar índice para a coluna
         $query = "ALTER TABLE `$table` ADD INDEX `tipo_mudanca` (`tipo_mudanca`)";
         $DB->query($query) or die("Erro ao adicionar índice para 'tipo_mudanca': " . $DB->error());
      }
      
      if (!$DB->fieldExists($table, 'tipo_origem')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `tipo_origem` VARCHAR(20) NULL DEFAULT 'plugin' AFTER `tipo_mudanca`";
         $DB->query($query) or die("Erro ao adicionar coluna 'tipo_origem' à tabela $table: " . $DB->error());
         
         // Adicionar índice para a coluna
         $query = "ALTER TABLE `$table` ADD INDEX `tipo_origem` (`tipo_origem`)";
         $DB->query($query) or die("Erro ao adicionar índice para 'tipo_origem': " . $DB->error());
      }
      
      if (!$DB->fieldExists($table, 'arquivo_zip')) {
         $query = "ALTER TABLE `$table` ADD COLUMN `arquivo_zip` VARCHAR(255) NULL AFTER `tipo_origem`";
         $DB->query($query) or die("Erro ao adicionar coluna 'arquivo_zip' à tabela $table: " . $DB->error());
      }
      
      // Criar diretório para uploads de arquivos zip
      $upload_dir = GLPI_UPLOAD_DIR . '/changelogs';
      if (!is_dir($upload_dir)) {
         mkdir($upload_dir, 0777, true);
      }
      
      // Atualizar preferências de exibição se já existirem
      if (countElementsInTable('glpi_displaypreferences', 
                             ['itemtype' => 'PluginChangelogChangelog']) > 0) {
         $display_pref = new DisplayPreference();
         
         // Verificar se já existem preferências para os novos campos
         if (countElementsInTable('glpi_displaypreferences', 
                               ['itemtype' => 'PluginChangelogChangelog', 'num' => 16]) == 0) {
            $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                              'num' => 16, 'rank' => 10]); // Correlação
         }
         
         if (countElementsInTable('glpi_displaypreferences', 
                               ['itemtype' => 'PluginChangelogChangelog', 'num' => 17]) == 0) {
            $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                              'num' => 17, 'rank' => 11]); // Tipo Mudança
         }
         
         if (countElementsInTable('glpi_displaypreferences', 
                               ['itemtype' => 'PluginChangelogChangelog', 'num' => 18]) == 0) {
            $display_pref->add(['itemtype' => 'PluginChangelogChangelog', 
                              'num' => 18, 'rank' => 12]); // Tipo Origem
         }
      }
   }
   
   // Verificar a tabela de perfis
   $profiles_table = 'glpi_plugin_changelog_profiles';
   $result = $DB->request("SHOW COLUMNS FROM `$profiles_table` LIKE 'plugin_changelog_changelog'");
   foreach ($result as $field) {
      if (strpos($field['Type'], 'char') !== false) {
         $query = "ALTER TABLE `$profiles_table` MODIFY COLUMN `plugin_changelog_changelog` INT UNSIGNED NOT NULL DEFAULT '0'";
         $DB->query($query) or die("Erro ao modificar coluna 'plugin_changelog_changelog': " . $DB->error());
      }
   }
   
   // Garantir que os perfis tenham permissões corretas
   $query = "UPDATE `$profiles_table` 
             SET `plugin_changelog_changelog` = 31 
             WHERE `profiles_id` IN (4, 24, 28, 30, 31, 33, 34, 35, 36, 37, 38, 39, 172, 176, 180)";
   $DB->query($query);
   
   return true;
}

// Função para definir o nome do item
function plugin_changelog_getTypeName($nb = 0) {
   return _n('Changelog', 'Changelogs', $nb, 'changelog');
}

// Função para tratar uploads de documentos
function plugin_changelog_addDocuments($item) {
   if (isset($_FILES['attachment']) && $_FILES['attachment']['error'] == UPLOAD_ERR_OK) {
      $doc = new Document();
      $doc_item = new Document_Item();
      
      // Configurar upload do documento
      $doc_id = $doc->add([
         'entities_id' => $_SESSION['glpiactive_entity'],
         'name'        => $_FILES['attachment']['name'],
         'uploadname'  => $_FILES['attachment']['name'],
         '_filename'   => [0 => $_FILES['attachment']['name']]
      ]);
      
      if ($doc_id > 0) {
         // Vincular documento ao item
         $doc_item->add([
            'documents_id' => $doc_id,
            'itemtype'     => 'PluginChangelogChangelog',
            'items_id'     => $item->fields['id']
         ]);
      }
   }
   
   // Processar upload de arquivo ZIP
   if (isset($_FILES['arquivo_zip']) && $_FILES['arquivo_zip']['error'] == UPLOAD_ERR_OK) {
      $upload_dir = GLPI_UPLOAD_DIR . '/changelogs';
      
      // Criar diretório se não existir
      if (!is_dir($upload_dir)) {
         mkdir($upload_dir, 0777, true);
      }
      
      $filename = basename($_FILES['arquivo_zip']['name']);
      $target_path = $upload_dir . '/' . $item->fields['id'] . '_' . $filename;
      
      // Verificar se é um arquivo ZIP
      $file_info = pathinfo($filename);
      if (strtolower($file_info['extension']) === 'zip') {
         if (move_uploaded_file($_FILES['arquivo_zip']['tmp_name'], $target_path)) {
            // Atualizar o campo arquivo_zip no registro
            $item->update([
               'id' => $item->fields['id'],
               'arquivo_zip' => $filename
            ]);
         }
      }
   }
}

// Purgar documentos de um item ao excluí-lo
function plugin_changelog_purgeDocuments($item) {
   $doc_item = new Document_Item();
   $doc_items = $doc_item->find([
      'itemtype' => 'PluginChangelogChangelog',
      'items_id' => $item->fields['id']
   ]);
   
   foreach ($doc_items as $doc_item_data) {
      $doc_item->delete(['id' => $doc_item_data['id']], true);
   }
   
   // Remover arquivo ZIP, se existir
   if (!empty($item->fields['arquivo_zip'])) {
      $zip_path = GLPI_UPLOAD_DIR . '/changelogs/' . $item->fields['id'] . '_' . $item->fields['arquivo_zip'];
      if (file_exists($zip_path)) {
         unlink($zip_path);
      }
   }
}
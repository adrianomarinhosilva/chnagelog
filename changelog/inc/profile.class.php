<?php
/**
 * Classe de perfil para o plugin Changelog
 */
class PluginChangelogProfile extends Profile {
   
   static $rightname = 'profile';
   
   /**
    * Obter o nome da tabela
    */
   static function getTable($classname = null) {
      return 'glpi_plugin_changelog_profiles';
   }
   
   /**
    * Obter direitos de acesso
    */
   function getTabNameForItem(CommonGLPI $item, $withtemplate = 0) {
      if ($item->getType() == 'Profile') {
         if ($item->getField('id') && $item->getField('interface') == 'central') {
            $allowed_profiles = [4, 24, 28, 30, 31, 33, 34, 35, 36, 37, 38, 39, 172, 176, 180];
            if (in_array($item->getField('id'), $allowed_profiles)) {
               return __('Changelog', 'changelog');
            }
         }
      }
      return '';
   }
   
   /**
    * Exibir conteúdo da aba
    */
   static function displayTabContentForItem(CommonGLPI $item, $tabnum = 1, $withtemplate = 0) {
      if ($item->getType() == 'Profile') {
         $profile = new self();
         $profile->showForm($item->getField('id'));
      }
      return true;
   }
   
   /**
    * Exibir formulário de perfil
    */
   function showForm($profiles_id = 0, $openform = true, $closeform = true) {
      
      $allowed_profiles = [4, 24, 28, 30, 31, 33, 34, 35, 36, 37, 38, 39, 172, 176, 180];
      if (!in_array($profiles_id, $allowed_profiles)) {
         return false;
      }
      
      if ($openform) {
         echo "<form method='post' action='" . self::getFormURL() . "'>";
      }
      
      $profile = new Profile();
      $profile->getFromDB($profiles_id);
      
      echo "<table class='tab_cadre_fixe'>";
      
      echo "<tr class='tab_bg_1'>";
      echo "<th colspan='4'>" . __('Permissões para Changelog', 'changelog') . "</th>";
      echo "</tr>";
      
      echo "<tr class='tab_bg_2'>";
      echo "<td width='20%'>" . __('Changelog', 'changelog') . "</td>";
      
      $rights = [
         READ => __('Read'),
         UPDATE => __('Update'),
         CREATE => __('Create'),
         PURGE => __('Delete permanently'),
         0 => __('No access')
      ];
      
      $value = self::getRightValue('plugin_changelog_changelog', $profiles_id);
      Profile::dropdownRight('plugin_changelog_changelog', ['value' => $value, 'nonone' => 0, 'noread' => 0, 'nowrite' => 0, 'rights' => $rights]);
      
      echo "</td>";
      echo "</tr>";
      
      echo "</table>";
      
      if ($closeform) {
         echo "<div class='center'>";
         echo "<input type='hidden' name='id' value='$profiles_id'>";
         echo "<input type='submit' name='update' value=\"" . _sx('button', 'Save') . "\" class='submit'>";
         echo "</div>";
         Html::closeForm();
      }
   }
   
   /**
    * Instalar permissões padrão durante a instalação
    */
   static function createFirstAccess() {
      global $DB;
      
      // Verificar se a tabela existe
      if ($DB->tableExists('glpi_plugin_changelog_profiles')) {
         // Definir os perfis permitidos
         $allowed_profiles = [4, 24, 28, 30, 31, 33, 34, 35, 36, 37, 38, 39, 172, 176, 180];
         
         // Conceder acesso para os perfis permitidos
         foreach ($allowed_profiles as $profile_id) {
            if (countElementsInTable('glpi_plugin_changelog_profiles', ['profiles_id' => $profile_id]) == 0) {
               $query = "INSERT INTO `glpi_plugin_changelog_profiles` 
                        (`profiles_id`, `plugin_changelog_changelog`) 
                        VALUES ('$profile_id', '" . (READ + UPDATE + CREATE + PURGE) . "')";
               $DB->query($query);
            }
         }
      } else {
         // Criar a tabela se não existir
         $query = "CREATE TABLE IF NOT EXISTS `glpi_plugin_changelog_profiles` (
                  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `profiles_id` INT UNSIGNED NOT NULL DEFAULT '0',
                  `plugin_changelog_changelog` CHAR(1) COLLATE utf8_unicode_ci DEFAULT NULL,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `profiles_id` (`profiles_id`)
               ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;";
         $DB->query($query);
         
         // Chamar a função novamente para preencher os valores
         self::createFirstAccess();
      }
   }
   
   /**
    * Obter o valor atual do direito para um perfil
    */
   static function getRightValue($right, $profiles_id) {
      global $DB;
      
      $result = $DB->request([
         'SELECT' => $right,
         'FROM'   => self::getTable(),
         'WHERE'  => ['profiles_id' => $profiles_id]
      ]);
      
      foreach ($result as $data) {
         return $data[$right];
      }
      
      return 0;
   }
   
   /**
    * Inicializar perfis
    */
   static function initProfile() {
      global $DB;
      
      $profile = new self();
      
      // Adicionar o perfil se não existir
      foreach ($DB->request("SELECT *
                        FROM `glpi_profiles`
                        WHERE `id` IN (4, 24, 28, 30, 31, 33, 34, 35, 36, 37, 38, 39, 172, 176, 180)") as $prof) {
         if (countElementsInTable("glpi_plugin_changelog_profiles", ['profiles_id' => $prof['id']]) == 0) {
            $profile->add(['profiles_id' => $prof['id']]);
         }
      }
   }
   
   /**
    * Instalar perfis durante a instalação do plugin
    */
   static function install($migration) {
      global $DB;
      
      // Criar tabela se não existir
      if (!$DB->tableExists(self::getTable())) {
         $query = "CREATE TABLE IF NOT EXISTS `" . self::getTable() . "` (
                  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
                  `profiles_id` INT UNSIGNED NOT NULL DEFAULT '0',
                  `plugin_changelog_changelog` CHAR(1) COLLATE utf8_unicode_ci DEFAULT NULL,
                  PRIMARY KEY (`id`),
                  UNIQUE KEY `profiles_id` (`profiles_id`)
               ) ENGINE=InnoDB DEFAULT CHARSET=utf8 COLLATE=utf8_unicode_ci;";
         $DB->query($query) or die("Erro ao criar a tabela " . self::getTable() . " " . $DB->error());
      }
      
      // Inicializar perfis
      self::initProfile();
   }
   
   /**
    * Desinstalar perfis durante a desinstalação do plugin
    */
   static function uninstall(Migration $migration) {
      global $DB;
      
      $table = self::getTable();
      if ($DB->tableExists($table)) {
         $migration->dropTable($table);
      }
   }
}
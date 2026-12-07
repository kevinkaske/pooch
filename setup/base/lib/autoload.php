<?php
#Use this file to include libraries not managed by composer

#Settings from a .env file in the app folder, if there is one, for env() in config.php.
#Real environment variables take priority.
loadEnvFile(ROOT.'/.env');

include(ROOT.'/config/config.php');
include(ROOT.'/config/routes.php');
?>
